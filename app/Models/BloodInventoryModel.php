<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BloodInventoryModel extends Model
{
    protected $table = 'blood_inventory';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'blood_type',
        'units_available',
        'low_threshold',
        'critical_threshold',
    ];

    public function findByBloodType(string $bloodType): ?array
    {
        return $this->where('blood_type', $bloodType)->first();
    }

    public function deductUnits(int $inventoryId, int $units): bool
    {
        $this->builder()
            ->set('units_available', 'units_available - ' . $units, false)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where('id', $inventoryId)
            ->where('units_available >=', $units)
            ->update();

        return $this->db->affectedRows() === 1;
    }

    public function setUnitsAvailable(int $inventoryId, int $unitsAvailable): void
    {
        $this->update($inventoryId, [
            'units_available' => $unitsAvailable,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function incrementUnits(int $inventoryId, int $units): bool
    {
        $this->builder()
            ->set('units_available', 'units_available + ' . $units, false)
            ->set('updated_at', date('Y-m-d H:i:s'))
            ->where('id', $inventoryId)
            ->update();

        return $this->db->affectedRows() === 1;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allRows(): array
    {
        return $this->orderBy('blood_type', 'ASC')->findAll();
    }

    public function totalUnitsAvailable(): int
    {
        return (int) ($this->builder()
            ->selectSum('units_available')
            ->get()
            ->getRowArray()['units_available'] ?? 0);
    }
}
