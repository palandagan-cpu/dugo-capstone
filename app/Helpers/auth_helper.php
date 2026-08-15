<?php

declare(strict_types=1);

use App\Enums\AccountGroup;
use CodeIgniter\Shield\Auth;

if (! function_exists('auth')) {
    function auth(?string $alias = null): Auth
    {
        /** @var Auth $auth */
        $auth = service('auth');

        return $auth->setAuthenticator($alias);
    }
}

if (! function_exists('current_user_id')) {
    function current_user_id(): ?int
    {
        $userId = auth()->id();

        return is_numeric($userId) ? (int) $userId : null;
    }
}

if (! function_exists('current_account_type')) {
    function current_account_type(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        foreach (AccountGroup::values() as $group) {
            if ($user->inGroup($group)) {
                return $group;
            }
        }

        return null;
    }
}

if (! function_exists('current_user_name')) {
    function current_user_name(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return null;
        }

        return $user->username ?: $user->email;
    }
}

if (! function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return auth()->loggedIn();
    }
}

if (! function_exists('dashboard_path_for')) {
    function dashboard_path_for(?string $accountType): string
    {
        if ($accountType === null) {
            return '/';
        }

        $group = AccountGroup::tryFrom($accountType);

        return $group !== null ? $group->dashboardPath() : '/';
    }
}
