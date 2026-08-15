<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\DonorProfileModel;
use App\Services\AccountService;
use App\Services\DocumentService;
use App\Services\DonorEnrichmentService;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;

class Donors extends BaseController
{
    private const PER_PAGE = 10;

    private DonorProfileModel $donorProfiles;
    private AccountService $accounts;
    private DocumentService $documents;
    private DonorEnrichmentService $enrichment;

    public function __construct()
    {
        $this->donorProfiles = new DonorProfileModel();
        $this->accounts = new AccountService();
        $this->documents = new DocumentService();
        $this->enrichment = new DonorEnrichmentService();
    }

    public function index(): string
    {
        $filters = $this->donorFilters();
        $result = $this->donorProfiles->listPaginated($filters, self::PER_PAGE);
        $result['items'] = $this->enrichment->withDocuments($result['items']);

        return view('admin/donors', [
            'donorPager' => $result,
            'donorFilters' => $filters,
            'bloodTypes' => blood_types(),
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function update(int $donorId): ResponseInterface
    {
        $rules = [
            'first_name' => self::RULE_NAME,
            'last_name' => self::RULE_NAME,
            'blood_type' => 'permit_empty|' . blood_type_in_list_rule(true),
            'contact_number' => self::RULE_CONTACT_OPTIONAL,
            'address' => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $this->donorProfiles->update($donorId, [
            'first_name' => trim((string) $this->request->getPost('first_name')),
            'last_name' => trim((string) $this->request->getPost('last_name')),
            'blood_type' => $this->nullablePost('blood_type'),
            'contact_number' => $this->nullablePost('contact_number'),
            'address' => $this->nullablePost('address'),
        ]);

        return redirect()->to('/admin/donors')->with('message', 'Donor profile updated.');
    }

    public function toggle(int $donorId): ResponseInterface
    {
        $profile = $this->donorProfiles->find($donorId);

        if ($profile === null) {
            return redirect()->back()->with('error', 'Donor profile not found.');
        }

        if (! $this->validate(['active' => 'required|in_list[0,1]'])) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $activeValue = (string) $this->request->getPost('active');
        $active = $activeValue === '1';
        $this->accounts->toggleEntityActive($donorId, $this->donorProfiles, $active);

        return redirect()->to('/admin/donors')->with('message', $active ? 'Donor reactivated.' : 'Donor deactivated.');
    }

    public function viewDocument(int $documentId): ResponseInterface
    {
        return $this->serveDocument(
            $this->documents->findForDownload($documentId, ['deleted_at' => null]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function donorFilters(): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'blood_type' => ['allowed' => blood_types()],
            'access' => ['allowed' => ['active', 'inactive']],
            'sort' => ['allowed' => ['created_desc', 'created_asc', 'name_asc', 'name_desc', 'blood_type_asc'], 'default' => 'created_desc'],
        ]))->parse();
    }
}
