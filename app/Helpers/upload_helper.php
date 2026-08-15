<?php

declare(strict_types=1);

use CodeIgniter\HTTP\Files\UploadedFile;

if (! function_exists('safe_upload_name')) {
    function safe_upload_name(UploadedFile $file, string $prefix = 'upload'): string
    {
        $extension = $file->getClientExtension();
        $safePrefix = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $prefix) ?? 'upload');
        $safePrefix = trim($safePrefix, '-') ?: 'upload';
        $suffix = bin2hex(random_bytes(8));

        return $safePrefix . '-' . date('YmdHis') . '-' . $suffix . ($extension !== '' ? '.' . strtolower($extension) : '');
    }
}
