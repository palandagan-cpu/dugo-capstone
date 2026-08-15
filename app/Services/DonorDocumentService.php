<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorDocumentModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class DonorDocumentService
{
    private DonorDocumentModel $donorDocuments;
    private UploadService $uploadService;

    public function __construct(
        ?DonorDocumentModel $donorDocuments = null,
        ?UploadService $uploadService = null,
    ) {
        $this->donorDocuments = $donorDocuments ?? new DonorDocumentModel();
        $this->uploadService = $uploadService ?? new UploadService();
    }

    /**
     * @param array<string, \CodeIgniter\HTTP\Files\UploadedFile> $files
     */
    public function storeDocuments(int $donorProfileId, array $files, ?int $appointmentId = null): void
    {
        foreach ($files as $field => $file) {
            if ($file === null || ! $file->isValid()) {
                continue;
            }

            $result = $this->uploadService->storeFile($file, 'donor_documents', 'donor-document');

            if (! $result['success']) {
                continue;
            }

            $documentType = in_array($field, ['government_id', 'document_file'], true)
                ? 'valid_id'
                : 'medical_document';

            $this->deleteDocumentsOfType($donorProfileId, $documentType, $appointmentId);

            $this->donorDocuments->insert([
                'donor_profile_id' => $donorProfileId,
                'appointment_id' => $appointmentId,
                'document_type' => $documentType,
                'file_path' => $result['relative_path'],
                'original_filename' => preg_replace('/[\r\n\t]+/', '', basename($file->getClientName())),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'submitted',
            ]);
        }
    }

    public function deleteDocumentsOfType(int $donorProfileId, string $documentType, ?int $appointmentId = null): void
    {
        $documents = $this->donorDocuments
            ->where('donor_profile_id', $donorProfileId)
            ->where('document_type', $documentType)
            ->where('appointment_id', $appointmentId)
            ->findAll();

        foreach ($documents as $document) {
            $filePath = (string) ($document['file_path'] ?? '');

            if ($filePath !== '') {
                $this->uploadService->deleteFile($filePath);
            }

            $this->donorDocuments->delete((int) $document['id']);
        }
    }

    public function hasApprovedDocument(int $donorProfileId): bool
    {
        return $this->donorDocuments->hasApprovedForDonor($donorProfileId);
    }

    public function hasValidGovernmentId(int $donorProfileId): bool
    {
        return $this->donorDocuments->hasValidIdForDonor($donorProfileId);
    }

    /**
     * Store profile documents (government ID and medical document).
     */
    public function storeProfileDocuments(int $donorProfileId, ?UploadedFile $governmentId, ?UploadedFile $medicalDoc): void
    {
        $files = [];

        if ($governmentId !== null && $governmentId->isValid()) {
            $files['government_id'] = $governmentId;
        }

        if ($medicalDoc !== null && $medicalDoc->isValid()) {
            $files['medical_document'] = $medicalDoc;
        }

        if ($files !== []) {
            $this->storeDocuments($donorProfileId, $files);
        }
    }

    /**
     * Reject document when appointment is cancelled during pending review.
     */
    public function rejectForCancelledAppointment(int $appointmentId, int $donorProfileId): void
    {
        $this->donorDocuments
            ->where('appointment_id', $appointmentId)
            ->where('donor_profile_id', $donorProfileId)
            ->set([
                'status' => 'rejected',
                'remarks' => 'Appointment was cancelled by the donor.',
                'reviewed_at' => date('Y-m-d H:i:s'),
            ])
            ->update();
    }

    /**
     * Link an existing donor profile document to a new appointment.
     */
    public function linkDocumentOnFile(int $donorProfileId, int $appointmentId): void
    {
        $existing = $this->donorDocuments
            ->where('donor_profile_id', $donorProfileId)
            ->where('appointment_id', $appointmentId)
            ->first();

        if ($existing !== null) {
            return;
        }

        $document = $this->donorDocuments->latestSubmittedOrApproved($donorProfileId);

        if ($document === null) {
            return;
        }

        $this->donorDocuments->insert([
            'donor_profile_id' => $donorProfileId,
            'appointment_id' => $appointmentId,
            'document_type' => (string) ($document['document_type'] ?? 'valid_id'),
            'file_path' => (string) $document['file_path'],
            'original_filename' => $document['original_filename'] ?? null,
            'mime_type' => $document['mime_type'] ?? null,
            'file_size' => $document['file_size'] ?? null,
            'status' => 'submitted',
            'remarks' => 'Linked from donor profile document.',
        ]);
    }
}
