<?php declare(strict_types=1);

$staffPager = is_array($staffPager ?? null) ? $staffPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$adminPager = is_array($adminPager ?? null) ? $adminPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$staffAccounts = is_array($staffPager['items'] ?? null) ? $staffPager['items'] : [];
$adminAccounts = is_array($adminPager['items'] ?? null) ? $adminPager['items'] : [];
$staffFilters = is_array($staffFilters ?? null) ? $staffFilters : [];
$adminFilters = is_array($adminFilters ?? null) ? $adminFilters : [];
$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url('admin/accounts') . ($queryString === '' ? '' : '?' . $queryString);
};
$staffHasFilters = ($staffFilters['search'] ?? '') !== '' || ($staffFilters['access'] ?? '') !== '';
$adminHasFilters = ($adminFilters['search'] ?? '') !== '' || ($adminFilters['access'] ?? '') !== '';
?>
<?= $this->extend("layouts/Admin") ?>

<?= $this->section("content") ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Account management</h2>
        <p class="text-secondary mb-0">Manage staff and administrator portal accounts.</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-danger px-3 py-1.5 fw-semibold shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#createAdminModal">
            <i class="fa-solid fa-plus"></i> New admin
        </button>
        <button type="button" class="btn btn-sm btn-danger px-3 py-1.5 fw-semibold shadow-sm d-flex align-items-center gap-1.5" data-bs-toggle="modal" data-bs-target="#createStaffModal">
            <i class="fa-solid fa-plus"></i> New staff
        </button>
    </div>
</div>

