<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorProfileModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class DonorProfileService
{
    private DonorProfileModel $donorProfiles;
    private DonorDocumentService $documentService;

    public function __construct(
        ?DonorProfileModel $donorProfiles = null,
        ?DonorDocumentService $documentService = null,
    ) {
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->documentService = $documentService ?? new DonorDocumentService();
    }

    /**
     * Update donor profile with QR generation and document storage in one transaction.
     *
     * @param array<string, mixed> $data Validated profile data
     */
    public function updateProfile(
        int $profileId,
        array $data,
        ?UploadedFile $governmentId = null,
        ?UploadedFile $medicalDoc = null,
    ): bool {
        $profile = $this->donorProfiles->find($profileId);

        if ($profile === null) {
            throw new \RuntimeException('Donor profile not found.');
        }

        unset($data['profile_status']);

        $this->documentService->storeProfileDocuments($profileId, $governmentId, $medicalDoc);

        $hasGovernmentId = $this->documentService->hasValidGovernmentId($profileId);
        $data['profile_status'] = $hasGovernmentId ? 'complete' : 'incomplete';

        $payload = $hasGovernmentId ? $this->ensureQrToken($profile, $data) : $data;

        $this->donorProfiles->builder()->where('id', $profileId)->update($payload);

        return $hasGovernmentId;
    }

    /**
     * Ensure the profile has a QR token. Generates one if missing.
     *
     * @param array<string, mixed> $profile
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function ensureQrToken(array $profile, array $data): array
    {
        if (empty($profile['qr_token'])) {
            $data['qr_token'] = $this->generateUniqueQrToken();
        }

        if (empty($profile['qr_generated_at'])) {
            $data['qr_generated_at'] = date('Y-m-d H:i:s');
        }

        return $data;
    }

    private function generateUniqueQrToken(): string
    {
        do {
            $token = generate_qr_token();
        } while ($this->donorProfiles->where('qr_token', $token)->first() !== null);

        return $token;
    }
}
