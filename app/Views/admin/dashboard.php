<?php declare(strict_types=1);

$totalDonors = (int) ($totalDonors ?? 0);
$newDonorsThisWeek = (int) ($newDonorsThisWeek ?? 0);
$totalRequests = (int) ($totalRequests ?? 0);
$pendingRequests = (int) ($pendingRequests ?? 0);
$inventoryRows = is_array($inventoryRows ?? null) ? $inventoryRows : [];
$inventoryTotal = (int) ($inventoryTotal ?? 0);
$inventoryCapacity = (int) ($inventoryCapacity ?? 140);
$capacityPercent = (int) ($capacityPercent ?? inventory_capacity_percent($inventoryTotal, $inventoryCapacity));
$activeEvents = (int) ($activeEvents ?? 0);
$nextEventLabel = (string) ($nextEventLabel ?? 'No upcoming events');
$inventoryBarChartJson = (string) ($inventoryBarChartJson ?? '{}');
$inventoryTrendChartJson = (string) ($inventoryTrendChartJson ?? '{}');
$activityItems = is_array($activityItems ?? null) ? $activityItems : [];

$timeAgo = static function (?string $value): string {
    if ($value === null || $value === '') {
        return 'Time pending';
    }

    $timestamp = strtotime($value);

    if ($timestamp === false) {
        return 'Time pending';
    }

    $seconds = max(0, time() - $timestamp);

    if ($seconds < 60) {
        return 'Just now';
    }

    $minutes = intdiv($seconds, 60);

    if ($minutes < 60) {
        return $minutes . 'm ago';
    }

    $hours = intdiv($minutes, 60);

    if ($hours < 24) {
        return $hours . 'h ago';
    }

    $days = intdiv($hours, 24);

    return $days . 'd ago';
};
?>
<?= $this->extend('layouts/Admin') ?>

<?= $this->section('content') ?>
<div class="d-flex justify-content-between align-items-end mb-3">
    <div>
        <h2 class="h3 fw-bold text-dark mb-1">Operations overview</h2>
        <p class="text-secondary mb-0 small">Real-time pulse of the Camarines Sur Chapter.</p>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-solid fa-user-group"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total donors</span>
                <span class="stat-value"><?= esc((string) $totalDonors) ?></span>
                <span class="text-success small fw-semibold mt-1">
                    <i class="fa-solid fa-arrow-trend-up me-1"></i><?= esc((string) $newDonorsThisWeek) ?> this week
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-stat">
            <div class="stat-icon stat-icon-secondary">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Blood requests</span>
                <span class="stat-value"><?= esc((string) $totalRequests) ?></span>
                <span class="text-success small fw-semibold mt-1">
                    <i class="fa-solid fa-arrow-trend-up me-1"></i><?= esc((string) $pendingRequests) ?> pending
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-solid fa-droplet"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Bags in stock</span>
                <span class="stat-value"><?= esc((string) $inventoryTotal) ?>/<?= esc((string) $inventoryCapacity) ?></span>
                <span class="text-success small fw-semibold mt-1">
                    <i class="fa-solid fa-arrow-trend-up me-1"></i><?= esc((string) $capacityPercent) ?>% capacity
                </span>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-regular fa-calendar"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Active events</span>
                <span class="stat-value"><?= esc((string) $activeEvents) ?></span>
                <span class="text-success small fw-semibold mt-1">
                    <i class="fa-solid fa-arrow-trend-up me-1"></i><?= esc($nextEventLabel) ?>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-12 col-lg-8">
        <div class="card border border-light-subtle rounded-4 mb-3 bg-white shadow-sm">
            <div class="card-body p-3">
                <h6 class="fw-bold text-dark mb-2.5">Live inventory</h6>
                <div class="row g-2">
                    <?= view('partials/live_inventory_grid', [
                        'inventoryRows' => $inventoryRows,
                        'colClass' => 'col-6 col-sm-6 col-md-4 col-xl-3'
                    ]) ?>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="card border border-light-subtle rounded-4 bg-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-2.5">Inventory by blood type</h6>
                        <div class="h-210">
                            <canvas id="inventoryBarChart" data-chart="<?= esc($inventoryBarChartJson, 'attr') ?>"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card border border-light-subtle rounded-4 bg-white shadow-sm h-100">
                    <div class="card-body p-3">
                        <h6 class="fw-bold text-dark mb-2.5">Inventory trend (last 12 weeks)</h6>
                        <div class="h-210">
                            <canvas id="inventoryTrendChart" data-chart="<?= esc($inventoryTrendChartJson, 'attr') ?>"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm mb-3">
            <div class="card-body p-3">
                <div class="dashboard-section-title mb-2">Total inventory</div>
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <div class="d-flex align-items-baseline gap-1">
                        <span class="fs-3 fw-bold lh-1 text-dark"><?= esc((string) $inventoryTotal) ?></span>
                        <span class="text-muted small">/ <?= esc((string) $inventoryCapacity) ?> bags</span>
                    </div>
                    <div class="fw-bold text-primary fs-5"><?= esc((string) $capacityPercent) ?>%</div>
                </div>
                <div class="progress progress-dugo mt-1">
                    <div class="progress-bar" role="progressbar" style="width: <?= esc((string) $capacityPercent) ?>%;" aria-valuenow="<?= esc((string) $capacityPercent) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>

        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body p-3">
                <div class="dashboard-section-title mb-3">Activity log</div>
                <div class="timeline ms-1">
                    <?php foreach ($activityItems as $index => $item): ?>
                        <div class="timeline-item <?= $index === count($activityItems) - 1 ? 'pb-0 border-0 mb-0' : '' ?>">
                            <div class="timeline-title text-sm text-bold"><?= esc((string) $item['title']) ?></div>
                            <div class="timeline-date text-xs text-secondary">
                                <?= esc((string) $item['detail']) ?> &bull; <?= esc($timeAgo($item['created_at'] ?? null)) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($activityItems === []): ?>
                        <div class="text-center text-secondary py-3 small">No inventory activity yet.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(base_url('assets/js/plugins/charts.js'), 'attr') ?>"></script>
<?= $this->endSection() ?>
