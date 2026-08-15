<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\HTTP\Files\UploadedFile;

class UploadService
{
    private const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    private const ALLOWED_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
    ];

    /**
     * Store an uploaded file in the given directory.
     *
     * @return array{success: bool, relative_path?: string, error?: string}
     */
    public function storeFile(UploadedFile $file, string $subdirectory, string $prefix, array $allowedMimes = []): array
    {
        if (! $file->isValid()) {
            return [
                'success' => false,
                'error' => 'Please upload a valid file.',
            ];
        }

        if ($file->hasMoved()) {
            return [
                'success' => false,
                'error' => 'This file has already been uploaded.',
            ];
        }

        $allowedMimes = $allowedMimes !== [] ? $allowedMimes : self::ALLOWED_MIME_TYPES;

        $realMime = $file->getRealMimeType();

        if (! in_array($realMime, $allowedMimes, true)) {
            return [
                'success' => false,
                'error' => 'Only PDF and image files (JPG, PNG) are allowed.',
            ];
        }

        $clientMimeType = $file->getClientMimeType();

        if (! in_array($clientMimeType, $allowedMimes, true)) {
            return [
                'success' => false,
                'error' => 'Only PDF and image files (JPG, PNG) are allowed.',
            ];
        }

        $clientExtension = strtolower($file->getClientExtension());

        if ($clientExtension !== '' && ! in_array($clientExtension, self::ALLOWED_EXTENSIONS, true)) {
            return [
                'success' => false,
                'error' => 'Invalid file type. Only PDF, JPG, and PNG files are accepted.',
            ];
        }

        $uploadDir = WRITEPATH . 'uploads/' . $subdirectory;
        $fileName = safe_upload_name($file, $prefix);
        $relativePath = $subdirectory . '/' . $fileName;

        if (! is_dir($uploadDir) && ! mkdir($uploadDir, 0775, true) && ! is_dir($uploadDir)) {
            return [
                'success' => false,
                'error' => 'We could not prepare the upload folder. Please try again.',
            ];
        }

        $file->move($uploadDir, $fileName);

        return [
            'success' => true,
            'relative_path' => $relativePath,
        ];
    }

    /**
     * Delete a file by its relative path under WRITEPATH/uploads.
     * Validates that the resolved path stays within the uploads directory.
     */
    public function deleteFile(string $relativePath): bool
    {
        $baseDir = WRITEPATH . 'uploads';
        $filePath = $baseDir . '/' . $relativePath;
        $realBase = realpath($baseDir);

        if ($realBase === false) {
            return false;
        }

        $realPath = realpath($filePath);

        if ($realPath === false || ! str_starts_with($realPath, $realBase . DIRECTORY_SEPARATOR)) {
            return false;
        }

        if (is_file($realPath)) {
            return @unlink($realPath);
        }

        return false;
    }
}