<?php

declare(strict_types=1);

namespace App\Support;

use CodeIgniter\Database\BaseBuilder;

class QueryHelper
{
    public static function paginateBuilder(BaseBuilder $builder, int $page, int $perPage): array
    {
        $countBuilder = clone $builder;
        $total = $countBuilder->countAllResults();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $totalPages);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => $builder
                ->limit($perPage, $offset)
                ->get()
                ->getResultArray(),
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'showing' => min($perPage, max(0, $total - $offset)),
        ];
    }

    public static function applyAccessFilter(BaseBuilder $builder, string $access): void
    {
        if ($access === 'active') {
            $builder->where('auth_users.active', 1)->where('auth_users.status', null);
        } elseif ($access === 'inactive') {
            $builder
                ->groupStart()
                ->where('auth_users.active', 0)
                ->orWhere('auth_users.status', 'banned')
                ->groupEnd();
        }
    }

    public static function validDate(string $value): string
    {
        $date = date_create_from_format('Y-m-d', $value);

        return $date === false ? '' : $date->format('Y-m-d');
    }
}
