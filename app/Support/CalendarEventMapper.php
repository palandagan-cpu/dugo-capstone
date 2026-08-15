<?php

declare(strict_types=1);

namespace App\Support;

class CalendarEventMapper
{
    /**
     * @param array<string, mixed> $event
     */
    public static function mapDriveEvent(array $event): array
    {
        $status = (string) ($event['status'] ?? '');

        return [
            'id' => 'event-' . $event['id'],
            'title' => (string) $event['title'],
            'start' => (string) $event['event_date'] . 'T' . (string) $event['start_time'],
            'end' => (string) $event['event_date'] . 'T' . (string) $event['end_time'],
            'className' => ['fc-event-drive', self::driveEventStatusClass($status)],
            'extendedProps' => [
                'type' => 'blood_drive_event',
                'date' => (string) $event['event_date'],
                'status' => $status,
                'location' => (string) $event['location'],
                'event_code' => (string) $event['event_code'],
                'organization_name' => (string) ($event['organization_name'] ?? 'None'),
                'start_time' => substr((string) $event['start_time'], 0, 5),
                'end_time' => substr((string) $event['end_time'], 0, 5),
                'available_slots' => (int) $event['available_slots'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $appointment
     */
    public static function mapAppointment(array $appointment, bool $fullTitle = true): array
    {
        $status = (string) ($appointment['status'] ?? '');
        $statusLabel = ucwords(str_replace('_', ' ', $status));
        $title = $fullTitle
            ? (string) $appointment['donor_name']
            : (string) $appointment['donor_code'] . ' - ' . $statusLabel;

        return [
            'id' => 'appointment-' . $appointment['id'],
            'title' => $title,
            'start' => (string) $appointment['scheduled_at'],
            'className' => ['fc-event-appointment', self::appointmentStatusClass($status)],
            'extendedProps' => [
                'type' => 'appointment',
                'date' => substr((string) $appointment['scheduled_at'], 0, 10),
                'appointment_code' => (string) $appointment['appointment_code'],
                'status' => $status,
                'event' => (string) $appointment['event_title'],
                'donor_name' => (string) $appointment['donor_name'],
                'donor_code' => (string) $appointment['donor_code'],
                'blood_type' => (string) $appointment['blood_type'],
                'donation_type' => (string) $appointment['donation_type'],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $summary
     */
    public static function mapDailySummary(array $summary): array
    {
        $total = (int) $summary['appointment_count'];
        $pending = (int) $summary['pending_review_count'];
        $events = [];

        $events[] = [
            'id' => 'appointments-summary-' . $summary['appointment_date'],
            'title' => number_format($total) . ' appointments',
            'start' => (string) $summary['appointment_date'],
            'allDay' => true,
            'className' => ['fc-event-summary'],
            'extendedProps' => [
                'type' => 'appointment_summary',
                'date' => (string) $summary['appointment_date'],
                'appointment_count' => $total,
                'pending_review_count' => $pending,
            ],
        ];

        if ($pending > 0) {
            $events[] = [
                'id' => 'pending-review-summary-' . $summary['appointment_date'],
                'title' => number_format($pending) . ' pending review',
                'start' => (string) $summary['appointment_date'],
                'allDay' => true,
                'className' => ['fc-event-pending-review'],
                'extendedProps' => [
                    'type' => 'pending_review_summary',
                    'date' => (string) $summary['appointment_date'],
                    'pending_review_count' => $pending,
                ],
            ];
        }

        return $events;
    }

    /**
     * @param array<string, mixed> $summary
     */
    public static function mapTimeSlotSummary(array $summary): array
    {
        $date = (string) $summary['appointment_date'];
        $hour = (int) $summary['appointment_hour'];
        $start = sprintf('%sT%02d:00:00', $date, $hour);
        $end = date('Y-m-d\TH:i:s', strtotime($date . ' ' . sprintf('%02d:00:00', $hour) . ' +1 hour'));
        $total = (int) $summary['appointment_count'];
        $pending = (int) $summary['pending_review_count'];
        $title = number_format($total) . ' appointment' . ($total === 1 ? '' : 's');

        if ($pending > 0) {
            $title .= ' - ' . number_format($pending) . ' pending';
        }

        return [
            'id' => 'appointments-slot-' . $date . '-' . $hour,
            'title' => $title,
            'start' => $start,
            'end' => $end,
            'className' => ['fc-event-summary'],
            'extendedProps' => [
                'type' => 'appointment_week_summary',
                'date' => $date,
                'appointment_count' => $total,
                'pending_review_count' => $pending,
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return list<array<string, mixed>>
     */
    public static function mapAdminCalendarEvents(array $events): array
    {
        return array_map(static function (array $event): array {
            $statusLabel = ucwords(str_replace('_', ' ', (string) $event['status']));

            return [
                'id' => (int) $event['id'],
                'title' => (string) $event['title'] . ' [' . $statusLabel . ']',
                'start' => (string) $event['event_date'] . 'T' . (string) $event['start_time'],
                'end' => (string) $event['event_date'] . 'T' . (string) $event['end_time'],
                'className' => match ((string) $event['status']) {
                    'cancelled', 'rejected' => 'fc-event-cancelled border-0 px-2 fw-medium',
                    'completed' => 'fc-event-completed border-0 px-2 fw-medium',
                    'pending', 'under_review' => 'fc-event-pending border-0 px-2 fw-medium',
                    default => 'fc-event-active border-0 px-2 fw-medium',
                },
                'extendedProps' => [
                    'id' => (int) $event['id'],
                    'title' => (string) $event['title'],
                    'event_code' => (string) $event['event_code'],
                    'description' => (string) ($event['description'] ?? ''),
                    'remarks' => (string) ($event['remarks'] ?? ''),
                    'location' => (string) $event['location'],
                    'event_date' => (string) $event['event_date'],
                    'start_time' => substr((string) $event['start_time'], 0, 5),
                    'end_time' => substr((string) $event['end_time'], 0, 5),
                    'expected_slots' => (int) $event['expected_slots'],
                    'available_slots' => (int) $event['available_slots'],
                    'status' => (string) $event['status'],
                    'organization_id' => ! empty($event['linked_organization_id'])
                        ? (int) $event['linked_organization_id']
                        : (! empty($event['organization_id']) ? (int) $event['organization_id'] : null),
                    'organization_name' => (string) ($event['organization_name'] ?? ''),
                ],
            ];
        }, $events);
    }

    public static function driveEventStatusClass(string $status): string
    {
        return match ($status) {
            'cancelled', 'rejected' => 'fc-event-cancelled border-0 px-2 fw-medium',
            'completed' => 'fc-event-completed border-0 px-2 fw-medium',
            'pending', 'under_review' => 'fc-event-pending border-0 px-2 fw-medium',
            default => 'fc-event-active border-0 px-2 fw-medium',
        };
    }

    public static function appointmentStatusClass(string $status): string
    {
        return match ($status) {
            'pending_review' => 'fc-event-pending border-0 px-2 fw-medium',
            'booked', 'checked_in', 'completed' => 'fc-event-completed border-0 px-2 fw-medium',
            'cancelled', 'rejected', 'missed' => 'fc-event-cancelled border-0 px-2 fw-medium',
            default => 'fc-event-active border-0 px-2 fw-medium',
        };
    }

    /**
     * Map donor calendar events and appointments to FullCalendar format.
     *
     * @param list<array<string, mixed>> $events
     * @param list<array<string, mixed>> $appointments
     * @return list<array<string, mixed>>
     */
    public static function mapDonorCalendarEvents(array $events, array $appointments): array
    {
        $calendarEvents = [];

        foreach ($events as $event) {
            $calendarEvents[] = [
                'title' => (string) $event['title'],
                'start' => (string) $event['event_date'] . 'T' . (string) $event['start_time'],
                'end' => (string) $event['event_date'] . 'T' . (string) $event['end_time'],
                'className' => 'fc-event-active border-0 px-2 fw-medium',
                'extendedProps' => ['bookingEventId' => (string) $event['id']],
            ];
        }

        foreach ($appointments as $appointment) {
            $calendarEvents[] = [
                'id' => (int) $appointment['id'],
                'title' => 'Booked: ' . (string) ($appointment['title'] ?? 'Blood drive'),
                'start' => (string) $appointment['scheduled_at'],
                'className' => self::appointmentStatusClass((string) $appointment['status']),
                'extendedProps' => [
                    'id' => (int) $appointment['id'],
                    'title' => 'Booked: ' . (string) ($appointment['title'] ?? 'Blood drive'),
                    'scheduled_at' => (string) $appointment['scheduled_at'],
                    'status' => (string) $appointment['status'],
                    'location' => (string) ($appointment['location'] ?? 'Location pending'),
                    'document_status' => (string) ($appointment['document_status'] ?? ''),
                    'document_remarks' => (string) ($appointment['document_remarks'] ?? ''),
                ],
            ];
        }

        return $calendarEvents;
    }
}
