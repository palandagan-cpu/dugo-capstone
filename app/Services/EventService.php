<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodDriveEventModel;
use App\Support\CalendarEventMapper;

class EventService
{
    private BloodDriveEventModel $events;
    private CodeGeneratorService $codeGenerator;
    private NotificationService $notifications;

    public function __construct(
        ?BloodDriveEventModel $events = null,
        ?CodeGeneratorService $codeGenerator = null,
        ?NotificationService $notifications = null,
    ) {
        $this->events = $events ?? new BloodDriveEventModel();
        $this->codeGenerator = $codeGenerator ?? new CodeGeneratorService();
        $this->notifications = $notifications ?? new NotificationService();
    }

    public function find(int $id): ?array
    {
        return $this->events->find($id);
    }

    public function create(array $payload, int $userId): int
    {
        $payload['event_code'] = $this->codeGenerator->uniqueCode($this->events, 'event_code', 'EVT');
        $payload['created_by'] = $userId;

        $slots = $this->computeSlots(
            max(0, (int) ($payload['expected_slots'] ?? 0)),
            max(0, (int) ($payload['available_slots'] ?? 0)),
        );
        $payload['expected_slots'] = $slots['expected_slots'];
        $payload['available_slots'] = $slots['available_slots'];

        if (self::isApprovalStatus((string) ($payload['status'] ?? ''))) {
            $payload['approved_by'] = $userId;
            $payload['approved_at'] = date('Y-m-d H:i:s');
        }

        $id = $this->events->insert($payload);

        if ($id === false) {
            throw new \RuntimeException('Event could not be created.');
        }

        if ((string) ($payload['status'] ?? '') === 'pending' && (int) ($payload['organization_id'] ?? 0) > 0) {
            $eventId = (int) $id;
            $this->notifications->notifyAdmins(
                'new_organization_event_request',
                'New organization drive request',
                (string) $payload['title'] . ' was submitted for admin review.',
                'blood_drive_event',
                $eventId,
                ['url' => '/admin/events?event_id=' . $eventId],
                'organization-event-request-' . $eventId,
            );
        }

        $eventId = (int) $id;
        $organizationId = (int) ($payload['organization_id'] ?? 0);

        if ($this->isDonorVisibleStatus((string) ($payload['status'] ?? ''))) {
            $this->notifyNewBloodDrive($eventId, (string) $payload['title']);
        }

        if ($organizationId > 0 && current_account_type() === 'admin') {
            $this->notifyOrganizationAssigned($organizationId, $eventId, (string) $payload['title']);
        }

        if ($organizationId > 0 && self::isApprovalStatus((string) ($payload['status'] ?? ''))) {
            $this->notifyOrganizationApproved($organizationId, $eventId, (string) $payload['title']);
        }

        return $eventId;
    }

    public function update(int $eventId, array $payload, int $userId): void
    {
        $existing = $this->events->find($eventId);

        if ($existing === null) {
            throw new \RuntimeException('Event not found.');
        }

        $status = (string) ($payload['status'] ?? '');

        $becameDonorVisible = $this->isDonorVisibleStatus($status) && ! $this->isDonorVisibleStatus((string) ($existing['status'] ?? ''));
        $becameApproved = self::isApprovalStatus($status) && ! self::isApprovalStatus((string) ($existing['status'] ?? ''));
        $assignedOrganizationId = (int) ($payload['organization_id'] ?? 0);
        $existingOrganizationId = (int) ($existing['organization_id'] ?? 0);
        $becameAssigned = $assignedOrganizationId > 0 && $assignedOrganizationId !== $existingOrganizationId;

        if (self::isApprovalStatus($status) && empty($existing['approved_at'])) {
            $payload['approved_by'] = $userId;
            $payload['approved_at'] = date('Y-m-d H:i:s');
        }

        $slots = $this->computeSlots(
            max(0, (int) ($payload['expected_slots'] ?? 0)),
            max(0, (int) ($payload['available_slots'] ?? 0)),
        );
        $payload['expected_slots'] = $slots['expected_slots'];
        $payload['available_slots'] = $slots['available_slots'];

        $this->events->update($eventId, $payload);

        $title = (string) ($payload['title'] ?? $existing['title'] ?? 'A blood drive event');

        if ($becameDonorVisible) {
            $this->notifyNewBloodDrive($eventId, $title);
        }

        if ($becameAssigned) {
            $this->notifyOrganizationAssigned($assignedOrganizationId, $eventId, $title);
        }

        if ($assignedOrganizationId > 0 && $becameApproved) {
            $this->notifyOrganizationApproved($assignedOrganizationId, $eventId, $title);
        }
    }

    public function cancel(int $eventId): void
    {
        if ($this->events->find($eventId) === null) {
            throw new \RuntimeException('Event not found.');
        }

        $this->events->update($eventId, ['status' => 'cancelled']);
    }

