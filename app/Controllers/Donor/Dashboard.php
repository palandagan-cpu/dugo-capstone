<?php

declare(strict_types=1);

namespace App\Controllers\Donor;

use App\Services\DashboardService;
use App\Services\InventoryService;
use CodeIgniter\HTTP\ResponseInterface;

class Dashboard extends BaseController
{
    private InventoryService $inventoryService;
    private DashboardService $dashboardService;

    public function __construct()
    {
        parent::__construct();
        $this->inventoryService = new InventoryService();
        $this->dashboardService = new DashboardService();
    }

    public function index(): ResponseInterface|string
    {
        $profile = $this->requireProfile();
        $donorProfileId = (int) $profile['id'];
        $inventoryRows = $this->inventoryService->buildInventoryRows();
        $data = $this->dashboardService->donorDashboardData($donorProfileId, $inventoryRows);

        return view('donor/dashboard', $this->context->viewData($profile) + $data + [
            'inventoryRows' => $inventoryRows,
            'inventoryCapacity' => 140,
        ]);
    }
}
