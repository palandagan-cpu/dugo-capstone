<?php

declare(strict_types=1);

namespace App\Support;

class StatusLabels
{
    /**
     * @return array<string, string>
     */
    public static function recipientRequest(): array
    {
        return [
            'pending' => 'Pending',
            'under_review' => 'Under review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'insufficient_stock' => 'Insufficient stock',
            'fulfilled' => 'Fulfilled',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function appointment(): array
    {
        return [
            '' => 'All statuses',
            'pending_review' => 'Pending review',
            'booked' => 'Booked',
            'checked_in' => 'Checked in',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'missed' => 'Missed',
            'rejected' => 'Rejected',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function donation(): array
    {
        return [
            '' => 'All statuses',
            'pending_testing' => 'Pending testing',
            'available' => 'Available',
            'rejected' => 'Rejected',
            'discarded' => 'Discarded',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function recipientRequestFilter(): array
    {
        return [
            '' => 'All statuses',
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'fulfilled' => 'Fulfilled',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function label(string $status, array $labels): string
    {
        return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
    }
}
