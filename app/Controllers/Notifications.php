<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NotificationService;
use CodeIgniter\HTTP\ResponseInterface;

class Notifications extends BaseController
{
    private NotificationService $notifications;

    public function __construct()
    {
        $this->notifications = new NotificationService();
    }

    public function index(): ResponseInterface
    {
        $role = current_account_type();
        $userId = $this->requireOperatorUserId($role);

        if ($userId === null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $beforeId = max(0, (int) $this->request->getGet('before_id'));

        return $this->response->setJSON($this->withCsrf($this->notifications->recentForUser($userId, $beforeId, 10, $role)));
    }

    public function poll(): ResponseInterface
    {
        $role = current_account_type();
        $userId = $this->requireOperatorUserId($role);

        if ($userId === null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $afterId = max(0, (int) $this->request->getGet('after_id'));

        return $this->response->setJSON($this->withCsrf([
            'items' => $this->notifications->unreadForUser($userId, $afterId, $role),
            'latest_id' => $this->notifications->latestIdForUser($userId, $role),
            'unread' => $this->notifications->unreadCountForUser($userId, $role),
        ]));
    }

    public function markRead(int $id): ResponseInterface
    {
        $role = current_account_type();
        $userId = $this->requireOperatorUserId($role);

        if ($userId === null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $this->notifications->markRead($id, $userId, $role);

        return $this->response->setJSON($this->withCsrf($this->notifications->recentForUser($userId, 0, 10, $role)));
    }

    public function markAllRead(): ResponseInterface
    {
        $role = current_account_type();
        $userId = $this->requireOperatorUserId($role);

        if ($userId === null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $this->notifications->markAllRead($userId, $role);

        return $this->response->setJSON($this->withCsrf($this->notifications->recentForUser($userId, 0, 10, $role)));
    }

    private function requireOperatorUserId(string $role): ?int
    {
        $userId = current_user_id();

        if ($userId === null || ! in_array($role, ['admin', 'staff', 'donor', 'organization'], true)) {
            return null;
        }

        return $userId;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function withCsrf(array $payload): array
    {
        $payload['csrf'] = [
            'name' => csrf_token(),
            'hash' => csrf_hash(),
        ];

        return $payload;
    }
}
