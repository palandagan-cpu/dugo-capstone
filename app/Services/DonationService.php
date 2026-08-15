<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AppointmentModel;
use App\Models\DonationModel;
use App\Models\DonorProfileModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use CodeIgniter\Database\Exceptions\DatabaseException;
use RuntimeException;

class DonationService
{
    use WrapsDatabaseTransactions;

    private AppointmentModel $appointments;
    private DonationModel $donations;
    private DonorProfileModel $donorProfiles;
    private InventoryService $inventoryService;
    private AccountService $accounts;
    private NotificationService $notifications;

    public function __construct(
        ?AppointmentModel $appointments = null,
        ?DonationModel $donations = null,
        ?DonorProfileModel $donorProfiles = null,
        ?InventoryService $inventoryService = null,
        ?AccountService $accounts = null,
        ?NotificationService $notifications = null,
    ) {
        $this->appointments = $appointments ?? new AppointmentModel();
        $this->donations = $donations ?? new DonationModel();
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->inventoryService = $inventoryService ?? new InventoryService();
        $this->accounts = $accounts ?? new AccountService();
        $this->notifications = $notifications ?? new NotificationService();
    }

    public function find(int $id): ?array
    {
        return $this->donations->find($id);
    }

    public function recordFromAppointment(
        int $appointmentId,
        string $bloodType,
        int $units,
        ?string $remarks,
        int $recordedBy,
    ): int {
        $appointment = $this->appointments
            ->where('id', $appointmentId)
            ->where('status', 'checked_in')
            ->first();

        if ($appointment === null) {
            throw new RuntimeException('Only checked-in appointments can be recorded as donations.');
        }

        if ($this->donationExistsForAppointment($appointmentId)) {
            throw new RuntimeException('This appointment already has a donation record.');
        }

        $updated = $this->appointments->update($appointmentId, [
            'status' => 'completed',
        ]);

        if ($updated === false) {
            throw new RuntimeException('Appointment update failed.');
        }

        $recordedAt = date('Y-m-d H:i:s');
        $donorProfileId = (int) $appointment['donor_profile_id'];

        $donationId = $this->insertDonationWithCode([
            'source_type' => 'appointment',
            'blood_type' => $bloodType,
            'units' => $units,
            'status' => 'pending_testing',
            'recorded_by' => $recordedBy,
            'recorded_at' => $recordedAt,
            'remarks' => $remarks === '' ? null : $remarks,
            'donor_profile_id' => $donorProfileId,
            'event_id' => (int) $appointment['event_id'],
            'appointment_id' => $appointmentId,
        ], $recordedAt);

        $this->donorProfiles->update($donorProfileId, [
            'last_donation_at' => $recordedAt,
        ]);

        $this->notifyPendingTestingDonation($donationId, $bloodType, $units);

        return $donationId;
    }

    public function recordDirect(
        string $sourceType,
        string $bloodType,
        int $units,
        int $donorProfileId,
        ?int $eventId,
        ?string $recordedAt,
        ?string $remarks,
        int $recordedBy,
    ): int {
        $effectiveRecordedAt = $recordedAt ?? date('Y-m-d H:i:s');

        $donationId = $this->insertDonationWithCode([
            'source_type' => $sourceType,
            'blood_type' => $bloodType,
            'units' => $units,
            'status' => 'pending_testing',
            'recorded_by' => $recordedBy,
            'recorded_at' => $effectiveRecordedAt,
            'remarks' => $remarks === '' ? null : $remarks,
            'donor_profile_id' => $donorProfileId,
            'event_id' => $eventId,
            'appointment_id' => null,
        ], $effectiveRecordedAt);

        $this->donorProfiles->update($donorProfileId, [
            'last_donation_at' => $effectiveRecordedAt,
        ]);

        $this->notifyPendingTestingDonation($donationId, $bloodType, $units);

        return $donationId;
    }

