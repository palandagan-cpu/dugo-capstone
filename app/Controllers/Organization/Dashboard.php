<?php

declare(strict_types=1);

namespace App\Controllers\Organization;

use App\Controllers\BaseController;
use App\Services\OrganizationService;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;

class Dashboard extends BaseController
{
    private OrganizationService $organizationService;

    public function __construct()
    {
        $this->organizationService = new OrganizationService();
    }

    public function index(): ResponseInterface|string
    {
        $organization = $this->organizationService->currentOrganization(current_user_id());

        if ($organization === null) {
            return redirect_with_error(
                '/organization/profile',
                'We could not find your organization profile. Please contact support or complete your profile.',
            );
        }

        $stats = $this->organizationService->dashboardStats((int) $organization['id']);
        $filters = $this->historyFilters();

        return view('organization/dashboard', [
            'title' => 'Organization Dashboard - DUGO',
            'organization' => $organization,
            'profileComplete' => $this->organizationService->isProfileComplete($organization),
            'stats' => $stats,
            'historyPager' => $this->organizationService->eventHistoryWithDetails((int) $organization['id'], $filters),
            'filters' => $filters,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function historyFilters(): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'status' => ['allowed' => ['pending', 'under_review', 'approved', 'upcoming', 'ongoing', 'completed', 'rejected', 'cancelled']],
            'date_from' => ['validate' => 'date'],
            'date_to' => ['validate' => 'date'],
            'sort' => ['allowed' => [
                'event_date_desc', 'event_date_asc', 'title_asc', 'title_desc',
                'status_asc', 'status_desc', 'expected_slots_desc', 'expected_slots_asc',
            ], 'default' => 'event_date_desc'],
        ]))->parse();
    }
}
