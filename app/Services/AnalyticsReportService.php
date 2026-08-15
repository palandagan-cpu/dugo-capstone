<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodDriveEventModel;
use App\Models\OrganizationModel;
use App\Support\ChartConfig;
use App\Support\QueryHelper;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;

class AnalyticsReportService
{
    public const REPORTS = AnalyticsFilterBuilder::REPORTS;
    public const FORMATS = ['pdf', 'xlsx'];

    public const DONOR_COLUMNS = [
        'donor_code' => 'Donor code',
        'donor_name' => 'Donor',
        'blood_type' => 'Blood type',
        'profile_status' => 'Profile status',
        'active' => 'Access status',
        'created_at' => 'Registered',
    ];

    public const APPOINTMENT_COLUMNS = [
        'appointment_code' => 'Appointment',
        'donor_code' => 'Donor code',
        'donor_name' => 'Donor',
        'blood_type' => 'Blood type',
        'donation_type' => 'Donation type',
        'status' => 'Status',
        'event_title' => 'Event',
    ];

    public const DONATION_COLUMNS = [
        'donation_code' => 'Donation',
        'donor_code' => 'Donor code',
        'donor_name' => 'Donor',
        'blood_type' => 'Blood type',
        'units' => 'Units collected',
        'source_type' => 'Source',
        'event_title' => 'Event',
        'appointment_code' => 'Appointment',
        'status' => 'Status',
        'recorded_by' => 'Recorded by',
        'recorded_at' => 'Recorded date',
        'status_updated_at' => 'Status updated',
    ];

    public const INVENTORY_COLUMNS = [
        'created_at' => 'Date',
        'blood_type' => 'Blood type',
        'movement_type' => 'Movement',
        'units' => 'Units',
        'balance_after' => 'Balance after',
        'donation_code' => 'Donation',
        'donation_source_type' => 'Donation source',
        'request_code' => 'Request',
        'destination' => 'Destination',
        'reason' => 'Reason',
        'processed_by' => 'Processed by',
        'note' => 'Remarks',
    ];

    public const REQUEST_COLUMNS = [
        'request_code' => 'Request',
        'created_at' => 'Created',
        'patient_name' => 'Patient',
        'patient_status' => 'Priority',
        'blood_type' => 'Blood type',
        'units_needed' => 'Units',
        'status' => 'Status',
    ];

    public const ORGANIZATION_COLUMNS = [
        'organization_code' => 'Code',
        'name' => 'Organization',
        'organization_type' => 'Type',
        'contact_person' => 'Contact',
        'event_count' => 'Events',
        'appointment_count' => 'Appointments',
        'checked_in_count' => 'Checked in',
        'appointment_donation_count' => 'Appointment donations',
        'walk_in_donation_count' => 'Walk-in donations',
        'manual_donation_count' => 'Manual donations',
        'event_linked_donation_count' => 'Event-linked donations',
        'pending_testing_count' => 'Pending testing',
        'available_count' => 'Available',
        'rejected_count' => 'Rejected',
        'discarded_count' => 'Discarded',
    ];

    private const PER_PAGE = 10;

    private BaseConnection $db;
    private AnalyticsQueryBuilder $queryBuilder;
    private AnalyticsCalendarService $calendarService;
    private AnalyticsFilterBuilder $filterBuilder;
    private BloodDriveEventModel $events;
    private OrganizationModel $organizations;
    private RecordResolver $recordResolver;

    public function __construct(
        ?BaseConnection $db = null,
        ?BloodDriveEventModel $events = null,
        ?OrganizationModel $organizations = null,
        ?RecordResolver $recordResolver = null,
        ?AnalyticsFilterBuilder $filterBuilder = null,
    ) {
        $this->db = $db ?? db_connect();
        $this->events = $events ?? new BloodDriveEventModel();
        $this->organizations = $organizations ?? new OrganizationModel();
        $this->recordResolver = $recordResolver ?? new RecordResolver();
        $this->queryBuilder = new AnalyticsQueryBuilder($this->db);
        $this->calendarService = new AnalyticsCalendarService($this->queryBuilder, $this->db);
        $this->filterBuilder = $filterBuilder ?? new AnalyticsFilterBuilder();
    }

    public function queryBuilder(): AnalyticsQueryBuilder
    {
        return $this->queryBuilder;
    }

    public function calendarService(): AnalyticsCalendarService
    {
        return $this->calendarService;
    }

