<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Exporters\DompdfRenderer;
use App\Services\Exporters\SpreadsheetRenderer;

class ExportService
{
    private DompdfRenderer $pdfRenderer;
    private SpreadsheetRenderer $spreadsheetRenderer;

    public function __construct(
        ?DompdfRenderer $pdfRenderer = null,
        ?SpreadsheetRenderer $spreadsheetRenderer = null,
    ) {
        $this->pdfRenderer = $pdfRenderer ?? new DompdfRenderer();
        $this->spreadsheetRenderer = $spreadsheetRenderer ?? new SpreadsheetRenderer();
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $filters
     */
    private function generatePdf(array $payload, array $filters, string $generatedBy = 'Admin Operator'): string
    {
        return $this->pdfRenderer->render($payload, $filters, $generatedBy);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function generateXlsx(array $payload): string
    {
        return $this->spreadsheetRenderer->render($payload);
    }

    /**
     * Generate report export content and metadata.
     *
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $filters
     * @return array{content: string, contentType: string, filename: string}
     */
    public function exportReport(string $report, string $format, array $payload, array $filters, string $generatedBy): array
    {
        $filename = 'dugo-' . $report . '-report-' . date('Ymd-His') . '.' . $format;

        if ($format === 'pdf') {
            return [
                'content' => $this->generatePdf($payload, $filters, $generatedBy),
                'contentType' => 'application/pdf',
                'filename' => $filename,
            ];
        }

        return [
            'content' => $this->generateXlsx($payload),
            'contentType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'filename' => $filename,
        ];
    }
}
