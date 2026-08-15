<?php

declare(strict_types=1);

namespace App\Models\Concerns;

trait HasEventCounts
{
    /**
     * @param list<int> $eventIds
     * @return array<int, int>
     */
    public function countsByEvent(array $eventIds): array
    {
        $rows = $this->select('event_id, COUNT(*) AS total')
            ->whereIn('event_id', $eventIds)
            ->groupBy('event_id')
            ->findAll();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['event_id']] = (int) $row['total'];
        }

        return $counts;
    }
}
