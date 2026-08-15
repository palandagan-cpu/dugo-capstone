<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class DonorDocumentModel extends Model
{
    protected $table = 'donor_documents';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'donor_profile_id',
        'appointment_id',
        'document_type',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'status',
        'remarks',
        'reviewed_by',
        'reviewed_at',
    ];

    public function hasApprovedForDonor(int $donorProfileId): bool
    {
        return $this->hasValidIdForDonor($donorProfileId);
    }

    public function hasValidIdForDonor(int $donorProfileId): bool
    {
        return $this->where('donor_profile_id', $donorProfileId)
            ->where('appointment_id', null)
            ->where('document_type', 'valid_id')
            ->whereIn('status', ['submitted', 'approved'])
            ->countAllResults() > 0;
    }

    public function hasApprovedForAppointment(int $appointmentId): bool
    {
        return $this->where('appointment_id', $appointmentId)
            ->where('status', 'approved')
            ->countAllResults() > 0;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestSubmittedOrApproved(int $donorProfileId): ?array
    {
        return $this->where('donor_profile_id', $donorProfileId)
            ->where('document_type', 'valid_id')
            ->whereIn('status', ['submitted', 'approved'])
            ->orderBy('created_at', 'DESC')
            ->first();
    }
}
