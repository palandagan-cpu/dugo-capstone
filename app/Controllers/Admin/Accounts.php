<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DonorProfileModel;
use App\Models\OrganizationModel;
use App\Models\StaffProfileModel;
use App\Services\AccountCredentialService;
use App\Services\AccountQueryService;
use App\Services\AccountService;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;

class Accounts extends BaseController
{
    private const PER_PAGE = 8;

    private AccountService $accounts;
    private AccountCredentialService $credentials;
    private AccountQueryService $accountQuery;
    private StaffProfileModel $staffProfiles;
    private OrganizationModel $organizations;

    public function __construct()
    {
        $this->accounts = new AccountService();
        $this->credentials = new AccountCredentialService();
        $this->accountQuery = new AccountQueryService();
        $this->staffProfiles = new StaffProfileModel();
        $this->organizations = new OrganizationModel();
    }

    public function index(): string
    {
        $staffFilters = $this->accountFilters('staff');
        $adminFilters = $this->accountFilters('admin');

        return view('admin/accounts', [
            'title' => 'Account Management - DUGO',
            'staffPager' => $this->accountQuery->roleAccounts('staff', $staffFilters, self::PER_PAGE),
            'staffFilters' => $staffFilters,
            'adminPager' => $this->accountQuery->roleAccounts('admin', $adminFilters, self::PER_PAGE),
            'adminFilters' => $adminFilters,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function createStaff(): ResponseInterface
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[160]',
            'email' => self::RULE_EMAIL,
            'password' => self::RULE_PASSWORD,
            'position' => 'permit_empty|max_length[120]',
            'contact_number' => self::RULE_CONTACT_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        try {
            $this->accounts->createStaffAccount(
                $email,
                (string) $this->request->getPost('password'),
                $this->uniqueCode($this->staffProfiles, 'staff_code', 'STF'),
                trim((string) $this->request->getPost('position')) ?: null,
                trim((string) $this->request->getPost('contact_number')) ?: null,
            );
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('errors', ['email' => $e->getMessage()]);
        }

        return redirect()->to('/admin/accounts')->with('message', 'Staff account created successfully.');
    }

    public function createOrganization(): ResponseInterface
    {
        $rules = [
            'organization_name' => 'required|min_length[3]|max_length[190]',
            'contact_person' => self::RULE_NAME,
            'email' => self::RULE_EMAIL,
            'password' => self::RULE_PASSWORD,
            'contact_number' => self::RULE_CONTACT_REQUIRED,
            'address' => self::RULE_ADDRESS,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        try {
            $this->accounts->createOrganizationAccount(
                $email,
                (string) $this->request->getPost('password'),
                $this->uniqueCode($this->organizations, 'organization_code', 'ORG'),
                trim((string) $this->request->getPost('organization_name')),
                trim((string) $this->request->getPost('contact_person')),
                trim((string) $this->request->getPost('contact_number')),
                trim((string) $this->request->getPost('address')),
            );
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('errors', ['email' => $e->getMessage()]);
        }

        return redirect()->to('/admin/organizations')->with('message', 'Organization account created successfully.');
    }

    public function createAdmin(): ResponseInterface
    {
        $rules = [
            'email' => self::RULE_EMAIL,
            'password' => self::RULE_PASSWORD,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        try {
            $this->accounts->createWithRole(
                $email,
                (string) $this->request->getPost('password'),
                'admin',
            );
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('errors', ['email' => $e->getMessage()]);
        }

        return redirect()->to('/admin/accounts')->with('message', 'Admin account created successfully.');
    }

    public function createDonor(): ResponseInterface
    {
        $rules = [
            'first_name' => self::RULE_NAME,
            'last_name' => self::RULE_NAME,
            'email' => self::RULE_EMAIL,
            'contact_number' => self::RULE_CONTACT_REQUIRED,
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'address' => self::RULE_ADDRESS,
            'password' => self::RULE_PASSWORD,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $bloodType = (string) $this->request->getPost('blood_type');

        try {
            $this->accounts->registerDonor(
                $email,
                (string) $this->request->getPost('password'),
                trim((string) $this->request->getPost('first_name')),
                trim((string) $this->request->getPost('last_name')),
                $bloodType,
                trim((string) $this->request->getPost('address')),
                trim((string) $this->request->getPost('contact_number')),
            );
        } catch (\RuntimeException $e) {
            return redirect()->back()->withInput()->with('errors', ['email' => $e->getMessage()]);
        }

        return redirect()->to('/admin/donors')->with('message', 'Donor account created successfully.');
    }

    public function updateStaff(int $userId): ResponseInterface
    {
        $rules = [
            'email' => self::RULE_EMAIL,
            'position' => 'permit_empty|max_length[120]',
            'contact_number' => self::RULE_CONTACT_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $user = model('CodeIgniter\Shield\Models\UserModel')->findById($userId);

        if ($user === null || ! $user->inGroup('staff')) {
            return redirect()->back()->with('error', 'Target user is not a staff member.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        if (($redirect = $this->rejectIfEmailExists($email, $userId)) !== null) {
            return $redirect;
        }

        $this->accounts->updateStaffProfile(
            $userId,
            $email,
            $this->nullablePost('position'),
            $this->nullablePost('contact_number'),
        );

        return redirect()->to('/admin/accounts')->with('message', 'Staff account updated.');
    }

    public function updateAdmin(int $userId): ResponseInterface
    {
        if (! $this->validate(['email' => self::RULE_EMAIL])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $user = model('CodeIgniter\Shield\Models\UserModel')->findById($userId);

        if ($user === null || ! $user->inGroup('admin')) {
            return redirect()->back()->with('error', 'Target user is not an admin.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        if (($redirect = $this->rejectIfEmailExists($email, $userId)) !== null) {
            return $redirect;
        }

        $this->credentials->updateEmail($userId, $email);

        return redirect()->to('/admin/accounts')->with('message', 'Admin account updated.');
    }

    public function toggle(int $userId): ResponseInterface
    {
        if ((int) $userId === (int) current_user_id()) {
            return redirect()->back()->with('error', 'You cannot deactivate your own active session.');
        }

        if (! $this->validate(['active' => 'required|in_list[0,1]'])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $activeValue = (string) $this->request->getPost('active');
        $active = $activeValue === '1';

        try {
            $this->accounts->toggleUserActive($userId, $active);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('message', $active ? 'Account reactivated.' : 'Account deactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function accountFilters(string $prefix): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'access' => ['allowed' => ['active', 'inactive']],
            'sort' => ['allowed' => ['created_desc', 'created_asc', 'email_asc', 'email_desc', 'status_asc'], 'default' => 'created_desc'],
        ], $prefix))->parse() + ['prefix' => $prefix];
    }
}
