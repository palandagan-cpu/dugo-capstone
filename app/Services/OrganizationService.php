<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\BloodDriveEventModel;
use App\Models\DonationModel;
use App\Models\OrganizationModel;
use App\Support\QueryHelper;

class OrganizationService
{
    private BloodDriveEventModel $events;
    private OrganizationModel $organizations;
    private AppointmentModel $appointments;
    private DonationModel $donations;
    private CodeGeneratorService $codeGenerator;
    private AccountCredentialService $credentials;

    public function __construct(
        ?BloodDriveEventModel $events = null,
        ?OrganizationModel $organizations = null,
        ?AppointmentModel $appointments = null,
        ?DonationModel $donations = null,
        ?CodeGeneratorService $codeGenerator = null,
        ?AccountCredentialService $credentials = null,
    ) {
        $this->events = $events ?? new BloodDriveEventModel();
        $this->organizations = $organizations ?? new OrganizationModel();
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->donations = $donations ?? new DonationModel();
        $this->codeGenerator = $codeGenerator ?? new CodeGeneratorService();
        $this->credentials = $credentials ?? new AccountCredentialService();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function currentOrganization(?int $userId): ?array
    {
        if ($userId === null) {
            return null;
        }

        return $this->organizations->where('user_id', $userId)->first();
    }

    public function isProfileComplete(array $organization): bool
    {
        foreach (['organization_type', 'contact_person', 'president_term'] as $field) {
            if (trim((string) ($organization[$field] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    public function createOrUpdateProfile(int $userId, array $data): void
    {
        $organization = $this->currentOrganization($userId);

        if ($organization === null) {
            $data['organization_code'] = $this->codeGenerator->uniqueCode($this->organizations, 'organization_code', 'ORG');
            $this->organizations->insert($data);
        } else {
            $this->organizations->update((int) $organization['id'], $data);
        }
    }

    /**
     * Update organization profile and email identity.
     */
    public function updateOrganization(int $organizationId, array $data, string $email): void
    {
        $organization = $this->organizations->find($organizationId);

        if ($organization === null) {
            throw new \RuntimeException('Organization not found.');
        }

        $this->credentials->updateEmail((int) $organization['user_id'], $email);
        $this->organizations->update($organizationId, $data);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function scheduledEvents(?int $excludedEventId = null): array
    {
        return $this->events->scheduledEvents($excludedEventId);
    }

    /**
     * @return array<string, int|array<string, int>>
     */
    public function dashboardStats(int $organizationId): array
    {
        $yearStart = date('Y') . '-01-01';
        $nextYearStart = ((string) ((int) date('Y') + 1)) . '-01-01';
        $statusCounts = $this->events->countStatuses($organizationId);

        return array_merge(
            $this->eventStats($organizationId, $statusCounts, $yearStart, $nextYearStart),
            $this->appointmentStats($organizationId),
            $this->donationStats($organizationId),
            ['statusCounts' => $statusCounts],
        );
    }

    /**
     * @param array<string, int> $statusCounts
     * @return array<string, int>
     */
    private function eventStats(int $organizationId, array $statusCounts, string $yearStart, string $nextYearStart): array
    {
        $totalEvents = $this->events->countByOrganization($organizationId);

        return [
            'totalEvents' => $totalEvents,
            'upcomingEvents' => $this->events->countUpcoming($organizationId),
            'completedEvents' => (int) ($statusCounts['completed'] ?? 0),
            'totalDrives' => $totalEvents,
            'thisYearDrives' => $this->events->countByOrganization($organizationId, $yearStart, $nextYearStart),
            'activeDrives' => array_sum(array_intersect_key($statusCounts, array_flip(['approved', 'upcoming', 'ongoing']))),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function appointmentStats(int $organizationId): array
    {
        return [
            'totalAppointments' => $this->appointments->countByOrganization($organizationId),
            'checkedInDonors' => $this->appointments->countByOrganization($organizationId, null, null, true),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function donationStats(int $organizationId): array
    {
        $appointmentDonations = $this->donations->countByOrganization($organizationId, 'source_type', 'appointment');
        $walkInDonations = $this->donations->countByOrganization($organizationId, 'source_type', 'walk_in');
        $manualDonations = $this->donations->countByOrganization($organizationId, 'source_type', 'manual');
        $eventLinkedDonations = $appointmentDonations + $walkInDonations + $manualDonations;

        return [
            'appointmentDonations' => $appointmentDonations,
            'walkInDonations' => $walkInDonations,
            'manualDonations' => $manualDonations,
            'eventLinkedDonations' => $eventLinkedDonations,
            'pendingTestingDonations' => $this->donations->countByOrganization($organizationId, 'status', 'pending_testing'),
            'availableDonations' => $this->donations->countByOrganization($organizationId, 'status', 'available'),
            'rejectedDonations' => $this->donations->countByOrganization($organizationId, 'status', 'rejected'),
            'discardedDonations' => $this->donations->countByOrganization($organizationId, 'status', 'discarded'),
            'completedDonations' => $eventLinkedDonations,
        ];
    }

    /**
     * @return array<string, int|array<string, int>>
     */
    public function emptyStats(): array
    {
        return [
            'totalEvents' => 0,
            'upcomingEvents' => 0,
            'completedEvents' => 0,
            'totalDrives' => 0,
            'thisYearDrives' => 0,
            'totalAppointments' => 0,
            'checkedInDonors' => 0,
            'appointmentDonations' => 0,
            'walkInDonations' => 0,
            'manualDonations' => 0,
            'eventLinkedDonations' => 0,
            'pendingTestingDonations' => 0,
            'availableDonations' => 0,
            'rejectedDonations' => 0,
            'discardedDonations' => 0,
            'completedDonations' => 0,
            'activeDrives' => 0,
            'statusCounts' => [],
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function eventHistoryWithDetails(int $organizationId, array $filters, int $perPage = 10): array
    {
        $builder = $this->events
            ->historyForOrganization($organizationId)
            ->filterHistory($filters)
            ->sortHistory((string) $filters['sort'])
            ->builder();

        $pager = QueryHelper::paginateBuilder($builder, (int) $filters['page'], $perPage);

        if ($pager['items'] !== []) {
            $pager['items'] = $this->enrichHistoryItems($pager['items']);
        }

        return $pager;
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function enrichHistoryItems(array $items): array
    {
        $eventIds = array_map(static fn (array $event): int => (int) $event['id'], $items);
        $appointmentCounts = $this->appointments->countsByEvent($eventIds);
        $checkedInCounts = $this->appointments->checkedInCountsByEvent($eventIds);
        $donationBreakdowns = $this->donationBreakdownsByEvent($eventIds);

        return array_map(static function (array $event) use ($appointmentCounts, $checkedInCounts, $donationBreakdowns): array {
            $eventId = (int) $event['id'];
            $expectedSlots = max(0, (int) $event['expected_slots']);
            $appointments = $appointmentCounts[$eventId] ?? 0;
            $donations = $donationBreakdowns[$eventId] ?? [
                'appointment_donations' => 0,
                'walk_in_donations' => 0,
                'manual_donations' => 0,
                'pending_testing_donations' => 0,
                'available_donations' => 0,
                'rejected_donations' => 0,
                'discarded_donations' => 0,
                'total_donations' => 0,
            ];

            $event['appointment_count'] = $appointments;
            $event['checked_in_count'] = $checkedInCounts[$eventId] ?? 0;
            $event['appointment_donations'] = $donations['appointment_donations'];
            $event['walk_in_donations'] = $donations['walk_in_donations'];
            $event['manual_donations'] = $donations['manual_donations'];
            $event['pending_testing_donations'] = $donations['pending_testing_donations'];
            $event['available_donations'] = $donations['available_donations'];
            $event['rejected_donations'] = $donations['rejected_donations'];
            $event['discarded_donations'] = $donations['discarded_donations'];
            $event['donation_count'] = $donations['total_donations'];
            $event['registration_percent'] = $expectedSlots === 0 ? 0 : min(100, (int) round(($appointments / $expectedSlots) * 100));

            return $event;
        }, $items);
    }

    /**
     * @param list<int> $eventIds
     * @return array<int, array<string, int>>
     */
    private function donationBreakdownsByEvent(array $eventIds): array
    {
        $raw = $this->donations->breakdownsByEvent($eventIds);
        $breakdowns = [];

        foreach ($raw as $row) {
            $eventId = (int) $row['event_id'];
            $sourceType = (string) $row['source_type'];
            $status = (string) $row['status'];
            $total = (int) $row['total'];

            if (! isset($breakdowns[$eventId])) {
                $breakdowns[$eventId] = [
                    'appointment_donations' => 0,
                    'walk_in_donations' => 0,
                    'manual_donations' => 0,
                    'pending_testing_donations' => 0,
                    'available_donations' => 0,
                    'rejected_donations' => 0,
                    'discarded_donations' => 0,
                    'total_donations' => 0,
                ];
            }

            $breakdowns[$eventId][$sourceType . '_donations'] = $total;
            $breakdowns[$eventId][$status . '_donations'] = ($breakdowns[$eventId][$status . '_donations'] ?? 0) + $total;
            $breakdowns[$eventId]['total_donations'] += $total;
        }

        return $breakdowns;
    }
}
