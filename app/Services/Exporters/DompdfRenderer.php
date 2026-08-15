<?php

declare(strict_types=1);

namespace App\Services\Exporters;

use Dompdf\Dompdf;

class DompdfRenderer
{
    /**
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $filters
     */
    public function render(array $payload, array $filters, string $generatedBy = 'Admin Operator'): string
    {
        $dompdf = new Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml(view('admin/partials/reports/print_report', [
            'payload' => $payload,
            'filters' => $filters,
            'generatedAt' => date('Y-m-d H:i:s'),
            'generatedBy' => $generatedBy,
        ]));
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $dompdf->output();
    }
}
