<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasEventCounts;
use CodeIgniter\Model;

class DonationModel extends Model
{
    use HasEventCounts;
    protected $table = 'donations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'donation_code',
        'source_type',
        'donor_profile_id',
        'event_id',
        'appointment_id',
        'blood_type',
        'units',
        'status',
        'recorded_by',
        'recorded_at',
        'status_updated_by',
        'status_updated_at',
        'remarks',
    ];

    private function pendingTesting(): self
    {
        return $this->where('donations.status', 'pending_testing');
    }

    public function filterByBloodType(string $bloodType): self
    {
        if ($bloodType !== '') {
            return $this->where('donations.blood_type', $bloodType);
        }

        return $this;
    }

    public function filterByEventId(int $eventId): self
    {
        if ($eventId > 0) {
            return $this->where('donations.event_id', $eventId);
        }

        return $this;
    }

    public function dateRange(string $column, ?string $from, ?string $to): self
    {
        if ($from !== '') {
            $this->where("donations.{$column} >=", $from);
        }

        if ($to !== '') {
            $this->where("donations.{$column} <=", $to);
        }

        return $this;
    }

    public function search(string $term): self
    {
        if ($term === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('donor_profiles.first_name', $term)
            ->orLike('donor_profiles.last_name', $term)
            ->orLike('donor_profiles.donor_code', $term)
            ->orLike('donations.donation_code', $term)
            ->orLike('blood_drive_events.title', $term)
            ->groupEnd();
    }

    /**
     * Returns the latest donation code for the given year, or null if none exists.
     */
    public function latestCodeForYear(string $year): ?string
    {
        $latest = $this->select('donation_code')
            ->like('donation_code', 'DON-' . $year . '-', 'after')
            ->orderBy('donation_code', 'DESC')
            ->limit(1)
            ->first();

        return $latest !== null ? (string) $latest['donation_code'] : null;
    }

    public function countByOrganization(int $organizationId, ?string $column = null, ?string $value = null): int
    {
        $builder = $this->join('blood_drive_events', 'blood_drive_events.id = donations.event_id')
            ->where('blood_drive_events.organization_id', $organizationId)
            ->where('blood_drive_events.deleted_at', null);

        if ($column !== null && $value !== null) {
            $builder->where('donations.' . $column, $value);
        }

        return $builder->countAllResults();
    }

    /**
     * @param list<int> $eventIds
     * @return list<array{event_id: int, source_type: string, status: string, total: int}>
     */
    public function breakdownsByEvent(array $eventIds): array
    {
        return $this->builder()
            ->select('event_id, source_type, status, COUNT(*) AS total', false)
            ->whereIn('event_id', $eventIds)
            ->where('deleted_at', null)
            ->groupBy('event_id')
            ->groupBy('source_type')
            ->groupBy('status')
            ->get()
            ->getResultArray();
    }

    public function pendingTestingWithDetails(): self
    {
        return $this->pendingTesting()
            ->select('donations.*, appointments.appointment_code, donor_profiles.donor_code, donor_profiles.first_name, donor_profiles.last_name, blood_drive_events.title AS event_title')
            ->join('appointments', 'appointments.id = donations.appointment_id', 'left')
            ->join('donor_profiles', 'donor_profiles.id = donations.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = donations.event_id', 'left');
    }

    public function sortPending(string $sort): self
    {
        match ($sort) {
            'created_oldest' => $this->orderBy('donations.recorded_at', 'ASC'),
            'donor_asc' => $this->orderBy('donor_profiles.last_name', 'ASC')->orderBy('donor_profiles.first_name', 'ASC'),
            'blood_type_asc' => $this->orderBy('donations.blood_type', 'ASC')->orderBy('donations.recorded_at', 'DESC'),
            default => $this->orderBy('donations.recorded_at', 'DESC'),
        };

        return $this;
    }

    /**
     * Latest donation for a donor.
     *
     * @return array<string, mixed>|null
     */
    public function latestForDonor(int $donorProfileId): ?array
    {
        return $this->select('donations.*, blood_drive_events.title, blood_drive_events.location')
            ->join('blood_drive_events', 'blood_drive_events.id = donations.event_id', 'left')
            ->where('donations.donor_profile_id', $donorProfileId)
            ->orderBy('COALESCE(donations.status_updated_at, donations.recorded_at, donations.created_at)', 'DESC', false)
            ->first();
    }

    /**
     * Count available donations for a donor.
     */
    public function availableCountForDonor(int $donorProfileId): int
    {
        return $this->where('donor_profile_id', $donorProfileId)
            ->where('status', 'available')
            ->countAllResults();
    }

    public function forAppointment(int $appointmentId): self
    {
        return $this->where('appointment_id', $appointmentId);
    }

    public function existsForAppointment(int $appointmentId): bool
    {
        return $this->forAppointment($appointmentId)->countAllResults() > 0;
    }
}
