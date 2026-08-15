<?php

declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Controllers\BaseController;
use App\Models\StaffProfileModel;
use App\Services\AccountService;
use App\Services\SecurityAuditService;
use CodeIgniter\HTTP\ResponseInterface;

class Profile extends BaseController
{
    private AccountService $accounts;
    private StaffProfileModel $staffProfiles;

    public function __construct()
    {
        $this->accounts = new AccountService();
        $this->staffProfiles = new StaffProfileModel();
    }

    public function profile(): string
    {
        $userId = current_user_id();

        return view('staff/profile', [
            'title' => 'Staff Profile - DUGO',
            'email' => auth()->user()?->email ?? '',
            'profile' => $userId === null ? null : $this->staffProfiles->where('user_id', $userId)->first(),
        ]);
    }

    public function updateProfile(): ResponseInterface
    {
        $rules = [
            'email' => self::RULE_EMAIL,
            'position' => 'permit_empty|max_length[120]',
            'contact_number' => self::RULE_CONTACT_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $userId = current_user_id();
        $email = strtolower(trim((string) $this->request->getPost('email')));

        if ($userId === null) {
            SecurityAuditService::log('access_denied', null, (string) $this->request->getIPAddress(), (string) $this->request->getUserAgent()->getAgentString(), 'Staff profile update without authentication');

            return redirect()->to('/login')->with('error', 'Please sign in again.');
        }

        if (($redirect = $this->rejectIfEmailExists($email, $userId)) !== null) {
            return $redirect;
        }

        $this->accounts->updateStaffProfile(
            $userId,
            $email,
            $this->nullablePost('position'),
            $this->nullablePost('contact_number'),
        );

        return redirect()->to('/staff/profile')->with('message', 'Profile updated.');
    }

    public function updatePassword(): ResponseInterface
    {
        return $this->updatePasswordWithRedirect('/staff/profile');
    }
}
