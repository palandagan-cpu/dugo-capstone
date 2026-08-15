<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\DonationService;
use App\Services\InventoryService;
use App\Services\RecordResolver;
use App\Support\FilterSet;
use CodeIgniter\HTTP\ResponseInterface;
use RuntimeException;
use Throwable;

class Inventory extends BaseController
{
    private const CAPACITY = 140;
    private const MOVEMENT_TYPES = ['donation_available', 'request_fulfilled', 'disposal', 'transfer'];

    private InventoryService $inventoryService;
    private DonationService $donationService;
    private RecordResolver $recordResolver;

    public function __construct()
    {
        $this->inventoryService = new InventoryService();
        $this->donationService = new DonationService();
        $this->recordResolver = new RecordResolver();
    }

    public function index(): string
    {
        $this->inventoryService->ensureAllBloodTypesExist();
        $inventoryRows = $this->inventoryService->buildInventoryRows();
        $movementFilters = $this->movementFilters();
        $movementPage = $this->inventoryService->movementHistoryPaginated($movementFilters);
        $inventoryTotal = $this->inventoryService->computeTotalUnits($inventoryRows);

        $processedByLabels = $this->recordResolver->resolveUsers(array_column($movementPage['items'], 'processed_by'));

        return view('inventory/index', [
            'title' => 'Inventory - DUGO',
            'layout' => $this->layout(),
            'basePath' => $this->basePath('inventory'),
            'inventoryRows' => $inventoryRows,
            'inventoryTotal' => $inventoryTotal,
            'inventoryCapacity' => self::CAPACITY,
            'capacityPercent' => inventory_capacity_percent($inventoryTotal, self::CAPACITY),
            'criticalRows' => array_values(array_filter(
                $inventoryRows,
                static fn (array $row): bool => (string) $row['status'] === 'Critical',
            )),
            'movementPager' => $movementPage,
            'movementFilters' => $movementFilters,
            'movementTypes' => self::MOVEMENT_TYPES,
            'bloodTypes' => blood_types(),
            'processedByLabels' => $processedByLabels,
            'queryParams' => $this->request->getGet(),
        ]);
    }

    public function recordMovement(): ResponseInterface
    {
        $rules = [
            'blood_type' => 'required|' . blood_type_in_list_rule(true),
            'units' => 'required|is_natural_no_zero',
            'movement_type' => 'required|in_list[transfer,disposal]',
            'destination' => 'permit_empty|max_length[190]',
            'reason' => 'permit_empty|max_length[120]',
            'remarks' => 'permit_empty|max_length[255]',
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $errorPath = $this->basePath('inventory');

        try {
            $this->inventoryService->recordMovement(
                (string) $this->request->getPost('blood_type'),
                (int) $this->request->getPost('units'),
                (string) $this->request->getPost('movement_type'),
                trim((string) $this->request->getPost('destination')),
                trim((string) $this->request->getPost('reason')),
                trim((string) $this->request->getPost('remarks')),
                current_user_id(),
            );
        } catch (RuntimeException $exception) {
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable) {
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($errorPath, 'Inventory movement recorded.');
    }

    public function updateDonationStatus(int $donationId): ResponseInterface
    {
        $returnPath = $this->returnPath($this->basePath('inventory'), $this->basePath('inventory'), $this->basePath('donations'));
        $rules = [
            'status' => 'required|in_list[available,rejected,discarded]',
            'remarks' => self::RULE_REMARKS_OPTIONAL,
        ];

        if (! $this->validate($rules)) {
            return redirect_back_with_errors($this->validator?->getErrors() ?? []);
        }

        $errorPath = $returnPath;

        try {
            $this->donationService->reviewDonation(
                $donationId,
                (string) $this->request->getPost('status'),
                trim((string) $this->request->getPost('remarks')),
                current_user_id(),
            );
        } catch (RuntimeException $exception) {
            log_message('error', 'updateDonationStatus RuntimeException: ' . $exception->getMessage());
            return redirect_with_error($errorPath, $exception->getMessage());
        } catch (Throwable $exception) {
            log_message('error', 'updateDonationStatus Throwable: ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
            return redirect_with_error($errorPath, 'Something went wrong. Please try again.');
        }

        return redirect_with_success($errorPath, 'Donation status updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function movementFilters(): array
    {
        return (new FilterSet($this->request, [
            'page' => ['validate' => 'page', 'default' => 1],
            'search' => [],
            'movement_type' => ['allowed' => self::MOVEMENT_TYPES],
            'blood_type' => ['allowed' => blood_types()],
            'date_from' => ['validate' => 'date'],
            'date_to' => ['validate' => 'date'],
            'sort' => ['allowed' => ['created_desc', 'created_asc', 'blood_type_asc', 'type_asc'], 'default' => 'created_desc'],
        ], 'movement_'))->parse();
    }
}
