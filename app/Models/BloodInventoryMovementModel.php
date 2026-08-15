<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class BloodInventoryMovementModel extends Model
{
    protected $table = 'blood_inventory_movements';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps = true;
    protected $allowedFields = [
        'blood_inventory_id',
        'movement_type',
        'units',
        'reference_type',
        'reference_id',
        'related_donation_id',
        'related_request_id',
        'destination',
        'reason',
        'note',
    ];

    public function withFullDetails(): self
    {
        return $this->select('blood_inventory_movements.*, blood_inventory.blood_type, donations.donation_code, donations.status AS donation_status, recipient_requests.request_code, appointments.appointment_code')
            ->join('blood_inventory', 'blood_inventory.id = blood_inventory_movements.blood_inventory_id')
            ->join('donations', 'donations.id = blood_inventory_movements.related_donation_id', 'left')
            ->join('recipient_requests', 'recipient_requests.id = blood_inventory_movements.related_request_id', 'left')
            ->join('appointments', 'appointments.id = donations.appointment_id', 'left');
    }

    public function filterByMovementType(string $movementType): self
    {
        if ($movementType !== '') {
            return $this->where('blood_inventory_movements.movement_type', $movementType);
        }

        return $this;
    }

    public function filterByBloodType(string $bloodType): self
    {
        if ($bloodType !== '') {
            return $this->where('blood_inventory.blood_type', $bloodType);
        }

        return $this;
    }

    private const ALLOWED_COLUMNS = [
        'created_at',
        'updated_at',
    ];

    public function dateRange(string $column, ?string $from, ?string $to): self
    {
        if (! in_array($column, self::ALLOWED_COLUMNS, true)) {
            return $this;
        }

        if ($from !== '') {
            $this->where("blood_inventory_movements.{$column} >=", $from);
        }

        if ($to !== '') {
            $this->where("blood_inventory_movements.{$column} <=", $to);
        }

        return $this;
    }

    public function search(string $term): self
    {
        if ($term === '') {
            return $this;
        }

        return $this->groupStart()
            ->like('blood_inventory_movements.note', $term)
            ->orLike('blood_inventory_movements.destination', $term)
            ->orLike('blood_inventory_movements.reason', $term)
            ->orLike('donations.donation_code', $term)
            ->orLike('recipient_requests.request_code', $term)
            ->orLike('appointments.appointment_code', $term)
            ->groupEnd();
    }

    private const ALLOWED_SEARCH_COLUMNS = [
        'related_donation_id',
        'related_request_id',
    ];

    public function existsForColumn(string $column, int $id): bool
    {
        if (! in_array($column, self::ALLOWED_SEARCH_COLUMNS, true)) {
            return false;
        }

        return $this->where($column, $id)
            ->countAllResults() > 0;
    }

    public function sortMovements(string $sort): self
    {
        match ($sort) {
            'created_asc' => $this->orderBy('blood_inventory_movements.created_at', 'ASC'),
            'blood_type_asc' => $this->orderBy('blood_inventory.blood_type', 'ASC')->orderBy('blood_inventory_movements.created_at', 'DESC'),
            'type_asc' => $this->orderBy('blood_inventory_movements.movement_type', 'ASC')->orderBy('blood_inventory_movements.created_at', 'DESC'),
            default => $this->orderBy('blood_inventory_movements.created_at', 'DESC'),
        };

        return $this;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentActivity(int $limit = 6): array
    {
        return $this->select('blood_inventory_movements.movement_type, blood_inventory_movements.units, blood_inventory_movements.created_at, blood_inventory_movements.note, blood_inventory.blood_type, donations.donation_code, appointments.appointment_code')
            ->join('blood_inventory', 'blood_inventory.id = blood_inventory_movements.blood_inventory_id')
            ->join('donations', 'donations.id = blood_inventory_movements.related_donation_id', 'left')
            ->join('appointments', 'appointments.id = donations.appointment_id', 'left')
            ->orderBy('blood_inventory_movements.created_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * @return array<string, int>
     */
    public function weeklyMovementData(string $sinceDate): array
    {
        return $this->select('movement_type, units, created_at')
            ->where('created_at >=', $sinceDate . ' 00:00:00')
            ->findAll();
    }
}
