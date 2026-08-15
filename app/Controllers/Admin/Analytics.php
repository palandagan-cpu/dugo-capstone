<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AnalyticsReportService;
use App\Services\ExportService;
use CodeIgniter\HTTP\ResponseInterface;

class Analytics extends BaseController
{
    private AnalyticsReportService $reports;
    private ExportService $exportService;

    public function __construct()
    {
        $this->reports = new AnalyticsReportService();
        $this->exportService = new ExportService();
    }

    public function index(): string
    {
        $input = $this->request->getGet();
        $dateFilters = $this->reports->dateFilters($input);
        $filtersByReport = $this->reports->filtersByReport($input);
        $calendarFilters = $this->reports->calendarFilters($input);
        $dateQuery = array_filter($dateFilters, static fn (mixed $value): bool => $value !== '' && $value !== 0);

        return view('admin/analytics', [
            'dateFilters' => $dateFilters,
            'filtersByReport' => $filtersByReport,
            'calendarFilters' => $calendarFilters,
            'dateQuery' => $dateQuery,
            'calendarQuery' => $this->calendarQuery($calendarFilters),
            'reportQueries' => $this->reports->reportQueries($filtersByReport),
            'data' => $this->reports->workspace($filtersByReport, $calendarFilters, [
                'appointments' => (int) ($this->request->getGet('appointments_page') ?? 1),
                'donations' => (int) ($this->request->getGet('donations_page') ?? 1),
                'inventory' => (int) ($this->request->getGet('inventory_page') ?? 1),
                'requests' => (int) ($this->request->getGet('requests_page') ?? 1),
                'organizations' => (int) ($this->request->getGet('organizations_page') ?? 1),
            ]),
            'payloads' => $this->reportPayloads($filtersByReport),
            'bloodTypes' => blood_types(),
            'reports' => AnalyticsReportService::REPORTS,
            'eventOptions' => $this->reports->eventOptions($filtersByReport['overview']),
            'organizationOptions' => $this->reports->organizationOptions(),
            'generatedAt' => date('Y-m-d H:i:s'),
            'generatedBy' => current_user_name() ?? 'Admin Operator',
        ]);
    }

    /**
     * @param array<string, array<string, mixed>> $filtersByReport
     * @return array<string, array<string, mixed>>
     */
    private function reportPayloads(array $filtersByReport): array
    {
        $payloads = [];

        foreach (AnalyticsReportService::REPORTS as $report) {
            $payloads[$report] = $this->reports->reportPayload($report, $filtersByReport[$report], false);
        }

        return $payloads;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    private function calendarQuery(array $filters): array
    {
        return array_filter([
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'calendar_record_type' => $filters['record_type'],
            'calendar_status' => $filters['status'],
            'calendar_event_id' => $filters['event_id'],
            'calendar_organization_id' => $filters['organization_id'],
            'calendar_blood_type' => $filters['blood_type'],
            'calendar_donation_type' => $filters['screening_type'],
        ], static fn (mixed $value): bool => $value !== '' && $value !== 0 && $value !== 'all');
    }

    public function calendarJson(): ResponseInterface
    {
        $filters = $this->reports->calendarFilters($this->request->getGet());
        $events = $this->reports->calendarEvents(
            $filters,
            (string) ($this->request->getGet('start') ?? ''),
            (string) ($this->request->getGet('end') ?? ''),
            (string) ($this->request->getGet('view') ?? 'dayGridMonth'),
        );

        return $this->response->setJSON($events);
    }

    public function export(string $report, string $format): ResponseInterface
    {
        if (! in_array($report, AnalyticsReportService::REPORTS, true) || ! in_array($format, AnalyticsReportService::FORMATS, true)) {
            return $this->response->setStatusCode(404, 'Report export not found.');
        }

        $filters = $this->reports->filtersForReport($report, $this->request->getGet());
        $payload = $this->reports->reportPayload($report, $filters);
        $result = $this->exportService->exportReport($report, $format, $payload, $filters, current_user_name() ?? 'Admin Operator');

        return $this->response
            ->setHeader('Content-Type', $result['contentType'])
            ->setHeader('Content-Disposition', 'attachment; filename="' . $result['filename'] . '"')
            ->setBody($result['content']);
    }
}
