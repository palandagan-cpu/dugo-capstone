<?php

declare(strict_types=1);

if (! function_exists('format_label')) {
    function format_label(string $value, ?string $key = null): string
    {
        if ($key !== null && in_array($key, ['donor_code', 'request_code', 'appointment_code', 'code', 'email'], true)) {
            return $value;
        }

        if (preg_match('/^[a-z0-9_]+$/', $value)) {
            return ucwords(str_replace('_', ' ', $value));
        }

        return $value;
    }
}

if (! function_exists('folded_pages')) {
    function folded_pages(int $currentPage, int $totalPages, int $surrounding = 2): array
    {
        $pages = [];
        $pages[] = 1;

        $startRange = max(2, $currentPage - $surrounding);
        $endRange = min($totalPages - 1, $currentPage + $surrounding);

        for ($i = $startRange; $i <= $endRange; $i++) {
            $pages[] = $i;
        }

        if ($totalPages > 1) {
            $pages[] = $totalPages;
        }

        $pages = array_values(array_unique($pages));
        sort($pages);

        $result = [];
        $lastNumber = 0;
        foreach ($pages as $page) {
            if ($lastNumber > 0 && $page - $lastNumber > 1) {
                $result[] = null;
            }
            $result[] = $page;
            $lastNumber = $page;
        }

        return $result;
    }
}

if (! function_exists('format_date')) {
    function format_date(?string $value, string $format = 'M d, Y h:i A', string $default = 'Pending'): string
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $date = date_create($value);

        return $date === false ? $default : $date->format($format);
    }
}

