<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Models\UserIdentityModel;
use CodeIgniter\Shield\Models\UserModel;

class AccountCredentialService
{
    private UserIdentityModel $identities;
    private UserModel $users;

    public function __construct(
        ?UserIdentityModel $identities = null,
        ?UserModel $users = null,
    ) {
        $this->identities = $identities ?? new UserIdentityModel();
        $this->users = $users ?? new UserModel();
    }

    public function updatePassword(int $userId, string $currentPassword, string $newPassword): bool
    {
        $identity = $this->identities
            ->where('user_id', $userId)
            ->where('type', Session::ID_TYPE_EMAIL_PASSWORD)
            ->first();

        $hash = $identity?->secret2;

        if (! is_string($hash) || $hash === '' || ! service('passwords')->verify($currentPassword, $hash)) {
            return false;
        }

        $identity->secret2 = service('passwords')->hash($newPassword);
        $this->identities->save($identity);

        return true;
    }

    public function updateEmail(int $userId, string $email): bool
    {
        $user = $this->users->findById($userId);

        if ($user === null) {
            return false;
        }

        $user->email = strtolower(trim($email));
        $user->saveEmailIdentity();

        return true;
    }

    public function emailExists(string $email, ?int $exceptUserId = null): bool
    {
        $identity = $this->identities
            ->where('type', Session::ID_TYPE_EMAIL_PASSWORD)
            ->where('secret', strtolower(trim($email)))
            ->first();

        if ($identity === null) {
            return false;
        }

        return $exceptUserId === null || (int) $identity->user_id !== $exceptUserId;
    }
}
