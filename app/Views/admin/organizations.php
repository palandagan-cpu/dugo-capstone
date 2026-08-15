<?php declare(strict_types=1);

$organizationPager = is_array($organizationPager ?? null) ? $organizationPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$organizations = is_array($organizationPager['items'] ?? null) ? $organizationPager['items'] : [];
$organizationFilters = is_array($organizationFilters ?? null) ? $organizationFilters : [];
$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url('admin/organizations') . ($queryString === '' ? '' : '?' . $queryString);
};
$hasFilters = ($organizationFilters['search'] ?? '') !== '' || ($organizationFilters['access'] ?? '') !== '';
?>
<?= $this->extend("layouts/Admin") ?>

<?= $this->section("content") ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Organizations</h2>
        <p class="text-secondary mb-0">Manage partner profiles, event history links, and account access.</p>
    </div>
    <button type="button" class="btn btn-sm btn-danger px-3 py-1.5 d-flex align-items-center gap-2 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createOrgModal">
        <i class="fa-solid fa-plus"></i> New organization
    </button>
</div>

<div class="card border border-light-subtle rounded-4 shadow-sm bg-white mb-3">
    <div class="card-body p-3">
        <form method="get" action="<?= esc(base_url('admin/organizations'), 'attr') ?>">
            <input type="hidden" name="page" value="1">
            <div class="d-flex gap-2 w-100 flex-wrap align-items-center">
                <div class="input-group input-group-sm flex-grow-1 max-w-340">
                    <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                    <input type="search" name="search" value="<?= esc((string) ($organizationFilters['search'] ?? ''), 'attr') ?>" class="form-control" placeholder="Search organization, code, email...">
                </div>
                <select name="access" class="form-select form-select-sm max-w-140">
                    <option value="">All access</option>
                    <option value="active" <?= (string) ($organizationFilters['access'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= (string) ($organizationFilters['access'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <select name="sort" class="form-select form-select-sm max-w-170">
                    <option value="created_desc" <?= (string) ($organizationFilters['sort'] ?? '') === 'created_desc' ? 'selected' : '' ?>>Newest</option>
                    <option value="created_asc" <?= (string) ($organizationFilters['sort'] ?? '') === 'created_asc' ? 'selected' : '' ?>>Oldest</option>
                    <option value="name_asc" <?= (string) ($organizationFilters['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                    <option value="name_desc" <?= (string) ($organizationFilters['sort'] ?? '') === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                    <option value="events_desc" <?= (string) ($organizationFilters['sort'] ?? '') === 'events_desc' ? 'selected' : '' ?>>Most events</option>
                    <option value="events_asc" <?= (string) ($organizationFilters['sort'] ?? '') === 'events_asc' ? 'selected' : '' ?>>Fewest events</option>
                </select>
                <button class="btn btn-sm btn-danger fw-semibold px-3">Apply</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= esc(base_url('admin/organizations'), 'attr') ?>" class="btn btn-sm btn-outline-secondary fw-semibold px-3">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($organizations as $organization): ?>
        <?php $organizationId = (int) $organization['id']; ?>
        <?php $isSuspended = (string) ($organization['status'] ?? '') === 'banned' || (int) ($organization['active'] ?? 0) === 0; ?>
        <div class="col-12 col-xl-6">
            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm p-3 h-100">
                <div class="d-flex align-items-start justify-content-between gap-3 mb-3">
                    <div class="d-flex align-items-center gap-3 min-width-0">
                        <div class="sidebar-logo-icon"><i class="fa-regular fa-building"></i></div>
                        <div class="min-width-0">
                            <h3 class="h6 fw-bold mb-1 text-dark text-truncate"><?= esc((string) ($organization['name'] ?? 'Organization')) ?></h3>
                            <span class="text-secondary small"><?= esc((string) ($organization['organization_code'] ?? '')) ?></span>
                        </div>
                    </div>
                    <span class="status-badge <?= $isSuspended ? 'status-critical' : 'status-ok' ?>">
                        <?= $isSuspended ? 'INACTIVE' : 'ACTIVE' ?>
                    </span>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="border border-light-subtle rounded-3 py-2 px-1 text-center bg-white">
                            <div class="fw-bold text-primary mb-1"><?= esc((string) ($organization['event_count'] ?? 0)) ?></div>
                            <div class="text-secondary small fw-bold text-uppercase">Events</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="border border-light-subtle rounded-3 py-2 px-1 text-center bg-white">
                            <div class="fw-bold text-dark mb-1"><?= $isSuspended ? 'Inactive' : 'Active' ?></div>
                            <div class="text-secondary small fw-bold text-uppercase">Access</div>
                        </div>
                    </div>
                </div>

                <form id="<?= esc('organizationAccount' . $organizationId, 'attr') ?>" action="<?= esc(base_url('admin/organizations/' . $organizationId), 'attr') ?>" method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-12"><input class="form-control form-control-sm" name="name" value="<?= esc((string) ($organization['name'] ?? ''), 'attr') ?>" required></div>
                    <div class="col-md-6"><input class="form-control form-control-sm" name="contact_person" value="<?= esc((string) ($organization['contact_person'] ?? ''), 'attr') ?>" required></div>
                    <div class="col-md-6"><input class="form-control form-control-sm" name="contact_number" value="<?= esc((string) ($organization['contact_number'] ?? ''), 'attr') ?>" required></div>
                    <div class="col-md-6"><input type="email" class="form-control form-control-sm" name="email" value="<?= esc((string) ($organization['login_email'] ?? $organization['email'] ?? ''), 'attr') ?>" required></div>
                    <div class="col-md-6"><input class="form-control form-control-sm bg-light text-muted border-light-subtle" value="<?= $isSuspended ? 'Inactive account' : 'Active account' ?>" readonly></div>
                    <div class="col-12"><input class="form-control form-control-sm" name="address" value="<?= esc((string) ($organization['address'] ?? ''), 'attr') ?>" required></div>
                </form>
                <div class="d-flex flex-wrap gap-2 justify-content-end pt-2">
                    <button form="<?= esc('organizationAccount' . $organizationId, 'attr') ?>" class="btn btn-sm btn-outline-danger fw-semibold">Save organization</button>
                    <form action="<?= esc(base_url('admin/organizations/' . $organizationId . '/toggle'), 'attr') ?>" method="post" data-confirm="true" data-confirm-title="<?= $isSuspended ? 'Reactivate organization?' : 'Deactivate organization?' ?>" data-confirm-icon="warning" data-confirm-button="Continue">
                        <?= csrf_field() ?>
                        <input type="hidden" name="active" value="<?= $isSuspended ? '1' : '0' ?>">
                        <button class="btn btn-sm <?= $isSuspended ? 'btn-danger' : 'btn-outline-secondary' ?> fw-semibold">
                            <?= $isSuspended ? 'Reactivate' : 'Deactivate' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if ($organizations === []): ?>
        <div class="col-12">
            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm p-4 text-center text-secondary">
                No organization profiles<?= $hasFilters ? ' match the active filters' : ' found' ?>.
            </div>
        </div>
    <?php endif; ?>
</div>
<div class="card border border-light-subtle rounded-4 shadow-sm bg-white mt-3">
    <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
        <span class="text-muted small">Showing <?= esc((string) $organizationPager['showing']) ?> of <?= esc((string) $organizationPager['total']) ?> organizations</span>
        <div class="d-flex align-items-center gap-3">
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $organizationPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['page' => (int) $organizationPager['page'] - 1]), 'attr') ?>">Prev</a>
            <span class="text-muted small">Page <?= esc((string) $organizationPager['page']) ?> of <?= esc((string) $organizationPager['totalPages']) ?></span>
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $organizationPager['page'] >= (int) $organizationPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['page' => (int) $organizationPager['page'] + 1]), 'attr') ?>">Next</a>
        </div>
    </div>
</div>
<!-- Create Organization Modal -->
<div class="modal fade" id="createOrgModal" tabindex="-1" aria-labelledby="createOrgModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="createOrgModalLabel">
                    <i class="fa-regular fa-building text-danger me-2"></i>
                    Create organization account
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url("admin/accounts/organizations"), "attr") ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="organizationName" class="form-label text-muted small fw-medium mb-1">Organization name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="organizationName" name="organization_name" required>
                    </div>

                    <div class="mb-3">
                        <label for="organizationContactPerson" class="form-label text-muted small fw-medium mb-1">Contact person <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="organizationContactPerson" name="contact_person" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="organizationEmail" class="form-label text-muted small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="organizationEmail" name="email" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="organizationContact" class="form-label text-muted small fw-medium mb-1">Contact number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="organizationContact" name="contact_number" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="organizationAddress" class="form-label text-muted small fw-medium mb-1">Address <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="organizationAddress" name="address" required>
                    </div>

                    <div class="mb-4">
                        <label for="organizationPassword" class="form-label text-muted small fw-medium mb-1">Temporary password <span class="text-danger">*</span></label>
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="organizationPassword" name="password" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="organizationPassword" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-secondary fw-semibold px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Create account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
