<?php

declare(strict_types=1);

if (! function_exists('next_event_label')) {
    function next_event_label(?string $eventDate = null): string
    {
        if ($eventDate === null) {
            return 'No upcoming events';
        }

        $today = date_create(date('Y-m-d'));
        $eventDateObj = date_create($eventDate);

        if ($today === false || $eventDateObj === false) {
            return 'Date pending';
        }

        $days = (int) $today->diff($eventDateObj)->format('%a');

        return match ($days) {
            0 => 'Today',
            1 => 'Tomorrow',
            default => 'Next in ' . $days . ' days',
        };
    }
}

if (! function_exists('activity_items')) {
    /**
     * @param list<array{title:string, detail:string, created_at:string}> $items
     * @return list<array{title:string, detail:string, created_at:string}>
     */
    function activity_items(array $items = []): array
    {
        return $items;
    }
}
