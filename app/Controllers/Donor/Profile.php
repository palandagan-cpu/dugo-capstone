<?php

declare(strict_types=1);

namespace App\Controllers\Donor;

use App\Services\DocumentService;
use App\Services\DonorDocumentService;
use App\Services\DonorProfileService;
use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\ResponseInterface;

class Profile extends BaseController
{
    private DonorProfileService $profileService;
    private DonorDocumentService $documentService;
    private DocumentService $documentDownloadService;

    public function __construct()
    {
        parent::__construct();
        $this->profileService = new DonorProfileService();
        $this->documentService = new DonorDocumentService();
        $this->documentDownloadService = new DocumentService();
    }

    public function updatePassword(): ResponseInterface
    {
        return $this->updatePasswordWithRedirect('/profile');
    }

    public function show(): ResponseInterface|string
    {
        $profile = $this->context->profile();

        if ($profile === null) {
            return view('donor/profile_missing');
        }

        return view('donor/profile', $this->context->viewData($profile));
    }

    public function update(): ResponseInterface
    {
        $profile = $this->requireProfile();

        $rules = [
            'first_name' => self::RULE_NAME,
            'last_name' => self::RULE_NAME,
            'sex' => 'required|in_list[male,female,other,prefer_not_to_say]',
            'birthdate' => 'required|valid_date[Y-m-d]',
            'weight_kg' => 'required|numeric|greater_than[0]|less_than_equal_to[300]',
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'address' => self::RULE_ADDRESS,
            'contact_number' => self::RULE_CONTACT_REQUIRED,
            'emergency_contact_name' => 'permit_empty|max_length[160]|regex_match[/^[\p{L}\s\-\'\.]+$/u]',
            'emergency_contact_number' => self::RULE_CONTACT_OPTIONAL,
        ];

        $governmentId = $this->request->getFile('government_id');
        $medicalDoc = $this->request->getFile('medical_document');

        if ($governmentId !== null && $governmentId->getError() === UPLOAD_ERR_OK) {
            $rules['government_id'] = 'max_size[government_id,4096]|ext_in[government_id,pdf,jpg,jpeg,png]|mime_in[government_id,application/pdf,image/jpeg,image/png]';
        }

        if ($medicalDoc !== null && $medicalDoc->getError() === UPLOAD_ERR_OK) {
            $rules['medical_document'] = 'max_size[medical_document,4096]|ext_in[medical_document,pdf,jpg,jpeg,png]|mime_in[medical_document,application/pdf,image/jpeg,image/png]';
        }

        if ($rules !== [] && ! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $birthdate = (string) $this->request->getPost('birthdate');
        $age = (int) (new DateTime($birthdate))->diff(new DateTime())->y;

        if ($age < 16 || $age > 65) {
            return redirect_back_with_errors([
                'birthdate' => 'Donors must be between 16 and 65 years old.',
            ]);
        }

        $bloodType = (string) $this->request->getPost('blood_type');

        $profileComplete = $this->profileService->updateProfile(
            (int) $profile['id'],
            [
                'first_name' => trim((string) $this->request->getPost('first_name')),
                'last_name' => trim((string) $this->request->getPost('last_name')),
                'sex' => (string) $this->request->getPost('sex'),
                'birthdate' => (string) $this->request->getPost('birthdate'),
                'weight_kg' => (string) $this->request->getPost('weight_kg'),
                'blood_type' => $bloodType === 'Unknown' ? null : $bloodType,
                'address' => trim((string) $this->request->getPost('address')),
                'contact_number' => trim((string) $this->request->getPost('contact_number')),
                'emergency_contact_name' => $this->nullablePost('emergency_contact_name'),
                'emergency_contact_number' => $this->nullablePost('emergency_contact_number'),
            ],
            $governmentId,
            $medicalDoc,
        );

        $message = $profileComplete
            ? 'Profile updated. Your donor QR ID and identity documents are now up to date.'
            : 'Profile updated. Upload a valid government ID to complete your donor profile and activate your QR ID.';

        return redirect()
            ->to('/profile')
            ->with('message', $message);
    }

    public function viewDocument(int $documentId): DownloadResponse|ResponseInterface
    {
        $profile = $this->requireProfile();

        return $this->serveDocument(
            $this->documentDownloadService->findForDownload($documentId, ['donor_profile_id' => (int) $profile['id'], 'deleted_at' => null]),
        );
    }
}
