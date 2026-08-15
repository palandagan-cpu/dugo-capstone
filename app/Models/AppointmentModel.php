<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasEventCounts;
use CodeIgniter\Model;

class AppointmentModel extends Model
{
    use HasEventCounts;
    protected $table = 'appointments';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'donor_profile_id',
        'event_id',
        'appointment_code',
        'scheduled_at',
        'donation_type',
        'screening_submission_id',
        'status',
        'checked_in_by',
        'checked_in_at',
        'cancelled_at',
    ];

    public function pendingReview(): self
    {
        return $this->where('appointments.status', 'pending_review')
            ->where('donation_type', 'first_time');
    }

    public function withDonorAndEvent(): self
    {
        return $this->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id');
    }

    public function forDonor(int $donorProfileId): self
    {
        return $this->where('appointments.donor_profile_id', $donorProfileId);
    }

    public function activeForDonor(int $donorProfileId, int $eventId): bool
    {
        return $this->where('donor_profile_id', $donorProfileId)
            ->where('event_id', $eventId)
            ->whereIn('status', ['pending_review', 'booked', 'checked_in'])
            ->countAllResults() > 0;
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
            ->orLike('appointments.appointment_code', $term)
            ->groupEnd();
    }

    public function filterByBloodType(string $bloodType): self
    {
        if ($bloodType !== '') {
            return $this->where('donor_profiles.blood_type', $bloodType);
        }

        return $this;
    }

    /**
     * Find today's appointments for a donor, with event and screening details.
     *
     * @return list<array<string, mixed>>
     */
    public function todayForDonor(int $donorProfileId): array
    {
        $timezone = new \DateTimeZone(app_timezone());
        $today = new \DateTimeImmutable('now', $timezone);
        $start = $today->setTime(0, 0, 0)->format('Y-m-d H:i:s');
        $end = $today->setTime(23, 59, 59)->format('Y-m-d H:i:s');

        return $this->select('appointments.*, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location, screening_submissions.result AS screening_result')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('screening_submissions', 'screening_submissions.id = appointments.screening_submission_id', 'left')
            ->where('appointments.donor_profile_id', $donorProfileId)
            ->where('appointments.scheduled_at >=', $start)
            ->where('appointments.scheduled_at <=', $end)
            ->orderBy('appointments.scheduled_at', 'ASC')
            ->findAll();
    }

    /**
     * @param list<int> $eventIds
     * @return array<int, int>
     */
    public function checkedInCountsByEvent(array $eventIds): array
    {
        $rows = $this->select('event_id, COUNT(*) AS total')
            ->whereIn('event_id', $eventIds)
            ->where('checked_in_at IS NOT NULL', null, false)
            ->groupBy('event_id')
            ->findAll();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['event_id']] = (int) $row['total'];
        }

        return $counts;
    }

    public function countByOrganization(int $organizationId, ?string $fromDate = null, ?string $beforeDate = null, bool $checkedInOnly = false): int
    {
        $builder = $this->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id')
            ->where('blood_drive_events.organization_id', $organizationId)
            ->where('blood_drive_events.deleted_at', null);

        if ($fromDate !== null) {
            $builder->where('blood_drive_events.event_date >=', $fromDate);
        }

        if ($beforeDate !== null) {
            $builder->where('blood_drive_events.event_date <', $beforeDate);
        }

        if ($checkedInOnly) {
            $builder->where('appointments.checked_in_at IS NOT NULL', null, false);
        }

        return $builder->countAllResults();
    }

    /**
     * Ready appointments: checked in but no donation record yet.
     */
    public function readyQueue(): self
    {
        return $this->select('appointments.*, donor_profiles.donor_code, donor_profiles.first_name, donor_profiles.last_name, donor_profiles.blood_type, donor_profiles.contact_number, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location')
            ->join('donor_profiles', 'donor_profiles.id = appointments.donor_profile_id')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('donations', 'donations.appointment_id = appointments.id AND donations.deleted_at IS NULL', 'left')
            ->where('appointments.status', 'checked_in')
            ->where('appointments.deleted_at', null)
            ->where('donations.id', null);
    }

    public function filterBySearch(string $search): self
    {
        if ($search === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('donor_profiles.first_name', $search)
            ->orLike('donor_profiles.last_name', $search)
            ->orLike('donor_profiles.donor_code', $search)
            ->orLike('appointments.appointment_code', $search)
            ->orLike('blood_drive_events.title', $search)
            ->groupEnd();
    }

    public function filterByDateRange(string $column, ?string $from, ?string $to): self
    {
        if ($from !== '') {
            $this->where("{$column} >=", $from . ' 00:00:00');
        }

        if ($to !== '') {
            $this->where("{$column} <=", $to . ' 23:59:59');
        }

        return $this;
    }

    public function sortReady(string $sort): self
    {
        match ($sort) {
            'checked_in_newest' => $this->orderBy('appointments.checked_in_at', 'DESC')->orderBy('appointments.scheduled_at', 'DESC'),
            'donor_asc' => $this->orderBy('donor_profiles.last_name', 'ASC')->orderBy('donor_profiles.first_name', 'ASC'),
            'event_asc' => $this->orderBy('blood_drive_events.title', 'ASC')->orderBy('appointments.checked_in_at', 'ASC'),
            default => $this->orderBy('appointments.checked_in_at', 'ASC')->orderBy('appointments.scheduled_at', 'ASC'),
        };

        return $this;
    }

    /**
     * Next upcoming appointment for a donor (booked or checked_in).
     *
     * @return array<string, mixed>|null
     */
    public function nextForDonor(int $donorProfileId): ?array
    {
        return $this->select('appointments.*, blood_drive_events.title, blood_drive_events.location, blood_drive_events.start_time, blood_drive_events.end_time')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->where('appointments.donor_profile_id', $donorProfileId)
            ->whereIn('appointments.status', ['booked', 'checked_in'])
            ->where('appointments.scheduled_at >=', date('Y-m-d H:i:s'))
            ->orderBy('appointments.scheduled_at', 'ASC')
            ->first();
    }

    /**
     * Query builder for appointment review list with donor, event, and document details.
     */
    public function reviewListQuery(string $status): self
    {
        return $this->select('appointments.*, donor_profiles.donor_code, donor_profiles.first_name, donor_profiles.last_name, donor_profiles.sex, donor_profiles.birthdate, donor_profiles.weight_kg, donor_profiles.blood_type, donor_profiles.address, donor_profiles.contact_number, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location, blood_drive_events.event_date, blood_drive_events.start_time, blood_drive_events.end_time, donor_documents.id AS document_id, donor_documents.document_type, donor_documents.original_filename, donor_documents.status AS document_status, donor_documents.remarks AS document_remarks, donor_documents.reviewed_at, donor_documents.mime_type AS mime_type')
            ->withDonorAndEvent()
            ->join('donor_documents', 'donor_documents.appointment_id = appointments.id AND donor_documents.deleted_at IS NULL', 'left')
            ->where('appointments.status', $status)
            ->where('appointments.donation_type', 'first_time')
            ->orderBy('appointments.scheduled_at', 'ASC');
    }

    /**
     * Managed appointments query (all statuses except pending_review).
     */
    public function managedQuery(): self
    {
        return $this->withDonorAndEvent()
            ->where('appointments.status !=', 'pending_review');
    }

    /**
     * Managed appointments with additional filters and sort.
     */
    public function managedFiltered(string $search, string $status, string $donationType, string $sortBy = 'scheduled_at_asc'): self
    {
        $builder = $this->managedQuery();

        if ($search !== '') {
            $builder->groupStart()
                ->like('donor_profiles.first_name', $search)
                ->orLike('donor_profiles.last_name', $search)
                ->orLike('donor_profiles.donor_code', $search)
                ->orLike('appointments.appointment_code', $search)
                ->groupEnd();
        }

        if ($status !== '') {
            $builder->where('appointments.status', $status);
        } else {
            $builder->where('appointments.status !=', 'cancelled');
        }

        if ($donationType !== '') {
            $builder->where('appointments.donation_type', $donationType);
        }

        match ($sortBy) {
            'scheduled_at_desc' => $builder->orderBy('appointments.scheduled_at', 'DESC'),
            'donor_name_asc' => $builder->orderBy('donor_profiles.first_name', 'ASC')
                ->orderBy('donor_profiles.last_name', 'ASC'),
            'donor_name_desc' => $builder->orderBy('donor_profiles.first_name', 'DESC')
                ->orderBy('donor_profiles.last_name', 'DESC'),
            default => $builder->orderBy('appointments.scheduled_at', 'ASC'),
        };

        return $builder;
    }

    /**
     * Donor appointment list with event details and document status.
     */
    public function donorList(int $donorProfileId): self
    {
        return $this->select(
                'appointments.*, blood_drive_events.title, blood_drive_events.location, blood_drive_events.start_time, blood_drive_events.end_time, donor_documents.remarks AS document_remarks, donor_documents.status AS document_status',
            )
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->join('donor_documents', 'donor_documents.appointment_id = appointments.id AND donor_documents.deleted_at IS NULL', 'left')
            ->forDonor($donorProfileId)
            ->orderBy('appointments.scheduled_at', 'DESC');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function calendarFeedForDonor(int $donorProfileId, ?string $start = null, ?string $end = null): array
    {
        $builder = $this->select('appointments.*, blood_drive_events.title')
            ->join('blood_drive_events', 'blood_drive_events.id = appointments.event_id', 'left')
            ->where('appointments.donor_profile_id', $donorProfileId);

        if ($start !== null && $end !== null) {
            $builder->where('appointments.scheduled_at >=', $start . ' 00:00:00')
                     ->where('appointments.scheduled_at <=', $end . ' 23:59:59');
        } else {
            $builder->limit(50);
        }

        return $builder->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentReviews(): array
    {
        return $this->reviewListQuery('booked')
            ->whereIn('appointments.status', ['booked', 'rejected'])
            ->orderBy('donor_documents.reviewed_at', 'DESC')
            ->orderBy('appointments.updated_at', 'DESC')
            ->limit(8)
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function managedPaginated(
        int $limit,
        int $offset,
        string $search = '',
        string $status = '',
        string $donationType = '',
        string $sortBy = 'scheduled_at_asc',
    ): array {
        return $this
            ->managedFiltered($search, $status, $donationType, $sortBy)
            ->select('appointments.*, donor_profiles.donor_code, donor_profiles.first_name, donor_profiles.last_name, donor_profiles.blood_type, donor_profiles.contact_number, blood_drive_events.title AS event_title, blood_drive_events.location AS event_location')
            ->limit($limit, $offset)
            ->get()
            ->getResultArray();
    }
}
