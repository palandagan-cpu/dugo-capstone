<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SprintZeroSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultAdminSeeder::class);
        $this->call(BloodInventorySeeder::class);
        $this->call(StarterQuestionnaireSeeder::class);
        $this->call(FaqSeeder::class);
    }
}
