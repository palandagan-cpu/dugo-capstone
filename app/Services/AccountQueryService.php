<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class AccountQueryService
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function roleAccounts(string $role, array $filters, int $perPage): array
    {
        $builder = $this->db->table('auth_users')
            ->select('auth_users.id, auth_users.active, auth_users.status, auth_users.status_message, auth_users.created_at, auth_identities.secret AS email')
            ->join('auth_groups_users', 'auth_groups_users.user_id = auth_users.id')
            ->join('auth_identities', "auth_identities.user_id = auth_users.id AND auth_identities.type = 'email_password'", 'left')
            ->where('auth_groups_users.group', $role)
            ->where('auth_users.deleted_at', null);

        if ($role === 'staff') {
            $builder
                ->select('staff_profiles.staff_code, staff_profiles.position, staff_profiles.contact_number')
                ->join('staff_profiles', 'staff_profiles.user_id = auth_users.id', 'left');
        }

        $this->applyFilters($builder, $filters, $role);
        $this->applySort($builder, (string) $filters['sort'], $role);

        $offset = ((int) $filters['page'] - 1) * $perPage;
        $builder->limit($perPage, $offset);

        $total = (clone $builder)->countAllResults(false);
        $items = $builder->get()->getResultArray();

        return [
            'items' => $items,
            'total' => $total,
            'showing' => count($items),
            'page' => (int) $filters['page'],
            'perPage' => $perPage,
            'totalPages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters(BaseBuilder $builder, array $filters, string $role): void
    {
        $search = (string) $filters['search'];

        if ($search !== '') {
            $builder
                ->groupStart()
                ->like('auth_identities.secret', $search);

            if ($role === 'staff') {
                $builder
                    ->orLike('staff_profiles.staff_code', $search)
                    ->orLike('staff_profiles.position', $search)
                    ->orLike('staff_profiles.contact_number', $search);
            }

            $builder->groupEnd();
        }

        $access = (string) $filters['access'];
        if ($access !== '') {
            $active = $access === 'active';
            $builder->where('auth_users.active', $active);
        }
    }

    private function applySort(BaseBuilder $builder, string $sort, string $role): void
    {
        match ($sort) {
            'created_asc' => $builder->orderBy('auth_users.created_at', 'ASC'),
            'email_asc' => $builder->orderBy('auth_identities.secret', 'ASC'),
            'email_desc' => $builder->orderBy('auth_identities.secret', 'DESC'),
            'status_asc' => $builder->orderBy('auth_users.status', 'ASC')->orderBy('auth_users.created_at', 'DESC'),
            default => $builder->orderBy('auth_users.created_at', 'DESC'),
        };
    }
}