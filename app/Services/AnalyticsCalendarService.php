<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\CalendarEventMapper;
use App\Support\QueryHelper;
use CodeIgniter\Database\BaseConnection;

class AnalyticsCalendarService
{
    private AnalyticsQueryBuilder $queryBuilder;
    private BaseConnection $db;

    public function __construct(?AnalyticsQueryBuilder $queryBuilder = null, ?BaseConnection $db = null)
    {
        $this->queryBuilder = $queryBuilder ?? new AnalyticsQueryBuilder();
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function calendarEvents(array $filters, string $start, string $end, string $view = 'dayGridMonth'): array
    {
        $rangeFilters = $filters;
        $rangeFilters['date_from'] = QueryHelper::validDate(substr($start, 0, 10));
        $rangeFilters['date_to'] = QueryHelper::validDate(substr($end, 0, 10));

        $startDate = strtotime(substr($start, 0, 10));
        $endDate = strtotime(substr($end, 0, 10));
        if ($startDate !== false && $endDate !== false) {
            $rangeDays = ($endDate - $startDate) / 86400;

            if ($rangeDays > 8) {
                $view = 'dayGridMonth';
            } elseif ($rangeDays > 1 && $view !== 'listWeek') {
                $view = 'timeGridWeek';
            } elseif ($rangeDays <= 1 && $view === 'dayGridMonth') {
                $view = 'timeGridDay';
            }
        }

        if ($view === 'dayGridMonth') {
            return $this->calendarSummaryEvents($rangeFilters);
        }

        if ($view === 'timeGridWeek') {
            return $this->calendarWeekEvents($rangeFilters);
        }

        return $this->calendarDetailEvents($rangeFilters, in_array($view, ['timeGridDay', 'listWeek'], true));
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function calendarSummaryEvents(array $filters): array
    {
        $events = $this->mapEventRows($filters);

        if (in_array((string) $filters['record_type'], ['all', 'appointments'], true)) {
            foreach ($this->queryBuilder->appointmentDailySummaries($filters) as $summary) {
                $events = array_merge($events, CalendarEventMapper::mapDailySummary($summary));
            }
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function calendarDetailEvents(array $filters, bool $fullTitle): array
    {
        $events = $this->mapEventRows($filters);

        if (! in_array((string) $filters['record_type'], ['all', 'appointments'], true)) {
            return $events;
        }

        foreach ($this->queryBuilder->calendarAppointmentRows($filters, 1000) as $appointment) {
            $events[] = CalendarEventMapper::mapAppointment($appointment, $fullTitle);
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function calendarWeekEvents(array $filters): array
    {
        $events = $this->mapEventRows($filters);

        if (! in_array((string) $filters['record_type'], ['all', 'appointments'], true)) {
            return $events;
        }

        foreach ($this->queryBuilder->appointmentTimeSlotSummaries($filters) as $summary) {
            $events[] = CalendarEventMapper::mapTimeSlotSummary($summary);
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    private function mapEventRows(array $filters): array
    {
        if (! in_array((string) $filters['record_type'], ['all', 'events', 'organization_drives'], true)) {
            return [];
        }

        return array_map(
            [CalendarEventMapper::class, 'mapDriveEvent'],
            $this->queryBuilder->calendarEventRows($filters, 1000),
        );
    }
}
