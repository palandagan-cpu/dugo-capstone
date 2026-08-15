<?php declare(strict_types=1);

/**
 * @var list<array<string, mixed>> $inventoryRows
 * @var string|null $colClass
 */
$colClass = $colClass ?? 'col-6 col-sm-4 col-xl-3';
?>
<?php foreach ($inventoryRows as $row): ?>
<div class="<?= esc($colClass, 'attr') ?>">
    <div class="card border border-light-subtle rounded-3 h-100 bg-white shadow-sm">
        <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="blood-type-icon <?= esc((string) $row['status_class'], 'attr') ?>">
                    <i class="fa-solid fa-droplet"></i>
                </div>
                <span class="status-badge <?= esc((string) $row['status_class'], 'attr') ?>"><?= esc((string) $row['status']) ?></span>
            </div>
            <h4 class="fw-bold mb-0 text-dark"><?= esc((string) $row['units_available']) ?></h4>
            <div class="text-secondary small mb-2">units of <span class="fw-bold text-dark"><?= esc((string) $row['blood_type']) ?></span></div>
            <div class="progress progress-dugo progress-sm">
                <div class="progress-bar progress-bar-dugo <?= esc((string) $row['status_class'], 'attr') ?>" role="progressbar" style="width: <?= esc((string) $row['capacity_percent']) ?>%;" aria-valuenow="<?= esc((string) $row['capacity_percent']) ?>" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>

<?php if ($inventoryRows === []): ?>
<div class="col-12">
    <div class="text-center text-secondary py-4 small">No inventory rows are available yet.</div>
</div>
<?php endif; ?>
