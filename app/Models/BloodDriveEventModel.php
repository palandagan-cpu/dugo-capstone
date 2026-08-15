<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use CodeIgniter\Database\BaseBuilder;

class BloodDriveEventModel extends Model
{
    protected $table = 'blood_drive_events';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;

    /**
     * @var array<string, string>
     */
    protected $validationRules = [
        'title' => 'required|min_length[3]|max_length[190]',
        'description' => 'permit_empty|max_length[2000]',
        'organization_id' => 'permit_empty|is_natural_no_zero|is_not_unique[organizations.id]',
        'location' => 'required|min_length[3]|max_length[255]',
        'event_date' => 'required|valid_date[Y-m-d]',
        'start_time' => 'required',
        'end_time' => 'required',
        'expected_slots' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[10000]',
        'available_slots' => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[10000]',
        'remarks' => 'permit_empty|max_length[2000]',
        'status' => 'required|in_list[pending,under_review,approved,upcoming,ongoing,completed,rejected,cancelled]',
    ];

    protected $allowedFields = [
        'event_code',
        'title',
        'description',
        'remarks',
        'location',
        'event_date',
        'start_time',
        'end_time',
        'expected_slots',
        'available_slots',
        'organization_id',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    public function activeEventsBuilder(): \CodeIgniter\Database\BaseBuilder
    {
        return $this->builder()
            ->whereIn('status', ['approved', 'upcoming'])
            ->where('event_date >=', date('Y-m-d'))
            ->orderBy('event_date', 'ASC')
            ->orderBy('start_time', 'ASC');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function activeForBooking(int $eventId): ?array
    {
        return $this->where('id', $eventId)
            ->whereIn('status', ['approved', 'upcoming'])
            ->where('event_date >=', date('Y-m-d'))
            ->where('available_slots >', 0)
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function calendarFeed(?string $start, ?string $end): array
    {
        $builder = $this->select('blood_drive_events.*, blood_drive_events.organization_id AS linked_organization_id, organizations.name AS organization_name')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->whereIn('blood_drive_events.status', ['approved', 'upcoming', 'ongoing', 'completed', 'pending', 'under_review', 'rejected', 'cancelled']);

        if ($start !== null && $end !== null) {
            $builder->where('blood_drive_events.event_date >=', $start)
                    ->where('blood_drive_events.event_date <=', $end);
        }

        return $builder->orderBy('blood_drive_events.event_date', 'ASC')
            ->orderBy('blood_drive_events.start_time', 'ASC')
            ->limit(200)
            ->findAll();
    }

    public function reviewQueueBuilder(): BaseBuilder
    {
        return $this->builder()
            ->select('blood_drive_events.*, organizations.name AS organization_name')
            ->join('organizations', 'organizations.id = blood_drive_events.organization_id', 'left')
            ->whereIn('blood_drive_events.status', ['pending', 'under_review'])
            ->where('blood_drive_events.deleted_at', null)
            ->orderBy('blood_drive_events.event_date', 'ASC')
            ->orderBy('blood_drive_events.start_time', 'ASC');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findActiveEvents(?int $limit = null, bool $requireAvailableSlots = false): array
    {
        $builder = $this->activeEventsBuilder();

        if ($requireAvailableSlots) {
            $builder->where('available_slots >', 0);
        }

        return $builder->get($limit ?? 0)->getResultArray();
    }

    public function incrementSlots(int $eventId): bool
    {
        $this->builder()
            ->where('id', $eventId)
            ->set('available_slots', 'available_slots + 1', false)
            ->update();

        return $this->db->affectedRows() > 0;
    }

    public function decrementSlots(int $eventId): bool
    {
        $this->builder()
            ->where('id', $eventId)
            ->where('available_slots >', 0)
            ->set('available_slots', 'available_slots - 1', false)
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function eventOptions(): array
    {
        return $this->select('id, title, event_date')
            ->orderBy('event_date', 'DESC')
            ->orderBy('title', 'ASC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function filteredEventOptions(?int $organizationId = null): array
    {
        $query = $this->select('id, title, event_date')
            ->orderBy('event_date', 'DESC')
            ->orderBy('title', 'ASC');

        if ($organizationId !== null && $organizationId > 0) {
            $query->where('organization_id', $organizationId);
        }

        return $query->findAll();
    }

    public function countByOrganization(int $organizationId, ?string $fromDate = null, ?string $beforeDate = null): int
    {
        $builder = $this->where('organization_id', $organizationId);

        if ($fromDate !== null) {
            $builder->where('event_date >=', $fromDate);
        }

        if ($beforeDate !== null) {
            $builder->where('event_date <', $beforeDate);
        }

        return $builder->countAllResults();
    }

    public function countUpcoming(int $organizationId): int
    {
        return $this->where('organization_id', $organizationId)
            ->where('event_date >=', date('Y-m-d'))
            ->whereIn('status', ['approved', 'upcoming', 'ongoing'])
            ->countAllResults();
    }

    /**
     * @return array<string, int>
     */
    public function countStatuses(int $organizationId): array
    {
        $rows = $this->builder()
            ->select('status, COUNT(*) AS total')
            ->where('organization_id', $organizationId)
            ->where('deleted_at', null)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function calendarFeedForDonor(?string $start = null, ?string $end = null): array
    {
        $builder = $this->whereIn('status', ['approved', 'upcoming'])
            ->orderBy('event_date', 'ASC')
            ->orderBy('start_time', 'ASC');

        if ($start !== null && $end !== null) {
            $builder->where('event_date >=', $start)
                    ->where('event_date <=', $end);
        } else {
            $builder->where('event_date >=', date('Y-m-d'))
                    ->limit(50);
        }

        return $builder->findAll();
    }

    /**
     * Events query builder scoped to an organization's non-deleted history.
     */
    public function historyForOrganization(int $organizationId): self
    {
        return $this->select('blood_drive_events.*')
            ->where('organization_id', $organizationId)
            ->where('deleted_at', null);
    }

    /**
     * Apply history filters: search, status, date_from, date_to.
     */
    public function filterHistory(array $filters): self
    {
        $search = (string) $filters['search'];

        if ($search !== '') {
            $this->groupStart()
                ->like('blood_drive_events.title', $search)
                ->orLike('blood_drive_events.location', $search)
                ->orLike('blood_drive_events.event_code', $search)
                ->groupEnd();
        }

        if ((string) $filters['status'] !== '') {
            $this->where('blood_drive_events.status', (string) $filters['status']);
        }

        if ((string) $filters['date_from'] !== '') {
            $this->where('blood_drive_events.event_date >=', (string) $filters['date_from']);
        }

        if ((string) $filters['date_to'] !== '') {
            $this->where('blood_drive_events.event_date <=', (string) $filters['date_to']);
        }

        return $this;
    }

    /**
     * Apply history sort order.
     */
    public function sortHistory(string $sort): self
    {
        match ($sort) {
            'event_date_asc' => $this->orderBy('blood_drive_events.event_date', 'ASC')->orderBy('blood_drive_events.start_time', 'ASC'),
            'title_asc' => $this->orderBy('blood_drive_events.title', 'ASC'),
            'title_desc' => $this->orderBy('blood_drive_events.title', 'DESC'),
            'status_asc' => $this->orderBy('blood_drive_events.status', 'ASC')->orderBy('blood_drive_events.event_date', 'DESC'),
            'status_desc' => $this->orderBy('blood_drive_events.status', 'DESC')->orderBy('blood_drive_events.event_date', 'DESC'),
            'expected_slots_desc' => $this->orderBy('blood_drive_events.expected_slots', 'DESC')->orderBy('blood_drive_events.event_date', 'DESC'),
            'expected_slots_asc' => $this->orderBy('blood_drive_events.expected_slots', 'ASC')->orderBy('blood_drive_events.event_date', 'DESC'),
            default => $this->orderBy('blood_drive_events.event_date', 'DESC')->orderBy('blood_drive_events.start_time', 'DESC'),
        };

        return $this;
    }

    /**
     * Get scheduled events (approved/upcoming/ongoing, today or later).
     *
     * @return list<array<string, mixed>>
     */
    public function scheduledEvents(?int $excludeId = null): array
    {
        $builder = $this
            ->whereIn('status', ['approved', 'upcoming', 'ongoing'])
            ->where('event_date >=', date('Y-m-d'))
            ->orderBy('event_date', 'ASC')
            ->orderBy('start_time', 'ASC');

        if ($excludeId !== null) {
            $builder->where('id !=', $excludeId);
        }

        return $builder->findAll();
    }
}