<div class="row g-4">
    <!-- Staff Accounts Table -->
    <div class="col-12 col-xl-7">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold text-dark mb-3">Staff accounts</h3>
                <form method="get" action="<?= esc(base_url('admin/accounts'), 'attr') ?>" class="mb-3">
                    <input type="hidden" name="staff_page" value="1">
                    <?php foreach ($queryParams as $key => $value): ?>
                        <?php if (is_scalar($value) && str_starts_with((string) $key, 'admin_')): ?>
                            <input type="hidden" name="<?= esc((string) $key, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <div class="d-flex gap-2 flex-wrap">
                        <input type="search" name="staff_search" value="<?= esc((string) ($staffFilters['search'] ?? ''), 'attr') ?>" class="form-control form-control-sm max-w-240" placeholder="Search staff...">
                        <select name="staff_access" class="form-select form-select-sm max-w-130">
                            <option value="">All access</option>
                            <option value="active" <?= (string) ($staffFilters['access'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= (string) ($staffFilters['access'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                        <select name="staff_sort" class="form-select form-select-sm max-w-150">
                            <option value="created_desc" <?= (string) ($staffFilters['sort'] ?? '') === 'created_desc' ? 'selected' : '' ?>>Newest</option>
                            <option value="created_asc" <?= (string) ($staffFilters['sort'] ?? '') === 'created_asc' ? 'selected' : '' ?>>Oldest</option>
                            <option value="email_asc" <?= (string) ($staffFilters['sort'] ?? '') === 'email_asc' ? 'selected' : '' ?>>Email A-Z</option>
                            <option value="email_desc" <?= (string) ($staffFilters['sort'] ?? '') === 'email_desc' ? 'selected' : '' ?>>Email Z-A</option>
                            <option value="status_asc" <?= (string) ($staffFilters['sort'] ?? '') === 'status_asc' ? 'selected' : '' ?>>Status</option>
                        </select>
                        <button class="btn btn-sm btn-danger fw-semibold px-3">Apply</button>
                        <?php if ($staffHasFilters): ?>
                            <a href="<?= esc($pageUrl(['staff_search' => '', 'staff_access' => '', 'staff_sort' => '', 'staff_page' => '']), 'attr') ?>" class="btn btn-sm btn-outline-secondary fw-semibold px-3">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="small text-muted text-uppercase">
                                <th>Email</th>
                                <th>Profile</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffAccounts as $account): ?>
                                <?php $userId = (int) $account['id']; ?>
                                <?php $isSuspended = (string) ($account['status'] ?? '') === 'banned' || (int) ($account['active'] ?? 0) === 0; ?>
                                <tr>
                                    <td>
                                        <form id="<?= esc('staffAccount' . $userId, 'attr') ?>" action="<?= esc(base_url('admin/accounts/staff/' . $userId), 'attr') ?>" method="post" class="row g-2 mb-0">
                                            <?= csrf_field() ?>
                                            <input type="email" class="form-control form-control-sm" name="email" value="<?= esc((string) ($account['email'] ?? ''), 'attr') ?>" required>
                                    </td>
                                    <td>
                                            <input class="form-control form-control-sm mb-1" name="position" value="<?= esc((string) ($account['position'] ?? ''), 'attr') ?>" placeholder="Position">
                                            <input class="form-control form-control-sm" name="contact_number" value="<?= esc((string) ($account['contact_number'] ?? ''), 'attr') ?>" placeholder="Contact">
                                        </form>
                                    </td>
                                    <td><span class="status-badge <?= $isSuspended ? 'status-critical' : 'status-ok' ?>"><?= $isSuspended ? 'INACTIVE' : 'ACTIVE' ?></span></td>
                                    <td class="text-end">
                                        <button form="<?= esc('staffAccount' . $userId, 'attr') ?>" class="btn btn-sm btn-outline-danger fw-semibold mb-1">Save</button>
                                        <form action="<?= esc(base_url('admin/accounts/' . $userId . '/toggle'), 'attr') ?>" method="post" class="d-inline" data-confirm="true" data-confirm-icon="warning" data-confirm-button="Continue">
                                            <?= csrf_field() ?><input type="hidden" name="active" value="<?= $isSuspended ? '1' : '0' ?>">
                                            <button class="btn btn-sm btn-link link-danger fw-semibold"><?= $isSuspended ? 'Reactivate' : 'Deactivate' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($staffAccounts === []): ?><tr><td colspan="4" class="text-center text-secondary py-4">No staff accounts<?= $staffHasFilters ? ' match the active filters' : ' yet' ?>.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc((string) $staffPager['showing']) ?> of <?= esc((string) $staffPager['total']) ?> staff</span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $staffPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['staff_page' => (int) $staffPager['page'] - 1]), 'attr') ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc((string) $staffPager['page']) ?> of <?= esc((string) $staffPager['totalPages']) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $staffPager['page'] >= (int) $staffPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['staff_page' => (int) $staffPager['page'] + 1]), 'attr') ?>">Next</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Accounts Table -->
    <div class="col-12 col-xl-5">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold text-dark mb-3">Admin accounts</h3>
                <form method="get" action="<?= esc(base_url('admin/accounts'), 'attr') ?>" class="mb-3">
                    <input type="hidden" name="admin_page" value="1">
                    <?php foreach ($queryParams as $key => $value): ?>
                        <?php if (is_scalar($value) && str_starts_with((string) $key, 'staff_')): ?>
                            <input type="hidden" name="<?= esc((string) $key, 'attr') ?>" value="<?= esc((string) $value, 'attr') ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <div class="d-flex gap-2 flex-wrap">
                        <input type="search" name="admin_search" value="<?= esc((string) ($adminFilters['search'] ?? ''), 'attr') ?>" class="form-control form-control-sm max-w-210" placeholder="Search admins...">
                        <select name="admin_access" class="form-select form-select-sm max-w-130">
                            <option value="">All access</option>
                            <option value="active" <?= (string) ($adminFilters['access'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= (string) ($adminFilters['access'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                        <select name="admin_sort" class="form-select form-select-sm max-w-145">
                            <option value="created_desc" <?= (string) ($adminFilters['sort'] ?? '') === 'created_desc' ? 'selected' : '' ?>>Newest</option>
                            <option value="created_asc" <?= (string) ($adminFilters['sort'] ?? '') === 'created_asc' ? 'selected' : '' ?>>Oldest</option>
                            <option value="email_asc" <?= (string) ($adminFilters['sort'] ?? '') === 'email_asc' ? 'selected' : '' ?>>Email A-Z</option>
                            <option value="email_desc" <?= (string) ($adminFilters['sort'] ?? '') === 'email_desc' ? 'selected' : '' ?>>Email Z-A</option>
                            <option value="status_asc" <?= (string) ($adminFilters['sort'] ?? '') === 'status_asc' ? 'selected' : '' ?>>Status</option>
                        </select>
                        <button class="btn btn-sm btn-danger fw-semibold px-3">Apply</button>
                        <?php if ($adminHasFilters): ?>
                            <a href="<?= esc($pageUrl(['admin_search' => '', 'admin_access' => '', 'admin_sort' => '', 'admin_page' => '']), 'attr') ?>" class="btn btn-sm btn-outline-secondary fw-semibold px-3">Clear</a>
                        <?php endif; ?>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr class="small text-muted text-uppercase">
                                <th>Email</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($adminAccounts as $account): ?>
                                <?php $userId = (int) $account['id']; ?>
                                <?php $isSuspended = (string) ($account['status'] ?? '') === 'banned' || (int) ($account['active'] ?? 0) === 0; ?>
                                <tr>
                                    <td>
                                        <form id="<?= esc('adminAccount' . $userId, 'attr') ?>" action="<?= esc(base_url('admin/accounts/admins/' . $userId), 'attr') ?>" method="post" class="mb-0">
                                            <?= csrf_field() ?>
                                            <input type="email" class="form-control form-control-sm" name="email" value="<?= esc((string) ($account['email'] ?? ''), 'attr') ?>" required>
                                        </form>
                                    </td>
                                    <td>
                                        <span class="status-badge <?= $isSuspended ? 'status-critical' : 'status-ok' ?>"><?= $isSuspended ? 'INACTIVE' : 'ACTIVE' ?></span>
                                    </td>
                                    <td class="text-end">
                                        <button form="<?= esc('adminAccount' . $userId, 'attr') ?>" class="btn btn-sm btn-outline-danger fw-semibold mb-1">Save</button>
                                        <form action="<?= esc(base_url('admin/accounts/' . $userId . '/toggle'), 'attr') ?>" method="post" class="d-inline" data-confirm="true" data-confirm-icon="warning" data-confirm-button="Continue">
                                            <?= csrf_field() ?><input type="hidden" name="active" value="<?= $isSuspended ? '1' : '0' ?>">
                                            <button class="btn btn-sm btn-link link-danger fw-semibold mb-0" <?= $userId === (int) current_user_id() ? 'disabled' : '' ?>><?= $isSuspended ? 'Reactivate' : 'Deactivate' ?></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($adminAccounts === []): ?><tr><td colspan="3" class="text-center text-secondary py-4">No admin accounts<?= $adminHasFilters ? ' match the active filters' : ' found' ?>.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc((string) $adminPager['showing']) ?> of <?= esc((string) $adminPager['total']) ?> admins</span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $adminPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['admin_page' => (int) $adminPager['page'] - 1]), 'attr') ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc((string) $adminPager['page']) ?> of <?= esc((string) $adminPager['totalPages']) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $adminPager['page'] >= (int) $adminPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['admin_page' => (int) $adminPager['page'] + 1]), 'attr') ?>">Next</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Create Staff Modal -->
