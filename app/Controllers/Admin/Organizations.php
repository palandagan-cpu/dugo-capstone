<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\OrganizationModel;
use App\Services\AccountService;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;

class Organizations extends BaseController
{
    private const PER_PAGE = 10;

    private OrganizationModel $organizationModel;
    private AccountService $accounts;

    public function __construct()
    {
        $this->organizationModel = new OrganizationModel();
        $this->accounts = new AccountService();
    }

    public function index(): string
    {
        $filters = $this->organizationFilters();

        return view('admin/organizations', [
            'organizationPager' => $this->organizationModel->listPaginated($filters, self::PER_PAGE),
            'organizationFilters' => $filters,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function update(int $organizationId): ResponseInterface
    {
        $rules = [
            'name' => 'required|min_length[3]|max_length[190]',
            'contact_person' => self::RULE_NAME,
            'email' => 'required|valid_email|max_length[190]',
            'contact_number' => self::RULE_CONTACT_REQUIRED,
            'address' => self::RULE_ADDRESS,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $organization = $this->organizationModel->find($organizationId);

        if ($organization === null) {
            return redirect()->back()->with('error', 'Organization not found.');
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));

        if (($redirect = $this->rejectIfEmailExists($email, (int) $organization['user_id'])) !== null) {
            return $redirect;
        }

        $this->accounts->updateOrganization($organizationId, [
            'name' => trim((string) $this->request->getPost('name')),
            'contact_person' => trim((string) $this->request->getPost('contact_person')),
            'email' => $email,
            'contact_number' => trim((string) $this->request->getPost('contact_number')),
            'address' => trim((string) $this->request->getPost('address')),
        ], $email);

        return redirect()->to('/admin/organizations')->with('message', 'Organization updated.');
    }

    public function toggle(int $organizationId): ResponseInterface
    {
        $organization = $this->organizationModel->find($organizationId);

        if ($organization === null) {
            return redirect()->back()->with('error', 'Organization not found.');
        }

        if (! $this->validate(['active' => 'required|in_list[0,1]'])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $activeValue = (string) $this->request->getPost('active');
        $active = $activeValue === '1';
        $this->accounts->toggleEntityActive($organizationId, $this->organizationModel, $active);

        return redirect()->to('/admin/organizations')->with('message', $active ? 'Organization reactivated.' : 'Organization deactivated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function organizationFilters(): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'access' => ['allowed' => ['active', 'inactive']],
            'sort' => ['allowed' => ['created_desc', 'created_asc', 'name_asc', 'name_desc', 'events_desc', 'events_asc'], 'default' => 'created_desc'],
        ]))->parse();
    }
}
