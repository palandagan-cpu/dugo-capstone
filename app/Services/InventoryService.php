<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodInventoryModel;
use App\Models\BloodInventoryMovementModel;
use App\Services\Concerns\WrapsDatabaseTransactions;
use RuntimeException;

class InventoryService
{
    use WrapsDatabaseTransactions;

    private const DEFAULT_LOW_THRESHOLD = 10;
    private const DEFAULT_CRITICAL_THRESHOLD = 5;

    private BloodInventoryModel $inventory;
    private BloodInventoryMovementModel $movements;

    public function __construct(
        ?BloodInventoryModel $inventory = null,
        ?BloodInventoryMovementModel $movements = null,
    ) {
        $this->inventory = $inventory ?? new BloodInventoryModel();
        $this->movements = $movements ?? new BloodInventoryMovementModel();
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrCreateForBloodType(string $bloodType): array
    {
        $inventory = $this->inventory->findByBloodType($bloodType);

        if ($inventory !== null) {
            return $inventory;
        }

        $this->inventory->insert([
            'blood_type' => $bloodType,
            'units_available' => 0,
            'low_threshold' => self::DEFAULT_LOW_THRESHOLD,
            'critical_threshold' => self::DEFAULT_CRITICAL_THRESHOLD,
        ]);

        return [
            'id' => (int) $this->inventory->insertID(),
            'blood_type' => $bloodType,
            'units_available' => 0,
            'low_threshold' => self::DEFAULT_LOW_THRESHOLD,
            'critical_threshold' => self::DEFAULT_CRITICAL_THRESHOLD,
        ];
    }

    public function deduct(int $inventoryId, int $units, string $errorMessage = 'Available stock is not enough.'): void
    {
        if (! $this->inventory->deductUnits($inventoryId, $units)) {
            throw new \RuntimeException($errorMessage);
        }
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function movementHistoryPaginated(array $filters, int $perPage = 15): array
    {
        $builder = $this->movements->withFullDetails()
            ->search((string) $filters['search'])
            ->filterByMovementType((string) $filters['movement_type'])
            ->filterByBloodType((string) $filters['blood_type'])
            ->dateRange('created_at', (string) $filters['date_from'], (string) $filters['date_to'])
            ->sortMovements((string) $filters['sort'])
            ->builder();

        return \App\Support\QueryHelper::paginateBuilder($builder, (int) $filters['page'], $perPage);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function buildInventoryRows(): array
    {
        return enrich_inventory_rows($this->inventory->allRows());
    }

    public function ensureAllBloodTypesExist(): void
    {
        foreach (blood_types() as $bloodType) {
            $this->getOrCreateForBloodType($bloodType);
        }
    }

    /**
     * @param list<array<string, mixed>> $inventoryRows
     */
    public function computeTotalUnits(array $inventoryRows): int
    {
        return array_sum(array_map(
            static fn (array $row): int => (int) $row['units_available'],
            $inventoryRows,
        ));
    }

    public function movementExists(string $column, int $id): bool
    {
        return $this->movements->existsForColumn($column, $id);
    }

    public function insertMovement(
        int $inventoryId,
        string $movementType,
        int $units,
        int $balanceAfter,
        ?string $note = null,
        ?int $relatedDonationId = null,
        ?int $relatedRequestId = null,
        ?string $destination = null,
        ?string $reason = null,
        int $processedBy = 0,
    ): void {
        $referenceType = match (true) {
            $relatedDonationId !== null => 'donation',
            $relatedRequestId !== null => 'recipient_request',
            default => $movementType,
        };

        $this->movements->builder()->insert([
            'blood_inventory_id' => $inventoryId,
            'movement_type' => $movementType,
            'units' => $units,
            'balance_after' => $balanceAfter,
            'reference_type' => $referenceType,
            'reference_id' => $relatedDonationId ?? $relatedRequestId,
            'related_donation_id' => $relatedDonationId,
            'related_request_id' => $relatedRequestId,
            'destination' => $destination,
            'reason' => $reason,
            'note' => $note,
            'processed_by' => $processedBy,
            'created_by' => $processedBy,
        ]);
    }

    /**
     * Fulfills a recipient request: validates stock, deducts units, and records movement.
     *
     * @param array<string, mixed> $request Must contain 'id', 'blood_type', 'units_needed', 'request_code'.
     */
    public function fulfillRequest(array $request, int $userId): int
    {
        $inventory = $this->getOrCreateForBloodType((string) $request['blood_type']);
        $units = (int) $request['units_needed'];
        $currentUnits = (int) $inventory['units_available'];

        if ($currentUnits < $units) {
            throw new RuntimeException('Available stock is not enough to fulfill this request.');
        }

        $this->deduct((int) $inventory['id'], $units, 'Available stock is not enough to fulfill this request.');
        $updatedInventory = $this->getOrCreateForBloodType((string) $request['blood_type']);
        $balanceAfter = (int) $updatedInventory['units_available'];

        $this->insertMovement(
            (int) $inventory['id'],
            'request_fulfilled',
            $units,
            $balanceAfter,
            'Fulfilled recipient request ' . (string) $request['request_code'],
            null,
            (int) $request['id'],
            null,
            null,
            $userId,
        );

        return $balanceAfter;
    }

    /**
     * Posts a donation to inventory: updates donation status, adds units, records movement.
     */
    public function postDonationToInventory(array $donation, string $remarks, int $userId): void
    {
        $donationId = (int) $donation['id'];

        if ($this->movementExists('related_donation_id', $donationId)) {
            throw new RuntimeException('This donation has already been posted to inventory.');
        }

        $inventory = $this->getOrCreateForBloodType((string) $donation['blood_type']);
        $units = (int) $donation['units'];

        if (! $this->inventory->incrementUnits((int) $inventory['id'], $units)) {
            throw new RuntimeException('Failed to update inventory for this donation.');
        }

        $updatedInventory = $this->inventory->findByBloodType((string) $donation['blood_type']);
        $balanceAfter = $updatedInventory !== null ? (int) $updatedInventory['units_available'] : 0;

        $this->insertMovement(
            (int) $inventory['id'],
            'donation_available',
            $units,
            $balanceAfter,
            'Donation cleared testing',
            $donationId,
            null,
            null,
            null,
            $userId,
        );
    }

    /**
     * Records an inventory movement: validates business rules, checks stock, deducts, and inserts the movement.
     */
    public function recordMovement(
        string $bloodType,
        int $units,
        string $movementType,
        ?string $destination,
        ?string $reason,
        ?string $remarks,
        int $userId,
    ): void {
        $this->transaction(function () use ($bloodType, $units, $movementType, $destination, $reason, $remarks, $userId): void {
            if ($movementType === 'transfer' && ($destination === null || $destination === '')) {
                throw new RuntimeException('Destination is required for transfer movements.');
            }

            if ($reason === null || $reason === '') {
                throw new RuntimeException('Reason is required for this inventory movement.');
            }

            $inventory = $this->getOrCreateForBloodType($bloodType);
            $currentUnits = (int) $inventory['units_available'];

            if ($currentUnits < $units) {
                throw new RuntimeException('Available stock is not enough for this movement.');
            }

            $this->deduct((int) $inventory['id'], $units, 'Available stock is not enough for this movement.');
            $updatedInventory = $this->getOrCreateForBloodType($bloodType);
            $balanceAfter = (int) $updatedInventory['units_available'];

            $this->insertMovement(
                (int) $inventory['id'],
                $movementType,
                $units,
                $balanceAfter,
                $remarks === '' ? null : $remarks,
                null,
                null,
                $destination === '' ? null : $destination,
                $reason,
                $userId,
            );
        });
    }
}
