<?php declare(strict_types=1) ?>
<?= $this->extend($layout ?? "layouts/Admin") ?>

<?= $this->section("content") ?>
<?php
$statusLabels = is_array($statusLabels ?? null) ? $statusLabels : [];
$userLabels = is_array($userLabels ?? null) ? $userLabels : [];
$basePath = (string) ($basePath ?? "/admin/recipients");
$approvedQueue = is_array($approvedQueue ?? null) ? $approvedQueue : [];
$history = is_array($history ?? null) ? $history : [];
$approvedPager = is_array($approvedPager ?? null) ? $approvedPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$historyPager = is_array($historyPager ?? null) ? $historyPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$approvedFilters = is_array($approvedFilters ?? null) ? $approvedFilters : [];
$historyFilters = is_array($historyFilters ?? null) ? $historyFilters : [];
$approvedCount = (int) ($approvedCount ?? 0);
$historyCount = (int) ($historyCount ?? 0);

$statusClasses = [
    'pending' => 'status-low',
    'under_review' => 'status-low',
    'approved' => 'status-ok',
    'fulfilled' => 'status-ok',
    'rejected' => 'status-critical',
    'cancelled' => 'status-critical',
    'insufficient_stock' => 'status-critical',
];

$formatDate = static fn (?string $value, string $format = 'M d, Y h:i A'): string => format_date($value, $format, 'Not set');
$releaseLabel = static fn (?string $value): string => (string) $value === 'delivery'
    ? 'For delivery'
    : 'Ready for pickup';

$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($basePath, $queryParams): string {
    $query = array_merge($queryParams, $overrides);
    foreach ($query as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        }
    }
    $qs = http_build_query($query);
    return base_url(trim($basePath, '/')) . ($qs === '' ? '' : '?' . $qs);
};

$hiddenQueryInputs = static function (string $excludePrefix) use ($queryParams): string {
    $html = '';
    foreach ($queryParams as $key => $value) {
        if (! is_scalar($value) || str_starts_with((string) $key, $excludePrefix)) {
            continue;
        }
        $html .= '<input type="hidden" name="' . esc((string) $key, 'attr') . '" value="' . esc((string) $value, 'attr') . '">';
    }
    return $html;
};

