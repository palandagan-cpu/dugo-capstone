<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\QueryHelper;

class AnalyticsFilterBuilder
{
    public const REPORTS = ['donors', 'appointments', 'donations', 'inventory', 'requests', 'organizations'];

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function dateFilters(array $input): array
    {
        $dateFrom = QueryHelper::validDate((string) ($input['date_from'] ?? ''));
        $dateTo = QueryHelper::validDate((string) ($input['date_to'] ?? ''));

        return [
            'date_from' => $dateFrom !== '' ? $dateFrom : date('Y-m-01'),
            'date_to' => $dateTo !== '' ? $dateTo : date('Y-m-t'),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function filtersForReport(string $report, array $input): array
    {
        $filters = $this->emptyFilters() + $this->dateFilters($input);
        $prefix = $report . '_';
        $bloodType = (string) ($input[$prefix . 'blood_type'] ?? '');
        $appointmentStatus = (string) ($input[$prefix . 'status'] ?? '');
        $donationStatus = (string) ($input[$prefix . 'status'] ?? '');
        $requestStatus = (string) ($input[$prefix . 'status'] ?? '');
        $screeningType = (string) ($input[$prefix . 'screening_type'] ?? '');
        $priority = (string) ($input[$prefix . 'priority'] ?? '');
        $profileStatus = (string) ($input[$prefix . 'profile_status'] ?? '');
        $access = (string) ($input[$prefix . 'access'] ?? '');
        $donationSourceType = (string) ($input[$prefix . 'source_type'] ?? '');
        $donationAppointmentLink = (string) ($input[$prefix . 'appointment_link'] ?? '');
        $movementType = (string) ($input[$prefix . 'movement_type'] ?? '');

        $filters['blood_type'] = in_array($bloodType, blood_types(), true) ? $bloodType : '';
        $filters['event_id'] = max(0, (int) ($input[$prefix . 'event_id'] ?? 0));
        $filters['organization_id'] = max(0, (int) ($input[$prefix . 'organization_id'] ?? 0));
        $filters['appointment_status'] = in_array($appointmentStatus, ['booked', 'checked_in', 'completed', 'cancelled', 'missed'], true) ? $appointmentStatus : '';
        $filters['donation_status'] = in_array($donationStatus, ['pending_testing', 'available', 'rejected', 'discarded'], true) ? $donationStatus : '';
        $filters['request_status'] = in_array($requestStatus, ['pending', 'approved', 'rejected', 'fulfilled', 'cancelled'], true) ? $requestStatus : '';
        $filters['screening_type'] = in_array($screeningType, ['whole_blood', 'platelet', 'plasma'], true) ? $screeningType : '';
        $filters['priority'] = in_array($priority, ['critical', 'urgent', 'stable'], true) ? $priority : '';
        $filters['profile_status'] = in_array($profileStatus, ['complete', 'incomplete'], true) ? $profileStatus : '';
        $filters['access'] = in_array($access, ['active', 'inactive'], true) ? $access : '';
        $filters['donation_source_type'] = in_array($donationSourceType, ['appointment', 'walk_in', 'manual'], true) ? $donationSourceType : '';
        $filters['donation_appointment_link'] = in_array($donationAppointmentLink, ['linked', 'none'], true) ? $donationAppointmentLink : '';
        $filters['movement_type'] = in_array($movementType, ['donation_available', 'request_fulfilled', 'disposal', 'transfer'], true) ? $movementType : '';

        return $filters;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, array<string, mixed>>
     */
    public function filtersByReport(array $input): array
    {
        $dateFilters = $this->emptyFilters() + $this->dateFilters($input);
        $filters = ['overview' => $dateFilters];

        foreach (self::REPORTS as $report) {
            $filters[$report] = $this->filtersForReport($report, $input);
        }

        return $filters;
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function calendarFilters(array $input): array
    {
        $filters = $this->emptyFilters() + $this->dateFilters($input);
        $recordType = (string) ($input['calendar_record_type'] ?? 'all');
        $status = (string) ($input['calendar_status'] ?? '');
        $bloodType = (string) ($input['calendar_blood_type'] ?? '');
        $donationType = (string) ($input['calendar_donation_type'] ?? '');

        $filters['record_type'] = in_array($recordType, ['all', 'events', 'appointments', 'organization_drives'], true) ? $recordType : 'all';
        $filters['status'] = in_array($status, ['pending', 'pending_review', 'approved', 'upcoming', 'ongoing', 'booked', 'checked_in', 'completed', 'cancelled', 'rejected', 'missed'], true) ? $status : '';
        $filters['blood_type'] = in_array($bloodType, blood_types(), true) ? $bloodType : '';
        $filters['event_id'] = max(0, (int) ($input['calendar_event_id'] ?? 0));
        $filters['organization_id'] = max(0, (int) ($input['calendar_organization_id'] ?? 0));
        $filters['screening_type'] = in_array($donationType, ['whole_blood', 'platelet', 'plasma'], true) ? $donationType : '';

        return $filters;
    }

    /**
     * @return array<string, mixed>
     */
    public function emptyFilters(): array
    {
        return [
            'blood_type' => '',
            'event_id' => 0,
            'appointment_status' => '',
            'donation_status' => '',
            'request_status' => '',
            'organization_id' => 0,
            'screening_type' => '',
            'priority' => '',
            'profile_status' => '',
            'access' => '',
            'donation_source_type' => '',
            'donation_appointment_link' => '',
            'movement_type' => '',
        ];
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function filterSummary(array $filters): string
    {
        $labels = [
            'date_from' => 'From',
            'date_to' => 'To',
            'blood_type' => 'Blood type',
            'event_id' => 'Event ID',
            'organization_id' => 'Organization ID',
            'appointment_status' => 'Appointment status',
            'donation_status' => 'Donation status',
            'request_status' => 'Request status',
            'screening_type' => 'Screening type',
            'priority' => 'Priority',
            'profile_status' => 'Profile status',
            'access' => 'Access',
            'donation_source_type' => 'Donation source',
            'donation_appointment_link' => 'Appointment link',
            'movement_type' => 'Movement type',
        ];
        $parts = [];

        foreach ($labels as $key => $label) {
            $value = (string) ($filters[$key] ?? '');

            if ($value === '' || $value === '0') {
                continue;
            }

            $parts[] = $label . ': ' . ucwords(str_replace('_', ' ', $value));
        }

        return $parts === [] ? 'All records' : implode('; ', $parts);
    }

    /**
     * @param array<string, array<string, mixed>> $filtersByReport
     * @return array<string, array<string, mixed>>
     */
    public function reportQueries(array $filtersByReport): array
    {
        $queries = [];

        foreach (self::REPORTS as $report) {
            $filters = $filtersByReport[$report];
            $query = [
                'date_from' => $filters['date_from'],
                'date_to' => $filters['date_to'],
            ];

            foreach ($this->reportQueryMap($report) as $filterKey => $queryKey) {
                $query[$queryKey] = $filters[$filterKey];
            }

            $queries[$report] = array_filter($query, static fn (mixed $value): bool => $value !== '' && $value !== 0);
        }

        return $queries;
    }

    /**
     * @return array<string, string>
     */
    private function reportQueryMap(string $report): array
    {
        return match ($report) {
            'donors' => [
                'blood_type' => 'donors_blood_type',
                'profile_status' => 'donors_profile_status',
                'access' => 'donors_access',
                'screening_type' => 'donors_screening_type',
            ],
            'appointments' => [
                'blood_type' => 'appointments_blood_type',
                'event_id' => 'appointments_event_id',
                'organization_id' => 'appointments_organization_id',
                'appointment_status' => 'appointments_status',
                'screening_type' => 'appointments_screening_type',
            ],
            'donations' => [
                'blood_type' => 'donations_blood_type',
                'event_id' => 'donations_event_id',
                'organization_id' => 'donations_organization_id',
                'donation_status' => 'donations_status',
                'screening_type' => 'donations_screening_type',
                'donation_source_type' => 'donations_source_type',
                'donation_appointment_link' => 'donations_appointment_link',
            ],
            'inventory' => [
                'blood_type' => 'inventory_blood_type',
            ],
            'requests' => [
                'blood_type' => 'requests_blood_type',
                'request_status' => 'requests_status',
                'priority' => 'requests_priority',
            ],
            'organizations' => [
                'organization_id' => 'organizations_organization_id',
                'event_id' => 'organizations_event_id',
            ],
            default => [],
        };
    }
}
