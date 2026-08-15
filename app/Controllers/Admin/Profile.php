<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AccountCredentialService;
use App\Services\SecurityAuditService;
use CodeIgniter\HTTP\ResponseInterface;

class Profile extends BaseController
{
    private AccountCredentialService $credentials;

    public function __construct()
    {
        $this->credentials = new AccountCredentialService();
    }

    public function show(): string
    {
        return view('admin/profile', [
            'title' => 'Admin Profile - DUGO',
            'email' => auth()->user()?->email ?? '',
        ]);
    }

    public function update(): ResponseInterface
    {
        if (! $this->validate(['email' => self::RULE_EMAIL])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $userId = current_user_id();
        $email = strtolower(trim((string) $this->request->getPost('email')));

        if ($userId === null) {
            SecurityAuditService::log('access_denied', null, (string) $this->request->getIPAddress(), (string) $this->request->getUserAgent()->getAgentString(), 'Admin profile update without authentication');

            return redirect()->to('/login')->with('error', 'Please sign in again.');
        }

        if (($redirect = $this->rejectIfEmailExists($email, $userId)) !== null) {
            return $redirect;
        }

        $this->credentials->updateEmail($userId, $email);

        return redirect()->to('/admin/profile')->with('message', 'Profile updated.');
    }

    public function updatePassword(): ResponseInterface
    {
        return $this->updatePasswordWithRedirect('/admin/profile');
    }
}
