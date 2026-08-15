<?php

declare(strict_types=1);

if (! function_exists('generate_qr_token')) {
    function generate_qr_token(): string
    {
        return bin2hex(random_bytes(32));
    }
}

if (! function_exists('generate_reference_code')) {
    function generate_reference_code(string $prefix): string
    {
        $normalizedPrefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $prefix) ?? 'REF');

        return $normalizedPrefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
