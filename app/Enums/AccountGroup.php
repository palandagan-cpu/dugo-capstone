<?php

declare(strict_types=1);

namespace App\Enums;

enum AccountGroup: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Donor = 'donor';
    case Organization = 'organization';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function dashboardPath(): string
    {
        return match ($this) {
            self::Admin => '/admin/dashboard',
            self::Staff => '/staff/dashboard',
            self::Donor => '/dashboard',
            self::Organization => '/organization/dashboard',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Staff => 'Staff',
            self::Donor => 'Donor',
            self::Organization => 'Organization',
        };
    }
}
