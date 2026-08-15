<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BloodInventorySeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        foreach (blood_types() as $bloodType) {
            $existing = $this->db->table('blood_inventory')
                ->select('id')
                ->where('blood_type', $bloodType)
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                continue;
            }

            $this->db->table('blood_inventory')->insert([
                'blood_type' => $bloodType,
                'units_available' => 0,
                'low_threshold' => 10,
                'critical_threshold' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
