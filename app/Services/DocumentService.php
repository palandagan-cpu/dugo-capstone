<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DonorDocumentModel;

class DocumentService
{
    private DonorDocumentModel $documents;

    public function __construct(?DonorDocumentModel $documents = null)
    {
        $this->documents = $documents ?? new DonorDocumentModel();
    }

    /**
     * Resolves a relative upload path to a safe absolute path, preventing path traversal.
     *
     * @return array{absolute_path: string, filename: string}|null
     */
    public function resolveSafePath(string $relativePath): ?array
    {
        $relativePath = trim($relativePath);

        if ($relativePath === '') {
            return null;
        }

        $absolutePath = realpath(WRITEPATH . 'uploads/' . $relativePath);
        $baseDir = realpath(WRITEPATH . 'uploads');

        if ($absolutePath === false
            || $baseDir === false
            || ! str_starts_with($absolutePath, $baseDir . DIRECTORY_SEPARATOR)
            || ! is_file($absolutePath)
        ) {
            return null;
        }

        return [
            'absolute_path' => $absolutePath,
            'filename' => basename($absolutePath),
        ];
    }

    /**
     * @return array{file_path: string, absolute_path: string, original_filename: string, mime_type: string}|null
     */
    public function findForDownload(int $documentId, ?array $conditions = null): ?array
    {
        $builder = $this->documents->where('id', $documentId);

        if ($conditions !== null) {
            foreach ($conditions as $column => $value) {
                if ($value === null) {
                    $builder->where($column, null);
                } else {
                    $builder->where($column, $value);
                }
            }
        }

        $document = $builder->first();

        if ($document === null) {
            return null;
        }

        $filePath = (string) ($document['file_path'] ?? '');
        $file = $this->resolveSafePath($filePath);

        if ($file === null) {
            return null;
        }

        return [
            'file_path' => $filePath,
            'absolute_path' => $file['absolute_path'],
            'original_filename' => (string) ($document['original_filename'] ?? $file['filename']),
            'mime_type' => (string) ($document['mime_type'] ?? 'application/octet-stream'),
        ];
    }
}
