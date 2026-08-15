<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SecurityLogModel;
use CodeIgniter\I18n\Time;

class SecurityAuditService
{
    public static function log(string $eventType, ?int $userId, string $ip, string $userAgent, ?string $details = null): void
    {
        $model = new SecurityLogModel();

        $model->insert([
            'event_type' => $eventType,
            'user_id' => $userId,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'details' => $details,
            'created_at' => Time::now()->toDateTimeString(),
        ]);
    }
}
