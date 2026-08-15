<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table = 'notifications';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'recipient_role',
        'type',
        'title',
        'message',
        'related_type',
        'related_id',
        'payload',
        'dedupe_key',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * @param list<string> $allowedTypes
     */
    public function unreadForUser(int $userId, int $afterId = 0, array $allowedTypes = []): array
    {
        $builder = $this->where('recipient_user_id', $userId)
            ->where('is_read', 0);

        if ($allowedTypes !== []) {
            $builder->whereIn('type', $allowedTypes);
        }

        if ($afterId > 0) {
            $builder->where('id >', $afterId);
        }

        return $builder->orderBy('id', 'ASC')->findAll(50);
    }

    /**
     * @return list<array<string, mixed>>
     */
    /**
     * @param list<string> $allowedTypes
     */
    public function recentForUser(int $userId, int $limit = 10, int $beforeId = 0, array $allowedTypes = []): array
    {
        $builder = $this->where('recipient_user_id', $userId);

        if ($allowedTypes !== []) {
            $builder->whereIn('type', $allowedTypes);
        }

        if ($beforeId > 0) {
            $builder->where('id <', $beforeId);
        }

        return $builder->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }

    /**
     * @param list<string> $allowedTypes
     */
    public function unreadCountForUser(int $userId, array $allowedTypes = []): int
    {
        $builder = $this->where('recipient_user_id', $userId)
            ->where('is_read', 0);

        if ($allowedTypes !== []) {
            $builder->whereIn('type', $allowedTypes);
        }

        return $builder->countAllResults();
    }

    /**
     * @param list<string> $allowedTypes
     */
    public function latestIdForUser(int $userId, array $allowedTypes = []): int
    {
        $row = $this->select('id')
            ->where('recipient_user_id', $userId);

        if ($allowedTypes !== []) {
            $row->whereIn('type', $allowedTypes);
        }

        $latest = $row->orderBy('id', 'DESC')->first();

        return $latest === null ? 0 : (int) $latest['id'];
    }
}
