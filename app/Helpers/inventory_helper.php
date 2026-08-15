<?php

declare(strict_types=1);

if (! function_exists('blood_types')) {
    /**
     * @return list<string>
     */
    function blood_types(): array
    {
        return ['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'];
    }
}

if (! function_exists('blood_types_with_unknown')) {
    /**
     * @return list<string>
     */
    function blood_types_with_unknown(): array
    {
        return [...blood_types(), 'Unknown'];
    }
}

if (! function_exists('blood_type_in_list_rule')) {
    function blood_type_in_list_rule(bool $includeUnknown = false): string
    {
        $types = $includeUnknown ? blood_types_with_unknown() : blood_types();

        return 'in_list[' . implode(',', $types) . ']';
    }
}

if (! function_exists('inventory_status')) {
    function inventory_status(int $unitsAvailable, int $lowThreshold, int $criticalThreshold): string
    {
        if ($unitsAvailable <= $criticalThreshold) {
            return 'Critical';
        }

        if ($unitsAvailable <= $lowThreshold) {
            return 'Low';
        }

        return 'OK';
    }
}

if (! function_exists('inventory_status_class')) {
    function inventory_status_class(string $status): string
    {
        return match (strtolower($status)) {
            'critical' => 'status-critical',
            'low' => 'status-low',
            default => 'status-ok',
        };
    }
}

if (! function_exists('inventory_capacity_percent')) {
    function inventory_capacity_percent(int $unitsAvailable, int $capacity = 140): int
    {
        if ($capacity <= 0) {
            return 0;
        }

        return min(100, (int) round(($unitsAvailable / $capacity) * 100));
    }
}

if (! function_exists('enrich_inventory_rows')) {
    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    function enrich_inventory_rows(array $rows): array
    {
        return array_map(static function (array $row): array {
            $row['status'] = inventory_status(
                (int) $row['units_available'],
                (int) $row['low_threshold'],
                (int) $row['critical_threshold'],
            );
            $row['status_class'] = inventory_status_class($row['status']);
            $row['capacity_percent'] = inventory_capacity_percent((int) $row['units_available']);

            return $row;
        }, $rows);
    }
}
