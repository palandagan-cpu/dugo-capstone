<?php declare(strict_types=1) ?>
<?php
use App\Support\StatusLabels;

$dateQuery = array_filter($dateFilters, static fn (mixed $value): bool => $value !== '' && $value !== 0);
$resetUrl = current_url() . ($dateQuery === [] ? '' : '?' . http_build_query($dateQuery)) . '#tab-' . $report;
$statusOptions = match ($report) {
    'appointments' => StatusLabels::appointment(),
    'donations' => StatusLabels::donation(),
    'requests' => StatusLabels::recipientRequestFilter(),
    default => [],
};
?>

<form class="report-filters report-filter-panel p-3 mb-3" method="get" action="<?= esc(current_url(), 'attr') ?>#tab-<?= esc($report, 'attr') ?>">
    <input type="hidden" name="date_from" value="<?= esc($dateFilters['date_from']) ?>">
    <input type="hidden" name="date_to" value="<?= esc($dateFilters['date_to']) ?>">

    <div class="row g-3 align-items-end">
        <?php if (in_array($report, ['donors', 'appointments', 'donations', 'inventory', 'requests'], true)): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Blood type</label>
                <select name="<?= esc($report) ?>_blood_type" class="form-select form-select-sm">
                    <option value="">All blood types</option>
                    <?php foreach ($bloodTypes as $bloodType): ?>
                        <option value="<?= esc($bloodType) ?>" <?= $filters['blood_type'] === $bloodType ? 'selected' : '' ?>><?= esc($bloodType) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if (in_array($report, ['appointments', 'donations', 'organizations'], true)): ?>
            <div class="col-6 col-lg-3">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Event</label>
                <select name="<?= esc($report) ?>_event_id" class="form-select form-select-sm">
                    <option value="0">All events</option>
                    <?php foreach ($eventOptions as $event): ?>
                        <option value="<?= esc((string) $event['id']) ?>" <?= (int) $filters['event_id'] === (int) $event['id'] ? 'selected' : '' ?>>
                            <?= esc((string) $event['title']) ?>, <?= esc((string) $event['event_date']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if (in_array($report, ['appointments', 'donations', 'organizations'], true)): ?>
            <div class="col-6 col-lg-3">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Organization</label>
                <select name="<?= esc($report) ?>_organization_id" class="form-select form-select-sm">
                    <option value="0">All organizations</option>
                    <?php foreach ($organizationOptions as $organization): ?>
                        <option value="<?= esc((string) $organization['id']) ?>" <?= (int) $filters['organization_id'] === (int) $organization['id'] ? 'selected' : '' ?>>
                            <?= esc((string) $organization['name']) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if ($statusOptions !== []): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Status</label>
                <?php $statusValue = $report === 'appointments' ? $filters['appointment_status'] : ($report === 'donations' ? $filters['donation_status'] : $filters['request_status']); ?>
                <select name="<?= esc($report) ?>_status" class="form-select form-select-sm">
                    <?php foreach ($statusOptions as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $statusValue === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if (in_array($report, ['donors', 'appointments', 'donations'], true)): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Screening type</label>
                <select name="<?= esc($report) ?>_screening_type" class="form-select form-select-sm">
                    <?php foreach (['' => 'All types', 'whole_blood' => 'Whole blood', 'platelet' => 'Platelet', 'plasma' => 'Plasma'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['screening_type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if ($report === 'donations'): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Source</label>
                <select name="donations_source_type" class="form-select form-select-sm">
                    <?php foreach (['' => 'All sources', 'appointment' => 'Appointment', 'walk_in' => 'Walk-in', 'manual' => 'Manual'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['donation_source_type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Appointment link</label>
                <select name="donations_appointment_link" class="form-select form-select-sm">
                    <?php foreach (['' => 'All donations', 'linked' => 'Appointment-linked only', 'none' => 'No appointment'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['donation_appointment_link'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if ($report === 'inventory'): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Movement</label>
                <select name="inventory_movement_type" class="form-select form-select-sm">
                    <?php foreach (['' => 'All movements', 'donation_available' => 'Donation available', 'request_fulfilled' => 'Request fulfilled', 'disposal' => 'Disposal', 'transfer' => 'Transfer'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['movement_type'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if ($report === 'donors'): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Profile</label>
                <select name="donors_profile_status" class="form-select form-select-sm">
                    <?php foreach (['' => 'All profiles', 'complete' => 'Complete', 'incomplete' => 'Incomplete'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['profile_status'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Access</label>
                <select name="donors_access" class="form-select form-select-sm">
                    <?php foreach (['' => 'All access', 'active' => 'Active', 'inactive' => 'Inactive or banned'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['access'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <?php if ($report === 'requests'): ?>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">Priority</label>
                <select name="requests_priority" class="form-select form-select-sm">
                    <?php foreach (['' => 'All priorities', 'critical' => 'Critical', 'urgent' => 'Urgent', 'stable' => 'Stable'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= $filters['priority'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        <?php endif ?>

        <div class="col-12 col-lg-auto d-flex gap-2">
            <button class="btn btn-sm btn-danger fw-semibold px-3" type="submit">Apply tab filter</button>
            <a class="btn btn-sm btn-outline-secondary fw-semibold px-3" href="<?= esc($resetUrl) ?>">Reset tab</a>
        </div>
    </div>
</form>