    /**
     * Records a donation from any source type (appointment, walk_in, manual).
     * Resolves donor profile automatically for non-appointment sources.
     *
     * @param array<string, mixed> $data  Validated donation data from the request
     */
    public function recordDonation(string $sourceType, array $data, int $userId): int
    {
        return $this->transaction(function () use ($sourceType, $data, $userId): int {
            if ($sourceType === 'appointment') {
                return $this->recordFromAppointment(
                    (int) $data['appointment_id'],
                    (string) $data['blood_type'],
                    (int) ($data['units'] ?? 1),
                    (string) ($data['remarks'] ?? ''),
                    $userId,
                );
            }

            $donorProfileId = $this->accounts->findOrCreateDonorProfile(
                (string) $data['donor_mode'],
                (int) ($data['donor_profile_id'] ?? 0),
                (string) ($data['first_name'] ?? ''),
                (string) ($data['last_name'] ?? ''),
                (string) $data['blood_type'],
                $data['contact_number'] ?? null,
                $data['address'] ?? null,
            );

            return $this->recordDirect(
                $sourceType,
                (string) $data['blood_type'],
                (int) ($data['units'] ?? 1),
                $donorProfileId,
                (int) ($data['event_id'] ?? 0) ?: null,
                ($data['donation_date'] ?? null) !== null ? (string) $data['donation_date'] . ' 00:00:00' : null,
                (string) ($data['remarks'] ?? ''),
                $userId,
            );
        });
    }

    public function donationExistsForAppointment(int $appointmentId): bool
    {
        return $this->donations->existsForAppointment($appointmentId);
    }

    public function updateStatus(int $donationId, string $status, string $remarks, int $userId): void
    {
        $this->donations->builder()
            ->where('id', $donationId)
            ->where('status', 'pending_testing')
            ->update([
                'status' => $status,
                'status_updated_by' => $userId,
                'status_updated_at' => date('Y-m-d H:i:s'),
                'remarks' => $remarks === '' ? null : $remarks,
            ]);

        if ($this->donations->db->affectedRows() !== 1) {
            throw new RuntimeException('This donation was already reviewed.');
        }
    }

    /**
     * Reviews a donation: routes to available/rejected/discarded.
     * If approved (available), posts to inventory via InventoryService.
     */
    public function reviewDonation(int $donationId, string $status, string $remarks, int $userId): void
    {
        $this->transaction(function () use ($donationId, $status, $remarks, $userId): void {
            $donation = $this->find($donationId);

            if ($donation === null) {
                throw new RuntimeException('Donation not found.');
            }

            $this->updateStatus($donationId, $status, $remarks, $userId);

            if ($status === 'available') {
                $this->inventoryService->postDonationToInventory($donation, $remarks, $userId);
            }
        });
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function readyQueuePaginated(array $filters, int $perPage = 10): array
    {
        $builder = $this->appointments
            ->readyQueue()
            ->filterBySearch((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->filterByDateRange('appointments.checked_in_at', (string) $filters['date_from'], (string) $filters['date_to'])
            ->sortReady((string) $filters['sort'])
            ->builder();

        if ((int) $filters['event_id'] > 0) {
            $builder->where('appointments.event_id', (int) $filters['event_id']);
        }

        return \App\Support\QueryHelper::paginateBuilder($builder, (int) $filters['page'], $perPage);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function pendingTestingPaginated(array $filters, int $perPage = 10): array
    {
        $builder = $this->donations->pendingTestingWithDetails()
            ->search((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->filterByEventId((int) $filters['event_id'])
            ->dateRange('recorded_at', (string) $filters['date_from'], (string) $filters['date_to'])
            ->sortPending((string) $filters['sort'])
            ->builder();

        return \App\Support\QueryHelper::paginateBuilder($builder, (int) $filters['page'], $perPage);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function insertDonationWithCode(array $payload, string $recordedAt): int
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $payload['donation_code'] = $this->nextDonationCode($recordedAt);

            try {
                $donationId = $this->donations->insert($payload);
            } catch (DatabaseException $exception) {
                if (str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    continue;
                }

                throw $exception;
            }

            if ($donationId !== false) {
                return (int) $donationId;
            }
        }

        throw new RuntimeException('A unique donation code could not be generated.');
    }

    private function nextDonationCode(string $recordedAt): string
    {
        $year = substr($recordedAt, 0, 4);

        if (! preg_match('/^\d{4}$/', $year)) {
            $year = date('Y');
        }

        $latestCode = $this->donations->latestCodeForYear($year);
        $sequence = 1;

        if ($latestCode !== null && preg_match('/^DON-\d{4}-(\d{6})$/', $latestCode, $matches) === 1) {
            $sequence = (int) $matches[1] + 1;
        }

        return sprintf('DON-%s-%06d', $year, $sequence);
    }

    private function notifyPendingTestingDonation(int $donationId, string $bloodType, int $units): void
    {
        $this->notifications->notifyAdmins(
            'pending_testing_donation',
            'Donation pending testing',
            $units . ' unit(s) of ' . $bloodType . ' are ready for testing review.',
            'donation',
            $donationId,
            ['url' => '/admin/donations'],
            'pending-testing-donation-' . $donationId,
        );
    }
}
