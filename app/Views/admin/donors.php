<?php declare(strict_types=1);

$donorPager = is_array($donorPager ?? null) ? $donorPager : ['items' => [], 'total' => 0, 'showing' => 0, 'page' => 1, 'totalPages' => 1];
$donors = is_array($donorPager['items'] ?? null) ? $donorPager['items'] : [];
$donorFilters = is_array($donorFilters ?? null) ? $donorFilters : [];
$bloodTypes = is_array($bloodTypes ?? null) ? $bloodTypes : [];
$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === '' || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url('admin/donors') . ($queryString === '' ? '' : '?' . $queryString);
};
$hasFilters = ($donorFilters['search'] ?? '') !== '' || ($donorFilters['blood_type'] ?? '') !== '' || ($donorFilters['access'] ?? '') !== '';
?>
<?= $this->extend('layouts/Admin') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Donor management</h2>
        <p class="text-secondary mb-0">Review donor profiles and suspend or reactivate portal access without deleting history.</p>
    </div>
    <button type="button" class="btn btn-sm btn-danger px-3 py-1.5 d-flex align-items-center gap-2 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createDonorModal">
        <i class="fa-solid fa-plus"></i> New donor
    </button>
</div>

<div class="card border border-light-subtle rounded-4 shadow-sm bg-white">
    <div class="card-body border-bottom border-light-subtle p-3">
        <form method="get" action="<?= esc(base_url('admin/donors'), 'attr') ?>">
            <input type="hidden" name="page" value="1">
            <div class="d-flex gap-2 w-100 flex-wrap align-items-center">
                <div class="input-group input-group-sm flex-grow-1 max-w-320">
                    <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                    <input type="search" name="search" value="<?= esc((string) ($donorFilters['search'] ?? ''), 'attr') ?>" class="form-control" placeholder="Search name, code, email...">
                </div>
                <select name="blood_type" class="form-select form-select-sm max-w-140">
                    <option value="">All blood</option>
                    <?php foreach ($bloodTypes as $bloodType): ?>
                        <option value="<?= esc((string) $bloodType, 'attr') ?>" <?= (string) ($donorFilters['blood_type'] ?? '') === (string) $bloodType ? 'selected' : '' ?>><?= esc((string) $bloodType) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="access" class="form-select form-select-sm max-w-140">
                    <option value="">All access</option>
                    <option value="active" <?= (string) ($donorFilters['access'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= (string) ($donorFilters['access'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
                <select name="sort" class="form-select form-select-sm max-w-170">
                    <option value="created_desc" <?= (string) ($donorFilters['sort'] ?? '') === 'created_desc' ? 'selected' : '' ?>>Newest</option>
                    <option value="created_asc" <?= (string) ($donorFilters['sort'] ?? '') === 'created_asc' ? 'selected' : '' ?>>Oldest</option>
                    <option value="name_asc" <?= (string) ($donorFilters['sort'] ?? '') === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                    <option value="name_desc" <?= (string) ($donorFilters['sort'] ?? '') === 'name_desc' ? 'selected' : '' ?>>Name Z-A</option>
                    <option value="blood_type_asc" <?= (string) ($donorFilters['sort'] ?? '') === 'blood_type_asc' ? 'selected' : '' ?>>Blood type</option>
                </select>
                <button class="btn btn-sm btn-danger fw-semibold px-3">Apply</button>
                <?php if ($hasFilters): ?>
                    <a href="<?= esc(base_url('admin/donors'), 'attr') ?>" class="btn btn-sm btn-outline-secondary fw-semibold px-3">Clear</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 min-w-1100">
            <thead>
                <tr class="border-bottom border-light-subtle bg-light text-muted small text-uppercase">
                    <th class="fw-semibold ps-4 py-3">Donor</th>
                    <th class="fw-semibold py-3">Contact</th>
                    <th class="fw-semibold py-3">Blood</th>
                    <th class="fw-semibold py-3">Last Donation</th>
                    <th class="fw-semibold py-3">Eligibility</th>
                    <th class="fw-semibold py-3">Documents</th>
                    <th class="fw-semibold py-3">Status</th>
                    <th class="fw-semibold pe-4 py-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($donors as $donor): ?>
                    <?php $donorId = (int) $donor['id']; ?>
                    <?php $isSuspended = (string) ($donor['status'] ?? '') === 'banned' || (int) ($donor['active'] ?? 0) === 0; ?>
                    <tr class="border-bottom border-light-subtle">
                        <td class="ps-4">
                            <div class="fw-bold text-dark small"><?= esc(trim((string) ($donor['first_name'] ?? '') . ' ' . (string) ($donor['last_name'] ?? ''))) ?></div>
                            <div class="text-muted small"><?= esc((string) ($donor['donor_code'] ?? '')) ?></div>
                        </td>
                        <td class="small text-secondary">
                            <div><?= esc((string) ($donor['email'] ?? 'No login email')) ?></div>
                            <div><?= esc((string) ($donor['contact_number'] ?? '')) ?></div>
                        </td>
                        <td class="fw-bold"><?= esc((string) ($donor['blood_type'] ?? 'Unknown')) ?></td>
                        <td class="small text-secondary"><?= esc(
                            format_date($donor['last_donation_at'] ?? null, 'M d, Y', '—'),
                        ) ?></td>
                        <td>
                            <?php
                            $lastDonation = $donor['last_donation_at'] ?? null;
                            $daysSinceDonation = $lastDonation !== null ? (int) (date_diff(date_create($lastDonation), date_create())->days) : null;
                            $profileStatus = (string) ($donor['profile_status'] ?? 'incomplete');
                            $hasGovId = ($donor['has_gov_id'] ?? false);
                            $hasBloodType = !empty($donor['blood_type']) && $donor['blood_type'] !== 'Unknown';
                            $hasWeight = !empty($donor['weight_kg']);
                            $screeningResult = $donor['latest_screening_result'] ?? null;

                            $daysUntilEligible = ($daysSinceDonation !== null && $daysSinceDonation < 90)
                                ? 90 - $daysSinceDonation
                                : null;

                            $reasons = [];
                            if ($daysUntilEligible !== null) {
                                $reasons[] = "{$daysUntilEligible}d donation cooldown";
                            }
                            if ($screeningResult === 'deferred') {
                                $reasons[] = 'Screening deferred';
                            }
                            if ($profileStatus !== 'complete') {
                                $reasons[] = 'Incomplete profile';
                            }
                            if (! $hasGovId) {
                                $reasons[] = 'No government ID';
                            }
                            if (! $hasBloodType) {
                                $reasons[] = 'Blood type unknown';
                            }
                            if (! $hasWeight) {
                                $reasons[] = 'Weight not set';
                            }
                            ?>

                            <?php if ($daysUntilEligible !== null): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-semibold px-2 py-1 small">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> Eligible in <?= esc((string) $daysUntilEligible) ?>d
                                </span>
                            <?php elseif ($screeningResult === 'deferred'): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-semibold px-2 py-1 small">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> Screening deferred
                                </span>
                            <?php elseif ($reasons !== []): ?>
                                <span class="badge bg-warning bg-opacity-10 text-warning border border-warning-subtle fw-semibold px-2 py-1 small">
                                    <i class="fa-solid fa-clock me-1"></i> Needs review
                                </span>
                            <?php else: ?>
                                <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle fw-semibold px-2 py-1 small">
                                    <i class="fa-solid fa-circle-check me-1"></i> Eligible
                                </span>
                            <?php endif; ?>

                            <?php if ($reasons !== []): ?>
                                <div class="text-secondary text-xxs mt-1" style="line-height: 1.4;">
                                    <?= esc(implode(' · ', $reasons)) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php $docs = $donor['documents'] ?? []; ?>
                            <?php if ($docs !== []): ?>
                                <div class="d-flex flex-column gap-1">
                                    <?php foreach ($docs as $doc): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <a class="btn btn-xs btn-outline-secondary py-0.5 px-1.5 text-xxs d-inline-flex align-items-center gap-1 fw-semibold document-view-trigger" 
                                               href="<?= esc(base_url('admin/donors/documents/' . $doc['id']), 'attr') ?>"
                                               data-document-url="<?= esc(base_url('admin/donors/documents/' . $doc['id']), 'attr') ?>"
                                               data-document-name="<?= esc($doc['original_filename'] ?? 'Document', 'attr') ?>"
                                               data-document-mime="<?= esc($doc['mime_type'] ?? '', 'attr') ?>">
                                                <i class="fa-solid fa-file-pdf"></i>
                                                <span class="text-truncate" title="<?= esc($doc['original_filename'] ?? 'Document') ?>">
                                                    <?= esc($doc['original_filename'] ?? 'Document') ?>
                                                </span>
                                            </a>
                                            <span class="badge bg-light text-secondary border border-light-subtle px-1 py-0.5 text-xxs">
                                                <?= strtoupper($doc['status'] ?? 'SUBMITTED') ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">No docs</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?= $isSuspended ? 'status-critical' : 'status-ok' ?>">
                                <?= $isSuspended ? 'INACTIVE' : 'ACTIVE' ?>
                            </span>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-3 py-1.5" data-bs-toggle="modal" data-bs-target="<?= esc('#editDonorModal-' . $donorId, 'attr') ?>">
                                    <i class="fa-solid fa-pen me-1"></i> Edit
                                </button>
                                <form action="<?= esc(base_url('admin/donors/' . $donorId . '/toggle'), 'attr') ?>" method="post" class="mb-0" data-confirm="true" data-confirm-title="<?= $isSuspended ? 'Reactivate donor?' : 'Deactivate donor?' ?>" data-confirm-icon="warning" data-confirm-button="Continue">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="active" value="<?= $isSuspended ? '1' : '0' ?>">
                                    <button class="btn btn-sm <?= $isSuspended ? 'btn-danger' : 'btn-outline-danger' ?> fw-semibold py-1.5">
                                        <?= $isSuspended ? 'Reactivate' : 'Deactivate' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if ($donors === []): ?>
                    <tr><td colspan="8" class="p-4 text-center text-secondary">No donor profiles<?= $hasFilters ? ' match the active filters' : ' found' ?>.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
        <span class="text-muted small">Showing <?= esc((string) $donorPager['showing']) ?> of <?= esc((string) $donorPager['total']) ?> donors</span>
        <div class="d-flex align-items-center gap-3">
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $donorPager['page'] <= 1 ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['page' => (int) $donorPager['page'] - 1]), 'attr') ?>">Prev</a>
            <span class="text-muted small">Page <?= esc((string) $donorPager['page']) ?> of <?= esc((string) $donorPager['totalPages']) ?></span>
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $donorPager['page'] >= (int) $donorPager['totalPages'] ? 'disabled text-muted' : 'text-danger' ?>" href="<?= esc($pageUrl(['page' => (int) $donorPager['page'] + 1]), 'attr') ?>">Next</a>
        </div>
    </div>
</div>
<!-- Create Donor Modal -->
<div class="modal fade" id="createDonorModal" tabindex="-1" aria-labelledby="createDonorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="createDonorModalLabel">
                    <i class="fa-solid fa-user-plus text-danger me-2"></i>
                    Create donor account
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url("admin/accounts/donors"), "attr") ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="donorFirstName" class="form-label text-muted small fw-medium mb-1">First name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="donorFirstName" name="first_name" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="donorLastName" class="form-label text-muted small fw-medium mb-1">Last name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="donorLastName" name="last_name" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="donorEmail" class="form-label text-muted small fw-medium mb-1">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="donorEmail" name="email" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="donorContact" class="form-label text-muted small fw-medium mb-1">Contact number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="donorContact" name="contact_number" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="donorBloodType" class="form-label text-muted small fw-medium mb-1">Blood type <span class="text-danger">*</span></label>
                            <select class="form-select" id="donorBloodType" name="blood_type" required>
                                <?php foreach (blood_types_with_unknown() as $bt): ?>
                                    <option value="<?= esc($bt, 'attr') ?>" <?= $bt === 'Unknown' ? 'selected' : '' ?>><?= esc($bt) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="donorPassword" class="form-label text-muted small fw-medium mb-1">Temporary password <span class="text-danger">*</span></label>
                            <div class="input-group password-input-group">
                                <input type="password" class="form-control" id="donorPassword" name="password" autocomplete="new-password" required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle="donorPassword" aria-label="Show password" aria-pressed="false">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="donorAddress" class="form-label text-muted small fw-medium mb-1">Address <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="donorAddress" name="address" required>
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

<?php foreach ($donors as $donor): ?>
    <?php $donorId = (int) $donor['id']; ?>
    <!-- Edit Donor Modal -->
    <div class="modal fade" id="<?= esc('editDonorModal-' . $donorId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc('editDonorModalLabel-' . $donorId, 'attr') ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fw-bold text-dark" id="<?= esc('editDonorModalLabel-' . $donorId, 'attr') ?>">
                        <i class="fa-solid fa-user-pen text-danger me-2"></i>
                        Edit donor details
                    </h5>
                    <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-start">
                    <form action="<?= esc(base_url('admin/donors/' . $donorId), 'attr') ?>" method="post" class="needs-validation mb-0" novalidate>
                        <?= csrf_field() ?>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label text-muted small fw-medium mb-1">First name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="first_name" value="<?= esc((string) ($donor['first_name'] ?? ''), 'attr') ?>" required>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label text-muted small fw-medium mb-1">Last name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="last_name" value="<?= esc((string) ($donor['last_name'] ?? ''), 'attr') ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label text-muted small fw-medium mb-1">Blood type <span class="text-danger">*</span></label>
                                <select class="form-select" name="blood_type" required>
                                    <?php foreach (blood_types_with_unknown() as $bt): ?>
                                        <option value="<?= esc($bt, 'attr') ?>" <?= (string) ($donor['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= esc($bt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label text-muted small fw-medium mb-1">Contact number <span class="text-secondary">(optional)</span></label>
                                <input type="text" class="form-control" name="contact_number" value="<?= esc((string) ($donor['contact_number'] ?? ''), 'attr') ?>">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-muted small fw-medium mb-1">Address <span class="text-secondary">(optional)</span></label>
                            <input type="text" class="form-control" name="address" value="<?= esc((string) ($donor['address'] ?? ''), 'attr') ?>">
                        </div>

                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" class="btn btn-outline-secondary fw-semibold px-4" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger fw-bold px-4">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?= view("partials/document_viewer_modal") ?>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(base_url("assets/js/donor-profile.js"), "attr") ?>"></script>
<script src="<?= esc(base_url("assets/js/admin-reviews.js"), "attr") ?>"></script>
<?= $this->endSection() ?>
