<?php

declare(strict_types=1);

namespace App\Controllers\Organization;

use App\Controllers\BaseController;
use App\Services\OrganizationService;
use CodeIgniter\HTTP\ResponseInterface;

class Profile extends BaseController
{
    private OrganizationService $organizationService;

    public function __construct()
    {
        $this->organizationService = new OrganizationService();
    }

    public function profile(): string
    {
        $organization = $this->organizationService->currentOrganization(current_user_id());
        $organizationId = $organization === null ? null : (int) $organization['id'];

        return view('organization/profile', [
            'title' => 'Organization Profile - DUGO',
            'organization' => $organization,
            'profileComplete' => $organization !== null && $this->organizationService->isProfileComplete($organization),
            'stats' => $organizationId === null ? $this->organizationService->emptyStats() : $this->organizationService->dashboardStats($organizationId),
        ]);
    }

    public function updateProfile(): ResponseInterface
    {
        $rules = [
            'organization_name' => 'required|min_length[3]|max_length[190]',
            'organization_type' => 'required|min_length[3]|max_length[120]',
            'contact_person' => self::RULE_NAME,
            'president_term' => 'required|min_length[4]|max_length[80]|regex_match[/^\d{4}[ -]?-[ -]?\d{4}$/]',
            'email' => 'required|valid_email|max_length[190]',
            'contact_number' => self::RULE_CONTACT_REQUIRED,
            'address' => self::RULE_ADDRESS,
        ];

        $errors = [
            'president_term' => [
                'regex_match' => 'The President Term must be in YYYY-YYYY format (e.g., 2026-2027).',
            ],
            'contact_number' => [
                'regex_match' => 'The contact number must be a valid Philippines phone number (e.g., 09171234567, +63 917 123 4567, 02-8123-4567).',
            ],
        ];

        if (! $this->validate($rules, $errors)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $this->organizationService->createOrUpdateProfile(current_user_id(), [
            'user_id' => current_user_id(),
            'name' => trim((string) $this->request->getPost('organization_name')),
            'organization_type' => trim((string) $this->request->getPost('organization_type')),
            'contact_person' => trim((string) $this->request->getPost('contact_person')),
            'president_term' => trim((string) $this->request->getPost('president_term')),
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'contact_number' => trim((string) $this->request->getPost('contact_number')),
            'address' => trim((string) $this->request->getPost('address')),
        ]);

        return redirect()
            ->to('/organization/profile')
            ->with('message', 'Your organization profile has been saved successfully.');
    }

    public function updatePassword(): ResponseInterface
    {
        return $this->updatePasswordWithRedirect('/organization/profile');
    }
}
