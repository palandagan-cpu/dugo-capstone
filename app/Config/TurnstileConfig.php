<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class TurnstileConfig extends BaseConfig
{
    public string $siteKey = '';

    public string $secretKey = '';

    public string $verifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public string $theme = 'auto';

    public string $size = 'normal';

    public function __construct()
    {
        parent::__construct();

        $this->siteKey  = env('turnstile.siteKey', $this->siteKey);
        $this->secretKey = env('turnstile.secretKey', $this->secretKey);
    }
}
