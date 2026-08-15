<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RecipientRequestModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use CodeIgniter\HTTP\Files\UploadedFile;
use RuntimeException;

class RecipientRequestService
{
    use WrapsDatabaseTransactions;

    private RecipientRequestModel $recipientRequests;
    private InventoryService $inventoryService;
    private EmailNotificationService $emailService;
    private UploadService $uploadService;
    private CodeGeneratorService $codeGenerator;
    private NotificationService $notifications;

    public function __construct(
        ?RecipientRequestModel $recipientRequests = null,
        ?InventoryService $inventoryService = null,
        ?EmailNotificationService $emailService = null,
        ?UploadService $uploadService = null,
        ?CodeGeneratorService $codeGenerator = null,
        ?NotificationService $notifications = null,
    ) {
        $this->recipientRequests = $recipientRequests ?? new RecipientRequestModel();
        $this->inventoryService = $inventoryService ?? new InventoryService();
        $this->emailService = $emailService ?? new EmailNotificationService();
        $this->uploadService = $uploadService ?? new UploadService();
        $this->codeGenerator = $codeGenerator ?? new CodeGeneratorService();
        $this->notifications = $notifications ?? new NotificationService();
    }

    /**
     * @return array<string, mixed>
     */
    public function find(int $requestId): array
    {
        $request = $this->recipientRequests->findActiveById($requestId);

        if ($request === null) {
            throw new RuntimeException('Recipient request was not found.');
        }

        return $request;
    }

