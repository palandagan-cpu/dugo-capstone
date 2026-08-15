<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Shield\Models\UserModel;

class CreateTestUsers extends BaseCommand
{
    protected $group = 'test';
    protected $name = 'test:create-users';
    protected $description = 'Create test users for E2E testing';

    public function run(array $params)
    {
        $users = new UserModel();

        // Debug: check findByCredentials behavior
        $test = $users->findByCredentials(['email' => 'donor_e2e@dugo.local']);
        CLI::write("findByCredentials result type: " . gettype($test), 'cyan');
        CLI::write("findByCredentials result: " . var_export($test, true), 'cyan');

        // Force create if not found
        if ($test === null) {
            $user = $users->createNewUser([
                'username' => null,
                'email' => 'donor_e2e@dugo.local',
                'password' => 'TestPass123!',
            ]);

            if ($user !== null) {
                $users->save($user);
                $userId = $users->getInsertID();
                $user = $users->findById($userId);
                $user->addGroup('donor');
                $user->activate();
                CLI::write("Created donor (id: {$userId})", 'green');
            } else {
                CLI::write("Failed to create donor", 'red');
            }
        } else {
            CLI::write("Donor already exists (id: " . ($test->id ?? 'unknown') . ")", 'yellow');
        }

        // Create org
        $test2 = $users->findByCredentials(['email' => 'org_e2e@dugo.local']);
        if ($test2 === null) {
            $user = $users->createNewUser([
                'username' => null,
                'email' => 'org_e2e@dugo.local',
                'password' => 'TestPass123!',
            ]);

            if ($user !== null) {
                $users->save($user);
                $userId = $users->getInsertID();
                $user = $users->findById($userId);
                $user->addGroup('organization');
                $user->activate();
                CLI::write("Created org (id: {$userId})", 'green');
            } else {
                CLI::write("Failed to create org", 'red');
            }
        } else {
            CLI::write("Org already exists (id: " . ($test2->id ?? 'unknown') . ")", 'yellow');
        }
    }
}