    public function syncPastEventsToCompleted(): int
    {
        $this->events->builder()
            ->whereIn('status', ['approved', 'upcoming', 'ongoing'])
            ->where('event_date <', date('Y-m-d'))
            ->where('deleted_at', null)
            ->set('status', 'completed')
            ->update();

        $completedCount = db_connect()->affectedRows();

        $this->events->builder()
            ->whereIn('status', ['pending', 'under_review'])
            ->where('event_date <', date('Y-m-d'))
            ->where('deleted_at', null)
            ->set('status', 'cancelled')
            ->set('approved_by', null)
            ->set('approved_at', null)
            ->update();

        return $completedCount + db_connect()->affectedRows();
    }

    /**
     * @return array<string, mixed>
     */
    public function reviewQueuePaginated(int $page, int $perPage = 10): array
    {
        return \App\Support\QueryHelper::paginateBuilder(
            $this->events->reviewQueueBuilder(),
            $page,
            $perPage,
        );
    }

    public function changeStatus(int $eventId, string $status, int $userId): void
    {
        if (! in_array($status, ['upcoming', 'rejected'], true)) {
            throw new \InvalidArgumentException('Unsupported event status action.');
        }

        if ($this->events->find($eventId) === null) {
            throw new \RuntimeException('Event not found.');
        }

        $payload = ['status' => $status];

        if ($status === 'upcoming') {
            $payload['approved_by'] = $userId;
            $payload['approved_at'] = date('Y-m-d H:i:s');
        } else {
            $payload['approved_by'] = null;
            $payload['approved_at'] = null;
        }

        $this->events->update($eventId, $payload);

        if ($status === 'upcoming') {
            $event = $this->events->find($eventId);
            $title = (string) ($event['title'] ?? 'A blood drive event');
            $organizationId = (int) ($event['organization_id'] ?? 0);

            $this->notifyNewBloodDrive($eventId, $title);

            if ($organizationId > 0) {
                $this->notifyOrganizationApproved($organizationId, $eventId, $title);
            }
        }
    }

    /**
     * @return array{expected_slots: int, available_slots: int}
     */
    public function computeSlots(int $expectedSlots, int $availableSlots): array
    {
        $expectedSlots = max(0, $expectedSlots);
        $availableSlots = max(0, $availableSlots);

        return [
            'expected_slots' => $expectedSlots,
            'available_slots' => min($availableSlots, $expectedSlots),
        ];
    }

    public static function isApprovalStatus(string $status): bool
    {
        return in_array($status, ['approved', 'upcoming', 'ongoing'], true);
    }

    public function countByStatuses(array $statuses): int
    {
        if ($statuses === []) {
            return 0;
        }

        return (int) $this->events
            ->where('deleted_at', null)
            ->whereIn('status', $statuses)
            ->countAllResults();
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return list<array<string, mixed>>
     */
    private static function mapCalendarEvents(array $events): array
    {
        return CalendarEventMapper::mapAdminCalendarEvents($events);
    }

    /**
     * Fetches events for the admin calendar JSON feed.
     *
     * @return list<array<string, mixed>>
     */
    public function calendarJson(?string $start = null, ?string $end = null): array
    {
        $this->syncPastEventsToCompleted();

        $start = ($start !== null && $start !== '') ? substr($start, 0, 10) : null;
        $end = ($end !== null && $end !== '') ? substr($end, 0, 10) : null;

        $events = $this->events->calendarFeed($start, $end);

        return self::mapCalendarEvents($events);
    }

    private function isDonorVisibleStatus(string $status): bool
    {
        return in_array($status, ['approved', 'upcoming'], true);
    }

    private function notifyNewBloodDrive(int $eventId, string $title): void
    {
        $this->notifications->notifyStaff(
            'new_blood_drive_event',
            'New blood drive event',
            $title . ' is now available for donor appointments.',
            'blood_drive_event',
            $eventId,
            ['url' => '/staff/scanner'],
            'new-blood-drive-event-' . $eventId,
        );

        $this->notifications->notifyDonors(
            'new_blood_drive_event',
            'New blood drive event',
            $title . ' is now available for donor appointments.',
            'blood_drive_event',
            $eventId,
            ['url' => '/events'],
            'new-blood-drive-event-' . $eventId,
        );
    }

    private function notifyOrganizationApproved(int $organizationId, int $eventId, string $title): void
    {
        $this->notifications->notifyOrganization(
            $organizationId,
            'organization_event_approved',
            'Blood drive event approved',
            $title . ' has been approved by the admin team.',
            'blood_drive_event',
            $eventId,
            ['url' => '/organization/dashboard'],
            'organization-event-approved-' . $eventId,
        );
    }

    private function notifyOrganizationAssigned(int $organizationId, int $eventId, string $title): void
    {
        $this->notifications->notifyOrganization(
            $organizationId,
            'organization_event_assigned',
            'Blood drive event assigned',
            $title . ' has been assigned to your organization.',
            'blood_drive_event',
            $eventId,
            ['url' => '/organization/dashboard'],
            'organization-event-assigned-' . $eventId . '-' . $organizationId,
        );
    }
}
