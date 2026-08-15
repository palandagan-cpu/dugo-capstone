<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class RecipientRequestModel extends Model
{
    protected $table = 'recipient_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'request_code',
        'requester_name',
        'requester_age',
        'requester_phone',
        'requester_email',
        'requester_address',
        'release_method',
        'patient_name',
        'patient_age',
        'patient_sex',
        'patient_status',
        'blood_type',
        'blood_component',
        'units_needed',
        'diagnosis',
        'physician',
        'hospital_request_form_path',
        'remarks',
    ];

    public function withStock(): self
    {
        return $this->select('recipient_requests.*, blood_inventory.units_available AS current_stock')
            ->join('blood_inventory', 'blood_inventory.blood_type = recipient_requests.blood_type AND blood_inventory.deleted_at IS NULL', 'left');
    }

    public function searchable(string $search): self
    {
        if ($search === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('recipient_requests.request_code', $search)
            ->orLike('recipient_requests.patient_name', $search)
            ->orLike('recipient_requests.requester_name', $search)
            ->orLike('recipient_requests.requester_email', $search)
            ->orLike('recipient_requests.physician', $search)
            ->groupEnd();
    }

    public function filterByStatuses(array $statuses): self
    {
        if ($statuses === []) {
            return $this;
        }

        return $this->whereIn('recipient_requests.status', $statuses);
    }

    public function filterByBloodType(string $bloodType): self
    {
        if ($bloodType === '') {
            return $this;
        }

        return $this->where('recipient_requests.blood_type', $bloodType);
    }

    public function orderByStatusUpdated(string $dir = 'DESC'): self
    {
        return $this->orderBy('recipient_requests.status_updated_at', $dir);
    }

    /**
     * Find a request by ID without applying soft-delete filter (for service-layer validation).
     */
    public function findActiveById(int $id): ?array
    {
        return $this->where('id', $id)
            ->where('deleted_at', null)
            ->first();
    }

    public function totalActiveCount(): int
    {
        return $this->countAllResults();
    }

    public function countPendingReview(): int
    {
        return $this->whereIn('status', ['pending', 'under_review'])
            ->countAllResults();
    }

    /**
     * Internal-only status update. All callers MUST go through RecipientRequestService
     * which enforces valid status transitions via assertStatusTransition().
     *
     * @param array<string, mixed> $data
     */
    public function updateStatus(int $requestId, array $data): bool
    {
        return $this->where('id', $requestId)->update(null, $data);
    }

    /**
     * Atomic status transition: updates only if current status matches $expectedStatus.
     * Returns true if the row was updated, false if status changed since read.
     *
     * @param array<string, mixed> $data
     */
    public function transitionStatus(int $requestId, string $expectedStatus, array $data): bool
    {
        $this->builder()
            ->where('id', $requestId)
            ->where('status', $expectedStatus)
            ->update($data);

        return $this->db->affectedRows() === 1;
    }
}