$hasFilters = static function (array $filters): bool {
    foreach (['search', 'blood_type', 'date_from', 'date_to'] as $key) {
        if (($filters[$key] ?? '') !== '') {
            return true;
        }
    }
    return false;
};
?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Recipient requests</h2>
    <p class="text-secondary mb-0">Track and respond to active hospital and patient blood requests.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
            <div class="stat-content">
                <span class="stat-label">Pending review</span>
                <span class="stat-value"><?= esc((string) $pendingCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon"><i class="fa-solid fa-circle-check"></i></div>
            <div class="stat-content">
                <span class="stat-label">Approved queue</span>
                <span class="stat-value"><?= esc((string) $approvedCount) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon stat-icon-secondary"><i class="fa-solid fa-clock"></i></div>
            <div class="stat-content">
                <span class="stat-label">Completed</span>
                <span class="stat-value"><?= esc((string) $historyCount) ?></span>
            </div>
        </div>
    </div>
</div>

<?php if ($pendingCount === 0 && $approvedCount === 0 && $historyCount === 0): ?>
<div class="card border border-light-subtle shadow-sm rounded-4 bg-white mb-4">
    <div class="card-body p-5 text-center">
        <div class="icon-shape icon-lg bg-gradient-light shadow-sm text-secondary mb-3 rounded-circle mx-auto">
            <i class="fa-regular fa-clone fs-3"></i>
        </div>
        <h5 class="fw-bold text-dark">No recipient requests yet</h5>
        <p class="text-secondary mb-0">Hospital blood requests will appear here once a requester submits the form.</p>
    </div>
</div>
<?php endif; ?>

<?php
// ================================================================
// TWO-COLUMN STICKY LAYOUT
// Left  (col-xl-7): Pending Review — paginated list
// Right (col-xl-5): Approved Queue — sticky sidebar, always visible
// ================================================================
?>
<div class="row g-4 align-items-start mb-4">

    <?php /* ── LEFT: Pending Review ────────────────────────────────── */ ?>
    <div class="col-12 col-xl-7">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Pending Review</h5>
                        <p class="text-secondary small mb-0">Hospital blood requests awaiting your review. Approve to add to the fulfillment queue.</p>
                    </div>
                    <span class="badge bg-light text-secondary border border-light-subtle fw-semibold">
                        <?= esc((string) $pendingCount) ?> total
                    </span>
                </div>
            </div>

            <?php if ($pendingReviews === []): ?>
            <div class="card-body p-4 text-center">
                <div class="text-secondary mb-2"><i class="fa-regular fa-circle-check fs-4"></i></div>
                <p class="text-secondary small mb-0">No pending requests to review.</p>
            </div>
            <?php else: ?>
            <div class="max-h-600 overflow-y-auto overflow-x-hidden">
                <div class="row g-3 p-4 requests-list">
                    <?php foreach ($pendingReviews as $request): ?>
                        <?php
                        $requestId = (int) ($request['id'] ?? 0);
                        $status = (string) ($request['status'] ?? 'pending');
                        $statusLabel = (string) ($statusLabels[$status] ?? format_label($status));
                        $stock = (int) ($request['current_stock'] ?? 0);
                        $units = (int) ($request['units_needed'] ?? 0);
                        $modalId = 'recipientReviewModal' . $requestId;
                        ?>
                        <div class="col-12 col-md-6">
                            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm p-4 h-100 d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="text-secondary small fw-bold"><?= esc((string) ($request['request_code'] ?? 'REQ')) ?></div>
                                    <span class="status-badge <?= esc($statusClasses[$status] ?? 'status-low', 'attr') ?>" data-status-badge-for="<?= $requestId ?>"><?= esc($statusLabel) ?></span>
                                </div>

                                <div class="mb-3">
                                    <h3 class="h5 fw-bold text-dark mb-1"><?= esc((string) ($request['patient_name'] ?? 'Unknown patient')) ?></h3>
                                    <div class="text-secondary small"><?= esc((string) ($request['physician'] ?? 'Physician pending')) ?></div>
                                    <div class="text-muted text-xs mt-1">
                                        <i class="fa-solid fa-truck-medical me-1"></i><?= esc($releaseLabel((string) ($request['release_method'] ?? 'pickup'))) ?>
                                    </div>
                                </div>

                                <div class="row g-2 mb-3">
                                    <div class="col-4">
                                        <div class="border border-light-subtle rounded-3 p-2 d-flex flex-column align-items-center justify-content-center bg-white h-100">
                                            <span class="text-secondary small mb-1">Type</span>
                                            <span class="fw-bold text-primary"><?= esc((string) ($request['blood_type'] ?? '')) ?></span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border border-light-subtle rounded-3 p-2 d-flex flex-column align-items-center justify-content-center bg-white h-100">
                                            <span class="text-secondary small mb-1">Units</span>
                                            <span class="fw-bold text-dark"><?= esc((string) $units) ?></span>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="border border-light-subtle rounded-3 p-2 d-flex flex-column align-items-center justify-content-center bg-white h-100">
                                            <span class="text-secondary small mb-1">Stock</span>
                                            <span class="fw-bold <?= $stock >= $units ? 'text-success' : 'text-danger' ?>"><?= esc((string) $stock) ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3 text-secondary small flex-grow-1">
                                    <?= esc(mb_strimwidth((string) ($request['diagnosis'] ?? 'Diagnosis pending'), 0, 120, '…')) ?>
                                </div>

                                <div class="d-flex gap-2 mt-auto pt-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-2 px-2 d-flex align-items-center justify-content-center gap-2 flex-grow-1 fw-semibold js-review-request" data-modal-target="#<?= esc($modalId, 'attr') ?>" data-request-code="<?= esc((string) ($request['request_code'] ?? 'request'), 'attr') ?>" data-review-url="<?= esc(base_url(trim($basePath, '/') . '/' . $requestId . '/review'), 'attr') ?>">
                                        <i class="fa-regular fa-file-lines"></i> Review
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc((string) $pendingPager['showing']) ?> of <?= esc((string) $pendingPager['total']) ?></span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $pendingPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['pending_page' => (int) $pendingPager['page'] - 1]), 'attr') ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc((string) $pendingPager['page']) ?> of <?= esc((string) $pendingPager['totalPages']) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $pendingPager['page'] >= (int) $pendingPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['pending_page' => (int) $pendingPager['page'] + 1]), 'attr') ?>">Next</a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php /* ── RIGHT: Approved Queue (sticky) ─────────────────────── */ ?>
    <div class="col-12 col-xl-5">
        <div>
            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                        <div>
                            <h5 class="fw-bold text-dark mb-1">Approved Queue</h5>
                            <p class="text-secondary small mb-0">Requests awaiting fulfillment. Fulfillment deducts inventory.</p>
                        </div>
                    </div>
                    <form method="get" action="<?= esc(base_url(trim($basePath, '/')), 'attr') ?>" class="w-100">
                        <?= $hiddenQueryInputs('approved_') ?>
                        <input type="hidden" name="approved_page" value="1">
                        <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center">
                            <div class="input-group input-group-sm flex-grow-1 max-w-320">
                                <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                                <input type="search" name="approved_search" value="<?= esc((string) ($approvedFilters['search'] ?? ''), 'attr') ?>" class="form-control" placeholder="Search code, patient, or physician">
                            </div>
                            <button class="btn btn-sm btn-outline-secondary px-3 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#approvedFiltersCollapse" aria-expanded="false" aria-controls="approvedFiltersCollapse">
                                <i class="fa-solid fa-sliders me-1"></i> Filters
                            </button>
                            <button class="btn btn-sm btn-danger px-3 fw-semibold" type="submit">Apply</button>
                        </div>
                        <div class="collapse <?= $hasFilters($approvedFilters) ? 'show' : '' ?>" id="approvedFiltersCollapse">
                            <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-6">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">Blood</label>
                                        <select name="approved_blood_type" class="form-select form-select-sm">
                                            <option value="">All</option>
                                            <?php foreach (blood_types() as $bt): ?>
                                                <option value="<?= esc($bt, 'attr') ?>" <?= (string) ($approvedFilters['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= esc($bt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                        <select name="approved_sort" class="form-select form-select-sm">
                                            <option value="oldest" <?= (string) ($approvedFilters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
                                            <option value="newest" <?= (string) ($approvedFilters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest first</option>
                                        </select>
                                    </div>
                                    <div class="col-12 d-flex gap-2">
                                        <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold">Apply filters</button>
                                        <a href="<?= esc(base_url(trim($basePath, '/')), 'attr') ?>" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">Clear</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="max-h-600 overflow-y-auto">
                    <div class="list-group list-group-flush">
                        <?php foreach ($approvedQueue as $req): ?>
                            <?php
                            $requestId = (int) ($req['id'] ?? 0);
                            $stock = (int) ($req['current_stock'] ?? 0);
                            $units = (int) ($req['units_needed'] ?? 0);
                            ?>
                            <div class="list-group-item px-4 py-3 border-0 border-bottom border-light-subtle bg-transparent">
                                <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
                                    <div>
                                        <div class="fw-bold text-dark"><?= esc((string) ($req['patient_name'] ?? 'Unknown patient')) ?></div>
                                        <div class="text-secondary small"><?= esc((string) ($req['request_code'] ?? '')) ?> &middot; <?= esc((string) ($req['physician'] ?? '')) ?></div>
                                        <div class="text-muted text-xs">Reviewed by <?= esc($userLabels[$req['reviewed_by'] ?? null] ?? 'Unassigned') ?> &middot; <?= esc($formatDate((string) ($req['status_updated_at'] ?? $req['reviewed_at'] ?? ''))) ?></div>
                                        <div class="text-muted text-xs mt-1"><i class="fa-solid fa-truck-medical me-1"></i><?= esc($releaseLabel((string) ($req['release_method'] ?? 'pickup'))) ?></div>
                                    </div>
                                    <div class="text-end">
                                        <span class="status-badge status-ok">APPROVED</span>
                                        <div class="fw-bold text-dark small mt-2"><?= esc((string) ($req['blood_type'] ?? '')) ?> &middot; <?= esc((string) $units) ?> unit<?= $units === 1 ? '' : 's' ?></div>
                                        <div class="<?= $stock >= $units ? 'text-success' : 'text-danger' ?> small fw-semibold">Stock: <?= esc((string) $stock) ?></div>
                                    </div>
                                </div>
                                <?php if ((string) ($req['remarks'] ?? '') !== ''): ?>
                                    <div class="text-secondary small bg-light rounded p-2 mb-2"><?= esc((string) $req['remarks']) ?></div>
                                <?php endif; ?>
                                <div class="text-end mt-2">
                                    <button class="btn btn-sm btn-outline-secondary fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#fulfill-<?= esc((string) $requestId, 'attr') ?>">
                                        <i class="fa-solid fa-truck-arrow-right me-1"></i> Fulfill
                                    </button>
                                </div>
                                <div class="collapse" id="fulfill-<?= esc((string) $requestId, 'attr') ?>">
                                    <div class="bg-light border border-light-subtle rounded-3 p-3 mt-3">
                                        <form action="<?= esc(base_url(trim($basePath, '/') . '/' . $requestId . '/fulfill'), 'attr') ?>" method="post" class="row g-2 align-items-end" data-confirm="true" data-confirm-title="Fulfill this request?" data-confirm-text="This will deduct <?= esc((string) $units, 'attr') ?> unit(s) of <?= esc((string) ($req['blood_type'] ?? ''), 'attr') ?> from inventory." data-confirm-icon="warning" data-confirm-button="Fulfill request">
                                            <?= csrf_field() ?>
                                            <div class="col-12"><label class="form-label text-muted text-xs fw-semibold mb-1">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm" maxlength="1000" placeholder="Optional note for fulfillment"></div>
                                            <div class="col-12"><button type="submit" class="btn btn-sm btn-success w-100 fw-semibold"><i class="fa-solid fa-check me-1"></i> Confirm Fulfill</button></div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($approvedQueue === []): ?>
                            <div class="text-center text-secondary py-5 bg-white small">No approved requests awaiting fulfillment.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                    <span class="text-muted small">Showing <?= esc((string) $approvedPager['showing']) ?> of <?= esc((string) $approvedPager['total']) ?></span>
                    <div class="d-flex align-items-center gap-3">
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $approvedPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['approved_page' => (int) $approvedPager['page'] - 1]), 'attr') ?>">Prev</a>
                        <span class="text-muted small">Page <?= esc((string) $approvedPager['page']) ?> of <?= esc((string) $approvedPager['totalPages']) ?></span>
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $approvedPager['page'] >= (int) $approvedPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['approved_page' => (int) $approvedPager['page'] + 1]), 'attr') ?>">Next</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php
// ================================================================
// HISTORY — Full-width section below the two-column layout
// ================================================================
?>
<div class="row g-4">
    <div class="col-12">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">History</h5>
                        <p class="text-secondary small mb-0">Completed, rejected, cancelled, and insufficient stock requests.</p>
                    </div>
                </div>
                <form method="get" action="<?= esc(base_url(trim($basePath, '/')), 'attr') ?>" class="w-100">
                    <?= $hiddenQueryInputs('history_') ?>
                    <input type="hidden" name="history_page" value="1">
                    <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center">
                        <div class="input-group input-group-sm flex-grow-1 max-w-320">
                            <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                            <input type="search" name="history_search" value="<?= esc((string) ($historyFilters['search'] ?? ''), 'attr') ?>" class="form-control" placeholder="Search code, patient, or physician">
                        </div>
                        <button class="btn btn-sm btn-outline-secondary px-3 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#historyFiltersCollapse" aria-expanded="false" aria-controls="historyFiltersCollapse">
                            <i class="fa-solid fa-sliders me-1"></i> Filters
                        </button>
                        <button class="btn btn-sm btn-danger px-3 fw-semibold" type="submit">Apply</button>
                    </div>
                    <div class="collapse <?= $hasFilters($historyFilters) ? 'show' : '' ?>" id="historyFiltersCollapse">
                        <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Status</label>
                                    <select name="history_status" class="form-select form-select-sm">
                                        <option value="">All</option>
                                        <?php foreach (['fulfilled' => 'Fulfilled', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'insufficient_stock' => 'Insufficient stock'] as $val => $lbl): ?>
                                            <option value="<?= esc($val, 'attr') ?>" <?= (string) ($historyFilters['status'] ?? '') === $val ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Blood</label>
                                    <select name="history_blood_type" class="form-select form-select-sm">
                                        <option value="">All</option>
                                        <?php foreach (blood_types() as $bt): ?>
                                            <option value="<?= esc($bt, 'attr') ?>" <?= (string) ($historyFilters['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= esc($bt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                    <select name="history_sort" class="form-select form-select-sm">
                                        <option value="newest" <?= (string) ($historyFilters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Newest</option>
                                        <option value="oldest" <?= (string) ($historyFilters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Oldest</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">From</label>
                                    <input type="date" name="history_date_from" value="<?= esc((string) ($historyFilters['date_from'] ?? ''), 'attr') ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">To</label>
                                    <input type="date" name="history_date_to" value="<?= esc((string) ($historyFilters['date_to'] ?? ''), 'attr') ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold">Apply filters</button>
                                    <a href="<?= esc(base_url(trim($basePath, '/')), 'attr') ?>" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-responsive max-h-600 overflow-y-auto">
                <table class="table align-middle mb-0 min-w-900">
                    <thead>
                        <tr class="bg-light text-muted text-xxs text-uppercase letter-wider">
                            <th class="px-4 py-2.5">Code</th>
                            <th class="px-3 py-2.5">Patient</th>
                            <th class="px-3 py-2.5">Blood</th>
                            <th class="px-3 py-2.5">Units</th>
                            <th class="px-3 py-2.5">Release</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">Changed by</th>
                            <th class="px-3 py-2.5">Changed at</th>
                            <th class="px-3 py-2.5">Fulfilled by</th>
                            <th class="px-3 py-2.5">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $req): ?>
                            <?php
                            $status = (string) ($req['status'] ?? '');
                            $statusLabel = (string) ($statusLabels[$status] ?? format_label($status));
                            $remarks = (string) ($req['remarks'] ?? '');
                            ?>
                            <tr>
                                <td class="px-4 py-3 fw-bold text-dark small"><?= esc((string) ($req['request_code'] ?? '')) ?></td>
                                <td class="px-3 py-3">
                                    <div class="fw-bold text-dark small"><?= esc((string) ($req['patient_name'] ?? '')) ?></div>
                                    <div class="text-muted text-xs"><?= esc((string) ($req['physician'] ?? '')) ?></div>
                                </td>
                                <td class="px-3 py-3"><span class="badge-soft badge-soft-secondary"><?= esc((string) ($req['blood_type'] ?? '')) ?></span></td>
                                <td class="px-3 py-3 fw-bold text-dark"><?= (int) ($req['units_needed'] ?? 0) ?></td>
                                <td class="px-3 py-3 text-secondary small"><?= esc($releaseLabel((string) ($req['release_method'] ?? 'pickup'))) ?></td>
                                <td class="px-3 py-3"><span class="status-badge <?= esc($statusClasses[$status] ?? 'status-low', 'attr') ?>"><?= esc($statusLabel) ?></span></td>
                                <td class="px-3 py-3 text-secondary small"><?= esc($userLabels[$req['status_updated_by'] ?? null] ?? 'Unassigned') ?></td>
                                <td class="px-3 py-3 text-muted small"><?= esc($formatDate((string) ($req['status_updated_at'] ?? ''))) ?></td>
                                <td class="px-3 py-3 text-secondary small">
                                    <?php if (! empty($req['fulfilled_by'])): ?>
                                        <?= esc($userLabels[$req['fulfilled_by']] ?? 'Unassigned') ?>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-3 text-secondary small" title="<?= esc($remarks, 'attr') ?>"><?= esc(mb_strimwidth($remarks, 0, 60, '…')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($history === []): ?>
                            <tr><td colspan="10" class="text-center py-5 text-secondary small">No completed requests yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc((string) $historyPager['showing']) ?> of <?= esc((string) $historyPager['total']) ?></span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $historyPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['history_page' => (int) $historyPager['page'] - 1]), 'attr') ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc((string) $historyPager['page']) ?> of <?= esc((string) $historyPager['totalPages']) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $historyPager['page'] >= (int) $historyPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['history_page' => (int) $historyPager['page'] + 1]), 'attr') ?>">Next</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php foreach ($pendingReviews as $request): ?>
    <?php
    $requestId = (int) ($request['id'] ?? 0);
    $status = (string) ($request['status'] ?? 'pending');
    $statusLabel = (string) ($statusLabels[$status] ?? format_label($status));
    $canApprove = in_array($status, ['pending', 'under_review', 'insufficient_stock'], true);
    $canFulfill = $status === 'approved';
    $canClose = in_array($status, ['pending', 'under_review', 'approved', 'insufficient_stock'], true);
    $stock = (int) ($request['current_stock'] ?? 0);
    $units = (int) ($request['units_needed'] ?? 0);
    $modalId = 'recipientReviewModal' . $requestId;
    $remarksId = 'recipientRemarks' . $requestId;
    ?>
    <div class="modal fade" id="<?= esc($modalId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc($modalId, 'attr') ?>Label" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-light-subtle px-4 py-3">
                    <div>
                        <div class="text-secondary small fw-bold mb-1"><?= esc((string) ($request['request_code'] ?? 'REQ')) ?></div>
                        <h2 class="modal-title h5 fw-bold text-dark mb-0" id="<?= esc($modalId, 'attr') ?>Label">Review recipient request</h2>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="status-badge <?= esc($statusClasses[$status] ?? 'status-low', 'attr') ?>" data-modal-status-for="<?= $requestId ?>"><?= esc($statusLabel) ?></span>
                        <span class="fw-bold text-dark h5 mb-0"><?= esc((string) ($request['patient_name'] ?? 'Unknown patient')) ?></span>
                    </div>

                    <div class="row g-3 mb-4 small">
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Requester</div>
                            <div class="text-dark"><?= esc((string) ($request['requester_name'] ?? '')) ?></div>
                            <div class="text-muted"><?= esc((string) ($request['requester_email'] ?? '')) ?></div>
                            <div class="text-muted"><?= esc((string) ($request['requester_phone'] ?? '')) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Patient details</div>
                            <div class="text-dark">Age <?= esc((string) ($request['patient_age'] ?? '')) ?> &middot; <?= esc(ucfirst((string) ($request['patient_sex'] ?? ''))) ?></div>
                            <div class="text-dark">Blood type: <strong><?= esc((string) ($request['blood_type'] ?? '')) ?></strong></div>
                            <div class="text-muted">Component: <?= esc((string) ($request['blood_component'] ?? '')) ?></div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4 small">
                            <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Units needed</div>
                            <div class="fw-bold text-dark h5 mb-0"><?= esc((string) $units) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Current stock</div>
                            <div class="fw-bold <?= $stock >= $units ? 'text-success' : 'text-danger' ?> h5 mb-0"><?= esc((string) $stock) ?></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="text-secondary small fw-semibold mb-1">Diagnosis / transfusion indication</div>
                        <p class="text-dark small mb-0"><?= esc((string) ($request['diagnosis'] ?? '')) ?></p>
                    </div>

                    <div class="row g-3 mb-4 small">
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Physician</div>
                            <div class="text-dark"><?= esc((string) ($request['physician'] ?? '')) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Requester address</div>
                            <div class="text-dark"><?= esc((string) ($request['requester_address'] ?? '')) ?></div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-secondary fw-semibold mb-1">Release method</div>
                            <div class="text-dark"><?= esc($releaseLabel((string) ($request['release_method'] ?? 'pickup'))) ?></div>
                        </div>
                    </div>

                    <?php if ((string) ($request['hospital_request_form_path'] ?? '') !== ''): ?>
                    <a href="<?= esc(base_url(trim($basePath, '/') . '/documents/' . $requestId), 'attr') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary fw-semibold mb-4">
                        <i class="fa-regular fa-file-lines me-1"></i> View hospital form
                    </a>
                    <?php endif; ?>

                    <?php if ($status !== 'fulfilled' && $status !== 'rejected' && $status !== 'cancelled'): ?>
                        <label for="<?= esc($remarksId, 'attr') ?>" class="form-label text-secondary small fw-semibold mb-1">Remarks</label>
                        <textarea id="<?= esc($remarksId, 'attr') ?>" form="recipientStatusForm<?= $requestId ?>" name="remarks" class="form-control form-control-sm js-recipient-remarks" rows="3" maxlength="1000" placeholder="Optional note for review or requester notification"><?= esc((string) ($request['remarks'] ?? '')) ?></textarea>
                    <?php elseif ((string) ($request['remarks'] ?? '') !== ''): ?>
                        <div class="alert alert-light border rounded-3 py-2 px-3 small mb-0">
                            <strong>Remarks:</strong> <?= esc((string) $request['remarks']) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="modal-footer border-light-subtle px-4 py-3 justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" data-bs-dismiss="modal">Close</button>

                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                        <?php if ($status !== 'fulfilled' && $status !== 'rejected' && $status !== 'cancelled'): ?>
                            <form id="recipientStatusForm<?= $requestId ?>" action="<?= esc(base_url(trim($basePath, '/') . '/' . $requestId . '/status'), 'attr') ?>" method="post" class="d-flex flex-wrap gap-2 justify-content-end" data-confirm="true" data-confirm-title="Update recipient request?" data-confirm-text="The requester may receive an email notification after this status change." data-confirm-icon="question" data-confirm-button="Update status">
                                <?= csrf_field() ?>
                                <?php if ($canApprove): ?>
                                    <button type="submit" name="status" value="approved" class="btn btn-sm btn-danger fw-bold" data-confirm-title="Approve this request?" data-confirm-text="Approval does not deduct inventory. Fulfillment is a separate action." data-confirm-button="Approve">Approve</button>
                                <?php endif; ?>
                                <?php if ($canClose): ?>
                                    <button type="submit" name="status" value="insufficient_stock" class="btn btn-sm btn-outline-warning fw-semibold" data-confirm-title="Mark insufficient stock?" data-confirm-text="No inventory will be deducted." data-confirm-button="Mark insufficient">Insufficient stock</button>
                                    <button type="submit" name="status" value="rejected" class="btn btn-sm btn-outline-danger fw-semibold" data-confirm-title="Reject this request?" data-confirm-text="No inventory will be deducted." data-confirm-button="Reject">Reject</button>
                                    <button type="submit" name="status" value="cancelled" class="btn btn-sm btn-outline-secondary fw-semibold" data-confirm-title="Cancel this request?" data-confirm-text="No inventory will be deducted." data-confirm-button="Cancel request">Cancel request</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf = {
        name: '<?= esc(csrf_token(), 'js') ?>',
        hash: '<?= esc(csrf_hash(), 'js') ?>',
    };
    var statusClasses = ['status-low', 'status-ok', 'status-critical'];

    function refreshCsrfInputs(previousName) {
        document.querySelectorAll('input[type="hidden"]').forEach(function (input) {
            if (input.name === previousName || input.name === csrf.name) {
                input.name = csrf.name;
                input.value = csrf.hash;
            }
        });
    }

    function applyStatus(requestId, status, label) {
        var className = status === 'approved' || status === 'fulfilled' ? 'status-ok' : (status === 'pending' || status === 'under_review' ? 'status-low' : 'status-critical');

        document.querySelectorAll('[data-status-badge-for="' + requestId + '"], [data-modal-status-for="' + requestId + '"]').forEach(function (badge) {
            badge.textContent = label;
            statusClasses.forEach(function (sc) {
                badge.classList.remove(sc);
            });
            badge.classList.add(className);
        });
    }

    async function openReview(button, modalElement) {
        var reviewUrl = button.getAttribute('data-review-url');

        if (!reviewUrl) {
            window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
            return;
        }

        var formData = new FormData();

        if (csrf.name && csrf.hash) {
            formData.append(csrf.name, csrf.hash);
        }

        button.disabled = true;

        try {
            var response = await fetch(reviewUrl, {
                method: 'POST',
                body: formData,
                headers: csrf.hash ? { 'X-CSRF-TOKEN': csrf.hash } : {},
            });
            var payload = await response.json();

            if (payload.csrf) {
                var previousName = csrf.name;
                csrf.name = payload.csrf.name || csrf.name;
                csrf.hash = payload.csrf.hash || csrf.hash;
                refreshCsrfInputs(previousName);
            }

            if (!response.ok || !payload.ok) {
                throw new Error(payload.message || 'We could not open this request for review.');
            }

            if (payload.status && payload.status_label) {
                var requestId = modalElement.id.replace('recipientReviewModal', '');
                applyStatus(requestId, payload.status, payload.status_label);
            }

            window.bootstrap.Modal.getOrCreateInstance(modalElement).show();
        } catch (error) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Review was not opened',
                    text: error instanceof Error ? error.message : 'Please try again.',
                    icon: 'error',
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'rounded-4 shadow-sm border',
                        confirmButton: 'btn btn-danger px-4 fw-bold',
                    },
                    buttonsStyling: false,
                });
                return;
            }

            window.alert(error instanceof Error ? error.message : 'Please try again.');
        } finally {
            button.disabled = false;
        }
    }

    document.querySelectorAll('.js-review-request').forEach(function (button) {
        button.addEventListener('click', function () {
            var modalSelector = button.getAttribute('data-modal-target');
            var modalElement = modalSelector ? document.querySelector(modalSelector) : null;

            if (!modalElement || !window.bootstrap) {
                return;
            }

            openReview(button, modalElement);
        });
    });

    document.querySelectorAll('.modal').forEach(function (modal) {
        modal.addEventListener('submit', function (event) {
            var form = event.target;

            if (!(form instanceof HTMLFormElement)) {
                return;
            }

            var remarks = modal.querySelector('.js-recipient-remarks');
            var fulfillRemarks = form.querySelector('.js-fulfill-remarks');

            if (remarks instanceof HTMLTextAreaElement && fulfillRemarks instanceof HTMLInputElement) {
                fulfillRemarks.value = remarks.value;
            }
        });
    });
});
</script>
<?= $this->endSection() ?>
