<?php

declare(strict_types=1);

use App\Services\SecurityAuditService;
use Config\TurnstileConfig;

if (! function_exists('turnstile_render')) {
    /**
     * Render the Cloudflare Turnstile widget markup.
     */
    function turnstile_render(): string
    {
        $config = config(TurnstileConfig::class);

        if ($config->siteKey === '') {
            return '<!-- Turnstile disabled (no site key) -->';
        }

        return '<div class="cf-turnstile mb-3" data-sitekey="' . esc($config->siteKey, 'attr')
            . '" data-theme="' . esc($config->theme, 'attr')
            . '" data-size="' . esc($config->size, 'attr') . '"></div>';
    }
}

if (! function_exists('turnstile_verify')) {
    /**
     * Verify the Turnstile token server-side. Returns true if valid.
     */
    function turnstile_verify(): bool
    {
        $config = config(TurnstileConfig::class);

        if (ENVIRONMENT === 'testing' || env('E2E_TEST_MODE', false)) {
            return true;
        }

        if ($config->secretKey === '') {
            log_message('error', '[Turnstile] Secret key is empty. Verification blocked.');
            SecurityAuditService::log('captcha_error', null, (string) service('request')->getIPAddress(), (string) service('request')->getUserAgent()->getAgentString(), 'Turnstile secret key empty');

            return false;
        }

        $token = (string) (service('request')->getPost('cf-turnstile-response') ?? '');

        if ($token === '') {
            SecurityAuditService::log('captcha_failed', null, (string) service('request')->getIPAddress(), (string) service('request')->getUserAgent()->getAgentString(), 'Empty turnstile token');

            return false;
        }

        try {
            $client = service('curlrequest', [
                'baseURI' => '',
            ]);

            $response = $client->post($config->verifyUrl, [
                'connect_timeout' => 5,
                'timeout'         => 10,
                'form_params'     => [
                    'secret'   => $config->secretKey,
                    'response' => $token,
                    'remoteip' => service('request')->getIPAddress(),
                ],
            ]);

            $body = json_decode((string) $response->getBody(), true);

            $success = (bool) ($body['success'] ?? false);

            if (! $success) {
                $errorCodes = $body['error-codes'] ?? [];
                log_message('warning', '[Turnstile] Verification failed: ' . implode(', ', (array) $errorCodes));
                SecurityAuditService::log('captcha_failed', null, (string) service('request')->getIPAddress(), (string) service('request')->getUserAgent()->getAgentString(), 'Turnstile rejected: ' . implode(', ', (array) $errorCodes));
            }

            return $success;
        } catch (\Throwable $e) {
            log_message('error', '[Turnstile] Verification request failed: ' . $e->getMessage());
            SecurityAuditService::log('captcha_error', null, (string) service('request')->getIPAddress(), (string) service('request')->getUserAgent()->getAgentString(), 'Turnstile exception: ' . $e->getMessage());

            return false;
        }
    }
}
