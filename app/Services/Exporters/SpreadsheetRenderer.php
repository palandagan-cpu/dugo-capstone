<?php

declare(strict_types=1);

namespace App\Services\Exporters;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SpreadsheetRenderer
{
    /**
     * @param array<string, mixed> $payload
     */
    public function render(array $payload): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr((string) $payload['title'], 0, 31));
        $sheet->setCellValue('A1', 'DUGO ' . (string) $payload['title']);

        $summaryRow = 2;
        foreach ($payload['summary'] as $label => $value) {
            $sheet->setCellValue([1, $summaryRow], (string) $label);
            $sheet->setCellValue([2, $summaryRow], (string) $value);
            $summaryRow++;
        }

        $headerRow = $summaryRow + 1;
        $columnIndex = 1;
        foreach ($payload['columns'] as $label) {
            $sheet->setCellValue([$columnIndex, $headerRow], (string) $label);
            $columnIndex++;
        }

        $rowIndex = $headerRow + 1;
        foreach ($payload['rows'] as $row) {
            $columnIndex = 1;
            foreach (array_keys($payload['columns']) as $key) {
                $sheet->setCellValue([$columnIndex, $rowIndex], (string) ($row[$key] ?? ''));
                $columnIndex++;
            }
            $rowIndex++;
        }

        foreach (range(1, max(1, count($payload['columns']))) as $column) {
            $sheet->getColumnDimensionByColumn($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = (string) ob_get_clean();

        $spreadsheet->disconnectWorksheets();

        return $content;
    }
}