    public function fulfill(int $requestId, string $remarks, int $userId): void
    {
        $this->transaction(function () use ($requestId, $remarks, $userId): void {
            $request = $this->find($requestId);

            if ((string) $request['status'] !== 'approved') {
                throw new RuntimeException('Only approved requests can be fulfilled.');
            }

            if ($this->inventoryService->movementExists('related_request_id', $requestId)) {
                throw new RuntimeException('This request has already been fulfilled.');
            }

            $this->inventoryService->fulfillRequest($request, $userId);

            $this->recipientRequests->transitionStatus($requestId, 'approved', [
                'status' => 'fulfilled',
                'remarks' => $remarks === '' ? ($request['remarks'] ?? null) : $remarks,
                'status_updated_by' => $userId,
                'status_updated_at' => date('Y-m-d H:i:s'),
                'fulfilled_by' => $userId,
                'fulfilled_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            if ($this->recipientRequests->db->affectedRows() !== 1) {
                throw new RuntimeException('This request could not be marked fulfilled.');
            }
        });
    }

    public function transitionStatus(int $requestId, string $status, string $remarks, int $userId): void
    {
        $this->transaction(function () use ($requestId, $status, $remarks, $userId): void {
            $request = $this->find($requestId);
            $fromStatus = (string) $request['status'];
            $this->assertStatusTransition($fromStatus, $status);

            if ($status === 'approved') {
                $inventory = $this->inventoryService->getOrCreateForBloodType((string) $request['blood_type']);
                $available = (int) $inventory['units_available'];
                $needed = (int) $request['units_needed'];

                if ($available < $needed) {
                    throw new RuntimeException("Insufficient stock: {$available} unit(s) available, {$needed} needed.");
                }
            }

            $this->updateRequestStatus($requestId, $fromStatus, $status, $remarks, $userId);

            if ($status !== 'fulfilled') {
                $this->emailService->sendRecipientRequestStatus($request, $status);
            }
        });
    }

    public function openReview(int $requestId, int $userId): bool
    {
        return $this->transaction(function () use ($requestId, $userId): bool {
            $request = $this->find($requestId);

            if ((string) $request['status'] === 'pending') {
                $this->updateRequestStatus($requestId, 'pending', 'under_review', (string) ($request['remarks'] ?? ''), $userId);

                return true;
            }

            return false;
        });
    }

    /**
     * Submit a blood request from the public-facing form, handling file upload atomically.
     *
     * @param array<string, mixed> $data
     * @param UploadedFile|null    $file
     * @return array{success: bool, errors?: array<string, string>}
     */
    public function submitWithUpload(array $data, ?UploadedFile $file = null): array
    {
        $relativePath = null;

        if ($file !== null && $file->isValid()) {
            $uploadResult = $this->uploadService->storeFile($file, 'recipient_requests', 'recipient-request');

            if (! $uploadResult['success']) {
                return ['success' => false, 'errors' => ['hospital_request_form' => $uploadResult['error']]];
            }

            $relativePath = $uploadResult['relative_path'];
        }

        $data['hospital_request_form_path'] = $relativePath ?? '';
        $result = $this->submitFromPublic($data);

        if (! $result['success'] && $relativePath !== null) {
            $this->uploadService->deleteFile($relativePath);
        }

        return $result;
    }

    /**
     * Submit a blood request from the public-facing form.
     *
     * @param array<string, mixed> $data
     */
    public function submitFromPublic(array $data): array
    {
        $payload = [
            'request_code' => $this->codeGenerator->uniqueCode($this->recipientRequests, 'request_code', 'REQ'),
            'requester_name' => trim((string) ($data['requester_name'] ?? '')),
            'requester_age' => (int) ($data['requester_age'] ?? 0),
            'requester_phone' => trim((string) ($data['requester_phone'] ?? '')),
            'requester_email' => strtolower(trim((string) ($data['requester_email'] ?? ''))),
            'requester_address' => trim((string) ($data['requester_address'] ?? '')),
            'release_method' => (string) ($data['release_method'] ?? 'pickup'),
            'patient_name' => trim((string) ($data['patient_name'] ?? '')),
            'patient_age' => (int) ($data['patient_age'] ?? 0),
            'patient_sex' => (string) ($data['patient_sex'] ?? ''),
            'patient_status' => (string) ($data['patient_status'] ?? ''),
            'blood_type' => (string) ($data['blood_type'] ?? ''),
            'blood_component' => (string) ($data['blood_component'] ?? ''),
            'units_needed' => (int) ($data['units_needed'] ?? 0),
            'diagnosis' => trim((string) ($data['diagnosis'] ?? '')),
            'physician' => trim((string) ($data['physician'] ?? '')),
            'hospital_request_form_path' => (string) ($data['hospital_request_form_path'] ?? ''),
            'status' => 'pending',
        ];

        $saved = $this->recipientRequests->builder()->insert($payload);

        if ($saved === false) {
            return ['success' => false, 'errors' => $this->recipientRequests->errors()];
        }

        $requestId = (int) $saved;
        $this->notifications->notifyAdmins(
            'new_blood_request_submitted',
            'New blood request submitted',
            (string) $payload['patient_name'] . ' needs ' . (string) $payload['units_needed'] . ' unit(s) of ' . (string) $payload['blood_type'] . '.',
            'recipient_request',
            $requestId,
            ['url' => '/admin/recipients'],
            'recipient-request-' . $requestId,
        );

        return ['success' => true];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function approvedQueueQuery(array $filters): \App\Models\RecipientRequestModel
    {
        return $this->recipientRequests
            ->withStock()
            ->filterByStatuses(['approved'])
            ->searchable((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->orderBy('recipient_requests.created_at', 'ASC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function pendingReviewQuery(array $filters): \App\Models\RecipientRequestModel
    {
        return $this->recipientRequests
            ->withStock()
            ->filterByStatuses(['pending', 'under_review'])
            ->searchable((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->orderBy('recipient_requests.created_at', 'ASC');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function historyQuery(array $filters): \App\Models\RecipientRequestModel
    {
        return $this->recipientRequests
            ->withStock()
            ->filterByStatuses(['fulfilled', 'rejected', 'cancelled', 'insufficient_stock'])
            ->searchable((string) $filters['search'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->orderByStatusUpdated('DESC');
    }

    private function assertStatusTransition(string $currentStatus, string $nextStatus): void
    {
        $allowed = match ($nextStatus) {
            'under_review' => ['pending'],
            'approved' => ['pending', 'under_review', 'insufficient_stock'],
            'rejected' => ['pending', 'under_review', 'approved', 'insufficient_stock'],
            'cancelled' => ['pending', 'under_review', 'approved', 'insufficient_stock'],
            'insufficient_stock' => ['pending', 'under_review', 'approved'],
            default => [],
        };

        if (! in_array($currentStatus, $allowed, true)) {
            throw new RuntimeException('This status change is not allowed for the current request state.');
        }
    }

    private function updateRequestStatus(int $requestId, string $fromStatus, string $status, string $remarks, int $userId): void
    {
        $this->recipientRequests->transitionStatus($requestId, $fromStatus, [
            'status' => $status,
            'remarks' => $remarks === '' ? null : $remarks,
            'reviewed_by' => $userId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'status_updated_by' => $userId,
            'status_updated_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($this->recipientRequests->db->affectedRows() !== 1) {
            throw new RuntimeException('Recipient request status was not changed.');
        }
    }
}
