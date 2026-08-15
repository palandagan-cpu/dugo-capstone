<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodDriveEventModel;

class DriveRequestService
{
    private BloodDriveEventModel $events;

    public function __construct(?BloodDriveEventModel $events = null)
    {
        $this->events = $events ?? new BloodDriveEventModel();
    }

    public function canEdit(array $event): bool
    {
        return (string) ($event['status'] ?? '') === 'pending';
    }

    /**
     * @return array{start_time: string, end_time: string}|null Returns null if valid, or error array.
     */
    public function validateSchedule(string $startTime, string $endTime): ?array
    {
        if ($endTime > $startTime) {
            return null;
        }

        return ['end_time' => 'The end time must be later than the start time.'];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOrganizationEvent(int $organizationId, int $eventId): ?array
    {
        return $this->events
            ->where('id', $eventId)
            ->where('organization_id', $organizationId)
            ->first();
    }
}
