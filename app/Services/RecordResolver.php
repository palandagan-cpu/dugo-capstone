<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorProfileModel;
use App\Models\StaffProfileModel;
use CodeIgniter\Shield\Models\UserModel;

class RecordResolver
{
    /** @var array<int, string> */
    private array $userCache = [];

    /** @var array<int, string> */
    private array $donorCache = [];

    /** @var array<int, string> */
    private array $staffCache = [];

    private UserModel $users;
    private DonorProfileModel $donorProfiles;
    private StaffProfileModel $staffProfiles;

    public function __construct(
        ?UserModel $users = null,
        ?DonorProfileModel $donorProfiles = null,
        ?StaffProfileModel $staffProfiles = null,
    ) {
        $this->users = $users ?? new UserModel();
        $this->donorProfiles = $donorProfiles ?? new DonorProfileModel();
        $this->staffProfiles = $staffProfiles ?? new StaffProfileModel();
    }

    public function resolveUser(?int $userId, string $fallback = ''): string
    {
        if ($userId === null) {
            return 'Unassigned';
        }

        if (array_key_exists($userId, $this->userCache)) {
            return $this->userCache[$userId];
        }

        $user = $this->users->findById($userId);

        if ($user === null) {
            $label = $fallback !== '' ? $fallback : 'Operator #' . $userId;
            $this->userCache[$userId] = $label;

            return $label;
        }

        $identity = $user->getIdentity('email_password');
        $label = $identity?->secret ?? $user->username ?? ($fallback !== '' ? $fallback : 'Operator #' . $userId);
        $this->userCache[$userId] = $label;

        return $label;
    }

    public function resolveUserFallback(?int $userId, string $fallback = 'Unknown'): string
    {
        return $this->resolveUser($userId, $fallback);
    }

    public function resolveDonorProfile(?int $profileId): string
    {
        if ($profileId === null) {
            return 'Unknown';
        }

        if (array_key_exists($profileId, $this->donorCache)) {
            return $this->donorCache[$profileId];
        }

        $profile = $this->donorProfiles->find($profileId);

        if ($profile === null) {
            $this->donorCache[$profileId] = 'Unknown';

            return 'Unknown';
        }

        $label = trim((string) ($profile['first_name'] ?? '') . ' ' . (string) ($profile['last_name'] ?? ''));
        $label = $label !== '' ? $label : 'Unknown';
        $this->donorCache[$profileId] = $label;

        return $label;
    }

    public function resolveStaff(?int $userId): string
    {
        if ($userId === null) {
            return 'Unassigned';
        }

        if (array_key_exists($userId, $this->staffCache)) {
            return $this->staffCache[$userId];
        }

        $profile = $this->staffProfiles->where('user_id', $userId)->first();

        if ($profile === null) {
            $this->staffCache[$userId] = 'Unknown';

            return 'Unknown';
        }

        $label = trim((string) ($profile['first_name'] ?? '') . ' ' . (string) ($profile['last_name'] ?? ''));
        $label = $label !== '' ? $label : 'Unknown';
        $this->staffCache[$userId] = $label;

        return $label;
    }

    /**
     * Batch-resolve user IDs to display names.
     *
     * @param list<int|null> $ids
     * @return array<int, string>
     */
    public function resolveUsers(array $ids): array
    {
        $unique = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $missing = array_diff($unique, array_keys($this->userCache));

        if ($missing !== []) {
            $users = $this->users->whereIn('id', $missing)->findAll();

            foreach ($users as $user) {
                $identity = $user->getIdentity('email_password');
                $this->userCache[(int) $user->id] = $identity?->secret ?? $user->username ?? 'Operator #' . $user->id;
            }

            foreach ($missing as $id) {
                if (! array_key_exists($id, $this->userCache)) {
                    $this->userCache[$id] = 'Operator #' . $id;
                }
            }
        }

        $result = [];

        foreach ($ids as $original) {
            $key = $original !== null ? (int) $original : null;
            $result[$original] = $key !== null ? ($this->userCache[$key] ?? 'Operator #' . $key) : 'Unassigned';
        }

        return $result;
    }
}
