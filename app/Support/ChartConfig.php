<?php

declare(strict_types=1);

namespace App\Support;

class ChartConfig
{
    /**
     * @param array<string> $labels
     * @param array<int>    $data
     * @param array<string, mixed> $overrides
     */
    public function barChart(string $label, array $labels, array $data, array $overrides = []): string
    {
        return json_encode([
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => $label,
                    'data' => $data,
                    'backgroundColor' => '#dc3545',
                    'borderRadius' => 6,
                ]],
            ],
            'options' => array_replace_recursive(self::baseChartOptions(), $overrides),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string> $labels
     * @param array<int>    $data
     * @param array<string, mixed> $overrides
     */
    public function lineChart(string $label, array $labels, array $data, array $overrides = []): string
    {
        return json_encode([
            'type' => 'line',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => $label,
                    'data' => $data,
                    'borderColor' => '#dc3545',
                    'backgroundColor' => 'gradient:danger',
                    'borderWidth' => 2,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointRadius' => 0,
                    'pointHoverRadius' => 4,
                ]],
            ],
            'options' => array_replace_recursive(self::baseChartOptions(), $overrides),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string> $labels
     * @param array<int>    $data
     * @param array<string> $colors
     * @param array<string, mixed> $overrides
     */
    public function doughnutChart(array $labels, array $data, array $colors, array $overrides = []): string
    {
        return json_encode([
            'type' => 'doughnut',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'data' => $data,
                    'backgroundColor' => $colors,
                    'borderWidth' => 3,
                    'borderColor' => '#fff7f7',
                ]],
            ],
            'options' => array_replace_recursive([
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
            ], $overrides),
        ], JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $inventoryRows
     */
    public function inventoryBarChart(array $inventoryRows): string
    {
        return $this->barChart(
            'Units',
            array_map(static fn (array $row): string => (string) $row['blood_type'], $inventoryRows),
            array_map(static fn (array $row): int => (int) $row['units_available'], $inventoryRows),
            ['plugins' => ['legend' => ['display' => false]], 'scales' => [
                'y' => ['beginAtZero' => true, 'grid' => ['borderDash' => [4, 4], 'color' => '#f0f0f0'], 'border' => ['display' => false], 'ticks' => ['color' => '#6c757d']],
                'x' => ['grid' => ['display' => false], 'border' => ['display' => false], 'ticks' => ['color' => '#6c757d']],
            ]],
        );
    }

    /**
     * @param array<string, int> $weeklyDeltas
     */
    public function inventoryTrendChart(array $weeklyDeltas, int $currentTotal): string
    {
        $runningTotal = max(0, $currentTotal - array_sum($weeklyDeltas));
        $labels = [];
        $data = [];

        foreach ($weeklyDeltas as $weekStart => $delta) {
            $runningTotal = max(0, $runningTotal + $delta);
            $date = date_create($weekStart);
            $labels[] = $date === false ? $weekStart : $date->format('M d');
            $data[] = $runningTotal;
        }

        return $this->lineChart(
            'Inventory',
            $labels,
            $data,
            ['plugins' => ['legend' => ['display' => false]], 'scales' => [
                'y' => ['beginAtZero' => true, 'grid' => ['borderDash' => [4, 4], 'color' => '#f0f0f0'], 'border' => ['display' => false], 'ticks' => ['color' => '#6c757d']],
                'x' => ['grid' => ['display' => false], 'border' => ['display' => false], 'ticks' => ['color' => '#6c757d']],
            ]],
        );
    }

    /**
     * @param array<string, mixed> $rows
     */
    public function inventoryDoughnut(array $rows): string
    {
        return $this->doughnutChart(
            array_map(static fn (array $row): string => (string) $row['blood_type'], $rows),
            array_map(static fn (array $row): int => (int) $row['units_available'], $rows),
            ['#7f1d1d', '#b91c1c', '#dc2626', '#f97316', '#fb923c', '#fecaca', '#fda4af', '#f9a8d4'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function baseChartOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => ['display' => false],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => ['borderDash' => [4, 4], 'color' => '#f0f0f0'],
                    'border' => ['display' => false],
                    'ticks' => ['color' => '#6c757d'],
                ],
                'x' => [
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => ['color' => '#6c757d'],
                ],
            ],
        ];
    }
}