<div class="modal fade" id="createStaffModal" tabindex="-1" aria-labelledby="createStaffModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="createStaffModalLabel">
                    <i class="fa-solid fa-user-plus text-danger me-2"></i>
                    Create staff account
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url("admin/accounts/staff"), "attr") ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="staffName" class="form-label text-muted small fw-medium mb-1">Full name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="staffName" name="name" required>
                    </div>

                    <div class="mb-3">
                        <label for="staffEmail" class="form-label text-muted small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="staffEmail" name="email" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="staffPosition" class="form-label text-muted small fw-medium mb-1">Position <span class="text-secondary">(optional)</span></label>
                            <input type="text" class="form-control" id="staffPosition" name="position" placeholder="Nurse, Encoder, Volunteer">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="staffContact" class="form-label text-muted small fw-medium mb-1">Contact number <span class="text-secondary">(optional)</span></label>
                            <input type="text" class="form-control" id="staffContact" name="contact_number">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="staffPassword" class="form-label text-muted small fw-medium mb-1">Temporary password <span class="text-danger">*</span></label>
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="staffPassword" name="password" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="staffPassword" aria-label="Show password" aria-pressed="false">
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

<!-- Create Admin Modal -->
<div class="modal fade" id="createAdminModal" tabindex="-1" aria-labelledby="createAdminModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="createAdminModalLabel">
                    <i class="fa-solid fa-user-shield text-danger me-2"></i>
                    Create admin account
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url("admin/accounts/admins"), "attr") ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="adminEmail" class="form-label text-muted small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                        <input type="email" class="form-control" id="adminEmail" name="email" required>
                    </div>

                    <div class="mb-4">
                        <label for="adminPassword" class="form-label text-muted small fw-medium mb-1">Temporary password <span class="text-danger">*</span></label>
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="adminPassword" name="password" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="adminPassword" aria-label="Show password" aria-pressed="false">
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
