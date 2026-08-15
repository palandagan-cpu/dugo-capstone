<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use CodeIgniter\Shield\Models\UserModel;

class DefaultAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('seed.admin.email', 'admin@dugo.local');
        $password = (string) env('seed.admin.password', 'ChangeMe123!');

        $users = new UserModel();
        $existing = $users->findByCredentials(['email' => $email]);

        if ($existing !== null) {
            $existing->addGroup('admin');
            $existing->activate();

            return;
        }

        $user = $users->createNewUser([
            'username' => null,
            'email' => $email,
            'password' => $password,
        ]);

        $users->save($user);

        $user = $users->findById($users->getInsertID());

        if ($user === null) {
            return;
        }

        $user->addGroup('admin');
        $user->activate();
    }
}