    public function filterBuilder(): AnalyticsFilterBuilder
    {
        return $this->filterBuilder;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function dateFilters(array $input): array
    {
        return $this->filterBuilder->dateFilters($input);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function filtersForReport(string $report, array $input): array
    {
        return $this->filterBuilder->filtersForReport($report, $input);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, array<string, mixed>>
     */
    public function filtersByReport(array $input): array
    {
        return $this->filterBuilder->filtersByReport($input);
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function calendarFilters(array $input): array
    {
        return $this->filterBuilder->calendarFilters($input);
    }

    /**
     * @param array<string, array<string, mixed>> $filtersByReport
     * @return array<string, array<string, mixed>>
     */
    public function reportQueries(array $filtersByReport): array
    {
        return $this->filterBuilder->reportQueries($filtersByReport);
    }

    /**
     * @param array<string, mixed> $filtersByReport
     * @param array<string, mixed> $calendarFilters
     * @param array<string, mixed> $pages
     * @return array<string, mixed>
     */
    public function workspace(array $filtersByReport, array $calendarFilters, array $pages): array
    {
        $qb = $this->queryBuilder;
        $overviewFilters = $filtersByReport['overview'];
        $donorFilters = $filtersByReport['donors'];
        $appointmentFilters = $filtersByReport['appointments'];
        $donationFilters = $filtersByReport['donations'];
        $inventoryFilters = $filtersByReport['inventory'];
        $requestFilters = $filtersByReport['requests'];
        $organizationFilters = $filtersByReport['organizations'];

        $appointmentCounts = $this->groupCounts($qb->appointmentBuilder($appointmentFilters), 'status');
        $donationBloodType = $this->sumBy($qb->donationBuilder($donationFilters), 'blood_type', 'donations.units');

        return $this->workspaceOverviewPayload($overviewFilters)
            + $this->workspaceReportPayload($donorFilters, $appointmentFilters, $donationFilters, $inventoryFilters, $requestFilters, $organizationFilters, $appointmentCounts, $donationBloodType)
            + $this->workspacePagerPayload($filtersByReport, $pages);
    }

    /**
     * @param array<string, mixed> $overviewFilters
     * @return array<string, mixed>
     */
    private function workspaceOverviewPayload(array $overviewFilters): array
    {
        $qb = $this->queryBuilder;
        $appointmentStatuses = $this->groupCounts($qb->appointmentBuilder($overviewFilters), 'status');
        $donationBloodType = $this->sumBy($qb->donationBuilder($overviewFilters), 'blood_type', 'donations.units');

        return [
            'overview' => $this->overview($overviewFilters),
            'inventoryChartJson' => (new ChartConfig())->inventoryDoughnut($qb->inventoryRows($overviewFilters)),
            'appointmentChartJson' => (new ChartConfig())->barChart('Appointment status', array_keys($appointmentStatuses), array_values($appointmentStatuses)),
            'donationChartJson' => (new ChartConfig())->barChart('Donation units', array_keys($donationBloodType), array_values($donationBloodType)),
        ];
    }

    /**
     * @param array<string, mixed> $donorFilters
     * @param array<string, mixed> $appointmentFilters
     * @param array<string, mixed> $donationFilters
     * @param array<string, mixed> $inventoryFilters
     * @param array<string, mixed> $requestFilters
     * @param array<string, mixed> $organizationFilters
     * @param array<string, int> $appointmentCounts
     * @param array<string, int> $donationBloodType
     * @return array<string, mixed>
     */
    private function workspaceReportPayload(
        array $donorFilters,
        array $appointmentFilters,
        array $donationFilters,
        array $inventoryFilters,
        array $requestFilters,
        array $organizationFilters,
        array $appointmentCounts,
        array $donationBloodType,
    ): array {
        $qb = $this->queryBuilder;

        return [
            'donorProfileCounts' => $this->groupCounts($qb->donorBuilder($donorFilters, 'profile_status'), 'profile_status'),
            'donorAccessCounts' => $this->donorAccessCounts($donorFilters),
            'screeningResultCounts' => $this->groupCounts($qb->screeningBuilder($donorFilters), 'result'),
            'screeningTypeCounts' => $this->groupCounts($qb->screeningBuilder($donorFilters), 'donation_type'),
            'appointmentStatusCounts' => $appointmentCounts,
            'donationStatusCounts' => $this->groupCounts($qb->donationBuilder($donationFilters), 'status'),
            'donationSourceCounts' => $this->groupCounts($qb->donationBuilder($donationFilters), 'source_type'),
            'donationBloodTypeCounts' => $donationBloodType,
            'inventoryRows' => $qb->inventoryRows($inventoryFilters),
            'requestStatusCounts' => $this->groupCounts($qb->requestBuilder($requestFilters), 'status'),
            'requestUnitCounts' => $this->requestUnitCounts($requestFilters),
            'organizationPerformance' => $this->organizationPerformance($organizationFilters),
            'eventsList' => $qb->eventRows($organizationFilters),
        ];
    }

    /**
     * @param array<string, mixed> $filtersByReport
     * @param array<string, mixed> $pages
     * @return array<string, mixed>
     */
    private function workspacePagerPayload(array $filtersByReport, array $pages): array
    {
        $qb = $this->queryBuilder;

        return [
            'appointmentsPager' => $this->paginate($qb->appointmentBuilder($filtersByReport['appointments']), (int) ($pages['appointments'] ?? 1), self::PER_PAGE),
            'donationsPager' => $this->paginate($qb->donationBuilder($filtersByReport['donations']), (int) ($pages['donations'] ?? 1), self::PER_PAGE),
            'inventoryPager' => $this->paginate($qb->inventoryMovementBuilder($filtersByReport['inventory']), (int) ($pages['inventory'] ?? 1), self::PER_PAGE),
            'requestsPager' => $this->paginate($qb->requestBuilder($filtersByReport['requests']), (int) ($pages['requests'] ?? 1), self::PER_PAGE),
            'organizationsPager' => $this->paginate($qb->organizationBuilder($filtersByReport['organizations']), (int) ($pages['organizations'] ?? 1), self::PER_PAGE),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function eventOptions(array $filters): array
    {
        $orgId = (int) ($filters['organization_id'] ?? 0);

        return $this->events->filteredEventOptions($orgId > 0 ? $orgId : null);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function organizationOptions(): array
    {
        return $this->organizations->organizationOptions();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function calendarEvents(array $filters, string $start, string $end, string $view = 'dayGridMonth'): array
    {
        return $this->calendarService->calendarEvents($filters, $start, $end, $view);
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function reportPayload(string $report, array $filters, bool $full = true): array
    {
        $report = in_array($report, self::REPORTS, true) ? $report : 'donors';
        $filterSummary = ['Filters' => $this->filterBuilder->filterSummary($filters)];
        $qb = $this->queryBuilder;

        return match ($report) {
            'appointments' => $this->tablePayload('Appointments', self::APPOINTMENT_COLUMNS, $qb->appointmentBuilder($filters), $full, $filterSummary),
            'donations' => $this->tablePayload('Donations', self::DONATION_COLUMNS, $qb->donationBuilder($filters), $full, $filterSummary + $this->donationSummary($filters)),
            'inventory' => $this->tablePayload('Inventory Movements', self::INVENTORY_COLUMNS, $qb->inventoryMovementBuilder($filters), $full, $filterSummary),
            'requests' => $this->tablePayload('Blood Requests', self::REQUEST_COLUMNS, $qb->requestBuilder($filters), $full, $filterSummary),
            'organizations' => $this->tablePayload('Organizations and Events', self::ORGANIZATION_COLUMNS, $qb->organizationBuilder($filters), $full, $filterSummary + $this->organizationSummary($filters)),
            default => $this->tablePayload('Donors', self::DONOR_COLUMNS, $qb->donorBuilder($filters), $full, $filterSummary),
        };
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int>
     */
    private function overview(array $filters): array
    {
        $qb = $this->queryBuilder;

        return [
            'donors' => $this->count($qb->donorBuilder($filters)),
            'appointments' => $this->count($qb->appointmentBuilder($filters)),
            'collected_units' => $this->sum($qb->donationBuilder($filters), 'donations.units'),
            'pending_testing_units' => $this->sum($qb->donationBuilder($filters)->where('donations.status', 'pending_testing'), 'donations.units'),
            'usable_inventory' => array_sum(array_map(static fn (array $row): int => (int) $row['units_available'], $qb->inventoryRows($filters))),
            'requests' => $this->count($qb->requestBuilder($filters)),
            'fulfilled_units' => $this->sum($qb->requestBuilder($filters)->where('recipient_requests.status', 'fulfilled'), 'recipient_requests.units_needed'),
            'events' => count($qb->eventRows($filters, 1000)),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int>
     */
    private function donorAccessCounts(array $filters): array
    {
        $qb = $this->queryBuilder;

        return [
            'active' => $this->count($qb->donorBuilder($filters)->where('auth_users.active', 1)->where('auth_users.status', null)),
            'inactive' => $this->count($qb->donorBuilder($filters)->groupStart()->where('auth_users.active', 0)->orWhere('auth_users.status', 'banned')->groupEnd()),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int>
     */
    private function requestUnitCounts(array $filters): array
    {
        $qb = $this->queryBuilder;

        return [
            'requested' => $this->sum($qb->requestBuilder($filters), 'recipient_requests.units_needed'),
            'fulfilled' => $this->sum($qb->requestBuilder($filters)->where('recipient_requests.status', 'fulfilled'), 'recipient_requests.units_needed'),
            'inventory_deducted' => $this->sum($qb->inventoryMovementBuilder($filters)->where('blood_inventory_movements.movement_type', 'request_fulfilled'), 'blood_inventory_movements.units'),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function organizationPerformance(array $filters): array
    {
        return array_slice($this->queryBuilder->organizationBuilder($filters)->get()->getResultArray(), 0, 8);
    }

    /**
     * @param array<string, string> $columns
     * @return array<string, mixed>
     */
    private function tablePayload(string $title, array $columns, BaseBuilder $builder, bool $full, array $summary = []): array
    {
        $rows = ($full ? $builder->limit(5000) : $builder->limit(self::PER_PAGE))->get()->getResultArray();
        $rows = $this->resolveRecordLabels($rows, $columns);

        return [
            'title' => $title,
            'columns' => $columns,
            'rows' => $rows,
            'summary' => $summary + [
                'Rows' => count($rows),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @param array<string, string> $columns
     * @return list<array<string, mixed>>
     */
    private function resolveRecordLabels(array $rows, array $columns): array
    {
        foreach ($rows as &$row) {
            if (isset($columns['recorded_by']) && array_key_exists('recorded_by', $row)) {
                $row['recorded_by'] = $this->recordResolver->resolveUser($row['recorded_by'] !== null ? (int) $row['recorded_by'] : null);
            }

            if (isset($columns['processed_by']) && array_key_exists('processed_by', $row)) {
                $row['processed_by'] = $this->recordResolver->resolveUser($row['processed_by'] !== null ? (int) $row['processed_by'] : null);
            }

            if (isset($columns['active']) && array_key_exists('active', $row)) {
                $row['active'] = ((int) ($row['active'] ?? 0) === 1) ? 'active' : 'inactive';
            }
        }

        return $rows;
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int>
     */
    private function donationSummary(array $filters): array
    {
        $qb = $this->queryBuilder;

        return [
            'Appointment donations' => $this->count($qb->donationBuilder($filters)->where('donations.source_type', 'appointment')),
            'Walk-in donations' => $this->count($qb->donationBuilder($filters)->where('donations.source_type', 'walk_in')),
            'Manual donations' => $this->count($qb->donationBuilder($filters)->where('donations.source_type', 'manual')),
            'Linked to events' => $this->count($qb->donationBuilder($filters)->where('donations.event_id IS NOT NULL', null, false)),
            'Without events' => $this->count($qb->donationBuilder($filters)->where('donations.event_id IS NULL', null, false)),
        ];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, int>
     */
    private function organizationSummary(array $filters): array
    {
        $rows = $this->queryBuilder->organizationBuilder($filters)->get()->getResultArray();

        return [
            'Events' => array_sum(array_map(static fn (array $row): int => (int) $row['event_count'], $rows)),
            'Appointments' => array_sum(array_map(static fn (array $row): int => (int) $row['appointment_count'], $rows)),
            'Event-linked donations' => array_sum(array_map(static fn (array $row): int => (int) $row['event_linked_donation_count'], $rows)),
            'Available donations' => array_sum(array_map(static fn (array $row): int => (int) $row['available_count'], $rows)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paginate(BaseBuilder $builder, int $page, int $perPage): array
    {
        return QueryHelper::paginateBuilder($builder, $page, $perPage);
    }

    /**
     * @return array<string, int>
     */
    private function groupCounts(BaseBuilder $builder, string $alias): array
    {
        $source = $builder->getCompiledSelect();
        $rows = $this->db->table('(' . $source . ') report_source')
            ->select($alias . ', COUNT(*) AS total')
            ->groupBy($alias)
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $key = (string) ($row[$alias] ?? 'Unknown');
            $counts[$key === '' ? 'Unknown' : $key] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @return array<string, int>
     */
    private function sumBy(BaseBuilder $builder, string $alias, string $sumField): array
    {
        $source = $builder->getCompiledSelect();
        $rows = $this->db->table('(' . $source . ') report_source')
            ->select($alias . ', COALESCE(SUM(' . $this->unqualifiedField($sumField) . '), 0) AS total', false)
            ->groupBy($alias)
            ->get()
            ->getResultArray();

        $counts = [];
        foreach ($rows as $row) {
            $key = (string) ($row[$alias] ?? 'Unknown');
            $counts[$key === '' ? 'Unknown' : $key] = (int) $row['total'];
        }

        return $counts;
    }

    private function count(BaseBuilder $builder): int
    {
        return (int) $builder->countAllResults();
    }

    private function sum(BaseBuilder $builder, string $field): int
    {
        $source = $builder->getCompiledSelect();
        $row = $this->db->table('(' . $source . ') report_source')
            ->select('COALESCE(SUM(' . $this->unqualifiedField($field) . '), 0) AS total', false)
            ->get()
            ->getRowArray();

        return (int) ($row['total'] ?? 0);
    }

    private function unqualifiedField(string $field): string
    {
        $parts = explode('.', $field);

        return end($parts) ?: $field;
    }
}
