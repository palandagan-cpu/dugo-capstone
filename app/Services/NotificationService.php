<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BloodDriveEventModel;
use App\Models\BloodInventoryModel;
use App\Models\NotificationModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

class NotificationService
{
    private NotificationModel $notifications;
    private BaseConnection $db;

    public function __construct(?NotificationModel $notifications = null, ?BaseConnection $db = null)
    {
        $this->notifications = $notifications ?? new NotificationModel();
        $this->db = $db ?? db_connect();
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notifyAdmins(string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null, array $payload = [], ?string $dedupeKey = null): void
    {
        $this->notifyRoles(['admin'], $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notifyStaff(string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null, array $payload = [], ?string $dedupeKey = null): void
    {
        $this->notifyRoles(['staff'], $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notifyDonors(string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null, array $payload = [], ?string $dedupeKey = null): void
    {
        $this->notifyRoles(['donor'], $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notifyOrganization(int $organizationId, string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null, array $payload = [], ?string $dedupeKey = null): void
    {
        $user = $this->activeOrganizationUser($organizationId);

        if ($user === null) {
            return;
        }

        try {
            $this->insertForUser($user, 'organization', $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
        } catch (Throwable $exception) {
            log_message('warning', 'Organization notification failed: {message}', ['message' => $exception->getMessage()]);
        }
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function notifyAdminAndStaff(string $type, string $title, string $message, ?string $relatedType = null, ?int $relatedId = null, array $payload = [], ?string $dedupeKey = null): void
    {
        $this->notifyRoles(['admin', 'staff'], $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function unreadForUser(int $userId, int $afterId = 0, string $role = 'admin'): array
    {
        return array_map(
            fn (array $row): array => $this->present($row),
            $this->notifications->unreadForUser($userId, $afterId, $this->allowedTypesForRole($role)),
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, unread: int, has_more: bool, next_before_id: int|null}
     */
    public function recentForUser(int $userId, int $beforeId = 0, int $limit = 10, string $role = 'admin'): array
    {
        $limit = max(1, min($limit, 25));
        $allowedTypes = $this->allowedTypesForRole($role);
        $rows = $this->notifications->recentForUser($userId, $limit + 1, $beforeId, $allowedTypes);
        $hasMore = count($rows) > $limit;

        if ($hasMore) {
            array_pop($rows);
        }

        $items = array_map(fn (array $row): array => $this->present($row), $rows);
        $lastItem = $items[array_key_last($items)] ?? null;

        return [
            'items' => $items,
            'unread' => $this->notifications->unreadCountForUser($userId, $allowedTypes),
            'has_more' => $hasMore,
            'next_before_id' => is_array($lastItem) ? (int) $lastItem['id'] : null,
        ];
    }

    public function markRead(int $notificationId, int $userId, string $role = 'admin'): bool
    {
        $builder = $this->notifications->builder()
            ->where('id', $notificationId)
            ->where('recipient_user_id', $userId)
            ->where('is_read', 0);

        $allowedTypes = $this->allowedTypesForRole($role);

        if ($allowedTypes !== []) {
            $builder->whereIn('type', $allowedTypes);
        }

        $builder->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);

        return $this->notifications->db->affectedRows() > 0;
    }

    public function markAllRead(int $userId, string $role = 'admin'): int
    {
        $builder = $this->notifications->builder()
            ->where('recipient_user_id', $userId)
            ->where('is_read', 0);

        $allowedTypes = $this->allowedTypesForRole($role);

        if ($allowedTypes !== []) {
            $builder->whereIn('type', $allowedTypes);
        }

        $builder->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);

        return $this->notifications->db->affectedRows();
    }

    public function latestIdForUser(int $userId, string $role = 'admin'): int
    {
        return $this->notifications->latestIdForUser($userId, $this->allowedTypesForRole($role));
    }

    public function unreadCountForUser(int $userId, string $role = 'admin'): int
    {
        return $this->notifications->unreadCountForUser($userId, $this->allowedTypesForRole($role));
    }

    public function syncGeneratedAlerts(): void
    {
        $cache = service('cache');
        $cacheKey = 'notifications_generated_alert_sync';

        if ($cache->get($cacheKey) === true) {
            return;
        }

        $this->syncUpcomingBloodDriveAlerts();
        $this->syncCriticalStockAlerts();
        $cache->save($cacheKey, true, 60);
    }

    public function syncUpcomingBloodDriveAlerts(): void
    {
        $now = $this->db->escape(date('Y-m-d H:i:s'));
        $withinTwentyFourHours = $this->db->escape(date('Y-m-d H:i:s', strtotime('+24 hours')));

        $events = (new BloodDriveEventModel())->select('blood_drive_events.id, blood_drive_events.title, blood_drive_events.location, blood_drive_events.event_date, blood_drive_events.start_time, COUNT(appointments.id) AS appointment_count')
            ->join('appointments', "appointments.event_id = blood_drive_events.id AND appointments.status IN ('booked', 'checked_in') AND appointments.deleted_at IS NULL", 'left')
            ->whereIn('blood_drive_events.status', ['approved', 'upcoming', 'ongoing'])
            ->where('blood_drive_events.deleted_at', null)
            ->where('TIMESTAMP(blood_drive_events.event_date, blood_drive_events.start_time) >= ' . $now, null, false)
            ->where('TIMESTAMP(blood_drive_events.event_date, blood_drive_events.start_time) <= ' . $withinTwentyFourHours, null, false)
            ->groupBy('blood_drive_events.id')
            ->findAll();

        foreach ($events as $event) {
            $dateKey = date('Y-m-d');
            $eventId = (int) $event['id'];
            $count = (int) ($event['appointment_count'] ?? 0);

            $this->notifyAdmins(
                'upcoming_blood_drive',
                'Blood drive starts within 24 hours',
                (string) $event['title'] . ' has ' . $count . ' booked appointment(s).',
                'blood_drive_event',
                $eventId,
                ['url' => '/admin/events?event_id=' . $eventId, 'appointment_count' => $count],
                'upcoming-drive-' . $eventId . '-' . $dateKey,
            );
        }
    }

    public function syncCriticalStockAlerts(): void
    {
        $rows = (new BloodInventoryModel())->where('units_available <= critical_threshold', null, false)->findAll();

        foreach ($rows as $row) {
            $inventoryId = (int) $row['id'];
            $units = (int) $row['units_available'];
            $latest = $this->notifications->where('type', 'critical_stock')
                ->where('related_type', 'blood_inventory')
                ->where('related_id', $inventoryId)
                ->orderBy('created_at', 'DESC')
                ->first();

            if ($latest !== null) {
                $payload = json_decode((string) ($latest['payload'] ?? ''), true);
                $lastUnits = is_array($payload) ? (int) ($payload['units_available'] ?? -1) : -1;
                $lastCreated = strtotime((string) ($latest['created_at'] ?? '')) ?: 0;

                if ($lastUnits === $units && $lastCreated > strtotime('-24 hours')) {
                    continue;
                }
            }

            $this->notifyAdmins(
                'critical_stock',
                'Critical stock level',
                (string) $row['blood_type'] . ' is down to ' . $units . ' unit(s).',
                'blood_inventory',
                $inventoryId,
                ['url' => '/admin/inventory', 'units_available' => $units],
                'critical-stock-' . $inventoryId . '-' . $units . '-' . date('YmdH'),
            );
        }
    }

    /**
     * @param list<string> $roles
     * @param array<string, mixed> $payload
     */
    private function notifyRoles(array $roles, string $type, string $title, string $message, ?string $relatedType, ?int $relatedId, array $payload, ?string $dedupeKey): void
    {
        try {
            foreach ($this->activeUsersForRoles($roles) as $user) {
                $this->insertForUser((int) $user['user_id'], (string) $user['group'], $type, $title, $message, $relatedType, $relatedId, $payload, $dedupeKey);
            }
        } catch (Throwable $exception) {
            log_message('warning', 'Notification fan-out failed: {message}', ['message' => $exception->getMessage()]);
        }
    }

    /**
     * @param list<string> $roles
     * @return list<array{user_id: int|string, group: string}>
     */
    private function activeUsersForRoles(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        return $this->db->table('auth_groups_users')
            ->select('auth_groups_users.user_id, auth_groups_users.group')
            ->join('auth_users', 'auth_users.id = auth_groups_users.user_id')
            ->whereIn('auth_groups_users.group', $roles)
            ->where('auth_users.active', 1)
            ->get()
            ->getResultArray();
    }

    private function activeOrganizationUser(int $organizationId): ?int
    {
        $row = $this->db->table('organizations')
            ->select('organizations.user_id')
            ->join('auth_users', 'auth_users.id = organizations.user_id')
            ->where('organizations.id', $organizationId)
            ->where('organizations.deleted_at', null)
            ->where('auth_users.active', 1)
            ->get()
            ->getRowArray();

        if ($row === null) {
            return null;
        }

        return (int) $row['user_id'];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function insertForUser(int $userId, string $role, string $type, string $title, string $message, ?string $relatedType, ?int $relatedId, array $payload, ?string $dedupeKey): void
    {
        if ($dedupeKey !== null && $this->notifications->where('recipient_user_id', $userId)->where('type', $type)->where('dedupe_key', $dedupeKey)->first() !== null) {
            return;
        }

        $this->notifications->builder()->insert([
            'recipient_role' => $role,
            'recipient_user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'related_type' => $relatedType,
            'related_id' => $relatedId,
            'payload' => $payload === [] ? null : json_encode($payload),
            'dedupe_key' => $dedupeKey,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
            'read_at' => null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(array $row): array
    {
        $payload = json_decode((string) ($row['payload'] ?? ''), true);

        return [
            'id' => (int) $row['id'],
            'type' => (string) $row['type'],
            'title' => (string) $row['title'],
            'message' => (string) $row['message'],
            'url' => $this->notificationUrl($row, is_array($payload) ? $payload : []),
            'is_read' => (bool) $row['is_read'],
            'created_at' => (string) $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $payload
     */
    private function notificationUrl(array $row, array $payload): string
    {
        return (string) ($payload['url'] ?? '#');
    }

    /**
     * @return list<string>
     */
    private function allowedTypesForRole(string $role): array
    {
        if ($role === 'staff') {
            return ['new_blood_drive_event'];
        }

        if ($role === 'donor') {
            return ['new_blood_drive_event'];
        }

        if ($role === 'organization') {
            return ['organization_event_approved', 'organization_event_assigned'];
        }

        return [];
    }
}
