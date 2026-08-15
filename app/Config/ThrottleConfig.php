<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class ThrottleConfig extends BaseConfig
{
    /**
     * Per-endpoint rate limits: [group => [rate, window]]
     *
     * @var array<string, array{rate: int, window: string}>
     */
    public array $limits = [
        'publicpost' => ['rate' => 5, 'window' => 'minute'],
        'auth'       => ['rate' => 5, 'window' => 'minute'],
        'scanner'    => ['rate' => 30, 'window' => 'minute'],
        'publicget'  => ['rate' => 60, 'window' => 'minute'],
        'adminwrite' => ['rate' => 20, 'window' => 'minute'],
        'adminread'  => ['rate' => 30, 'window' => 'minute'],
    ];

    public int $dailyCap = 3000;

    public int $verificationSendLimit = 1;

    public int $verificationSendWindow = MINUTE;

    public int $verificationAttemptLimit = 5;

    public int $verificationAttemptWindow = 10 * MINUTE;
}
