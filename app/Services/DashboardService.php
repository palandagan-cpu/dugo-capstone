<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\BloodDriveEventModel;
use App\Models\BloodInventoryModel;
use App\Models\BloodInventoryMovementModel;
use App\Models\DonationModel;
use App\Models\DonorProfileModel;
use App\Models\RecipientRequestModel;
use App\Support\ChartConfig;

class DashboardService
{
    private const INVENTORY_CAPACITY = 140;

    private DonorProfileModel $donorProfiles;
    private RecipientRequestModel $recipientRequests;
    private BloodDriveEventModel $events;
    private BloodInventoryMovementModel $movements;
    private BloodInventoryModel $inventory;
    private AppointmentModel $appointments;
    private DonationModel $donations;
    private InventoryService $inventoryService;

    public function __construct(
        ?DonorProfileModel $donorProfiles = null,
        ?RecipientRequestModel $recipientRequests = null,
        ?BloodDriveEventModel $events = null,
        ?BloodInventoryMovementModel $movements = null,
        ?BloodInventoryModel $inventory = null,
        ?AppointmentModel $appointments = null,
        ?DonationModel $donations = null,
        ?InventoryService $inventoryService = null,
    ) {
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->recipientRequests = $recipientRequests ?? new RecipientRequestModel();
        $this->events = $events ?? new BloodDriveEventModel();
        $this->movements = $movements ?? new BloodInventoryMovementModel();
        $this->inventory = $inventory ?? new BloodInventoryModel();
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->donations = $donations ?? new DonationModel();
        $this->inventoryService = $inventoryService ?? new InventoryService();
    }

    public function activeEvents(): int
    {
        return $this->events->whereIn('status', ['approved', 'upcoming', 'ongoing'])
            ->where('event_date >=', date('Y-m-d'))
            ->countAllResults();
    }

    public function nextEventLabel(): string
    {
        $event = $this->events->activeEventsBuilder()->limit(1)->get()->getRowArray();

        if ($event === null) {
            return 'No upcoming events';
        }

        $today = date_create(date('Y-m-d'));
        $eventDate = date_create((string) $event['event_date']);

        if ($today === false || $eventDate === false) {
            return 'Date pending';
        }

        $days = (int) $today->diff($eventDate)->format('%a');

        return match ($days) {
            0 => 'Today',
            1 => 'Tomorrow',
            default => 'Next in ' . $days . ' days',
        };
    }

    /**
     * @return list<array{title:string, detail:string, created_at:string}>
     */
    public function activityItems(int $limit = 6): array
    {
        $movements = $this->movements->recentActivity($limit);

        return array_map(static function (array $movement): array {
            $type = (string) ($movement['movement_type'] ?? 'movement');
            $title = ucwords(str_replace('_', ' ', $type));
            $detail = (string) ($movement['blood_type'] ?? 'Unknown') . ' | ' . (string) ($movement['units'] ?? 0) . ' unit';

            if ((int) ($movement['units'] ?? 0) !== 1) {
                $detail .= 's';
            }

            if ((string) ($movement['donation_code'] ?? '') !== '') {
                $detail .= ' | ' . (string) $movement['donation_code'];
            } elseif ((string) ($movement['appointment_code'] ?? '') !== '') {
                $detail .= ' | ' . (string) $movement['appointment_code'];
            } elseif ((string) ($movement['note'] ?? '') !== '') {
                $detail .= ' | ' . (string) $movement['note'];
            }

            return [
                'title' => $title,
                'detail' => $detail,
                'created_at' => (string) ($movement['created_at'] ?? ''),
            ];
        }, $movements);
    }

    /**
     * @return array<string, int>
     */
    public function weeklyMovementDeltas(): array
    {
        $weeks = [];

        for ($i = 11; $i >= 0; $i--) {
            $weeks[date('Y-m-d', strtotime('-' . $i . ' weeks monday this week'))] = 0;
        }

        $movements = $this->movements->weeklyMovementData(array_key_first($weeks));

        foreach ($movements as $movement) {
            $createdAt = strtotime((string) ($movement['created_at'] ?? ''));

            if ($createdAt === false) {
                continue;
            }

            $weekStart = date('Y-m-d', strtotime('monday this week', $createdAt));

            if (! array_key_exists($weekStart, $weeks)) {
                continue;
            }

            $units = (int) ($movement['units'] ?? 0);
            $movementType = (string) ($movement['movement_type'] ?? '');
            $weeks[$weekStart] += in_array($movementType, ['transfer', 'disposal', 'request_fulfilled'], true)
                ? -$units
                : $units;
        }

        return $weeks;
    }

    public function inventoryTrendChartJson(): string
    {
        return (new ChartConfig())->inventoryTrendChart(
            $this->weeklyMovementDeltas(),
            $this->inventory->totalUnitsAvailable(),
        );
    }

    /**
     * Gather all admin dashboard data in one call.
     *
     * @return array<string, mixed>
     */
    public function adminDashboardData(): array
    {
        $inventoryTotal = $this->inventory->totalUnitsAvailable();
        $inventoryRows = $this->inventoryService->buildInventoryRows();

        return [
            'totalDonors' => $this->donorProfiles->totalActiveCount(),
            'newDonorsThisWeek' => $this->donorProfiles->countNewThisWeek(),
            'totalRequests' => $this->recipientRequests->totalActiveCount(),
            'pendingRequests' => $this->recipientRequests->countPendingReview(),
            'inventoryTotal' => $inventoryTotal,
            'inventoryCapacity' => self::INVENTORY_CAPACITY,
            'capacityPercent' => inventory_capacity_percent($inventoryTotal, self::INVENTORY_CAPACITY),
            'activeEvents' => $this->activeEvents(),
            'nextEventLabel' => $this->nextEventLabel(),
            'inventoryTrendChartJson' => $this->inventoryTrendChartJson(),
            'activityItems' => $this->activityItems(),
            'inventoryRows' => $inventoryRows,
            'inventoryBarChartJson' => (new ChartConfig())->inventoryBarChart($inventoryRows),
        ];
    }

    /**
     * Gather all donor dashboard data in one call.
     *
     * @param list<array<string, mixed>> $inventoryRows
     * @return array<string, mixed>
     */
    public function donorDashboardData(int $profileId, array $inventoryRows): array
    {
        return [
            'inventoryTotal' => array_sum(array_column($inventoryRows, 'units_available')),
            'events' => $this->events->findActiveEvents(4),
            'nextAppointment' => $this->appointments->nextForDonor($profileId),
            'latestDonation' => $this->donations->latestForDonor($profileId),
            'donationCount' => $this->donations->availableCountForDonor($profileId),
        ];
    }
}
