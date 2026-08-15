<?php declare(strict_types=1);

$categoryLabels = [
    'donation_process'       => 'Donation Process',
    'eligibility'            => 'Eligibility',
    'appointments'           => 'Appointments',
    'blood_drive_events'     => 'Blood Drive Events',
    'blood_requests'         => 'Blood Requests',
    'organization_requests'  => 'Organization Requests',
    'account_profile'        => 'Account and Profile',
    'general'                => 'General',
    'registration'           => 'Registration',
    'requests'               => 'Blood Requests',
];

$categoryColors = [
    'donation_process'       => 'danger',
    'eligibility'            => 'success',
    'appointments'           => 'primary',
    'blood_drive_events'     => 'warning',
    'blood_requests'         => 'info',
    'organization_requests'  => 'secondary',
    'account_profile'        => 'dark',
    'general'                => 'secondary',
    'registration'           => 'primary',
    'requests'               => 'info',
];

$languages = ['en' => 'English', 'tl' => 'Tagalog', 'bik' => 'Bikol'];

$usedCategories = array_unique(array_column($faqs, 'category'));
?>
<?= $this->extend("layouts/Admin") ?>

<?= $this->section("content") ?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">FAQ Management</h2>
        <p class="text-secondary mb-0">Manage frequently asked questions visible to public users.</p>
    </div>
    <button type="button" class="btn btn-sm btn-danger px-3 py-1.5 d-flex align-items-center gap-2 shadow-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#createFaqModal">
        <i class="fa-solid fa-plus"></i> New FAQ
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-solid fa-circle-question"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Total FAQs</span>
                <span class="stat-value"><?= count($faqs) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon stat-icon-success">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Active</span>
                <span class="stat-value"><?= count(array_filter($faqs, static fn(array $f): bool => (int) ($f['is_active'] ?? 0) === 1)) ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon stat-icon-secondary">
                <i class="fa-solid fa-circle-xmark"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Inactive</span>
                <span class="stat-value"><?= count(array_filter($faqs, static fn(array $f): bool => (int) ($f['is_active'] ?? 0) === 0)) ?></span>
            </div>
        </div>
    </div>
</div>

<div class="card border border-light-subtle rounded-4 shadow-sm bg-white"
     data-csrf-name="<?= esc(csrf_token(), 'attr') ?>"
     data-csrf-hash="<?= esc(csrf_hash(), 'attr') ?>"
     data-reorder-url="<?= esc(base_url('admin/faqs/reorder'), 'attr') ?>">
    <?php if ($faqs !== []): ?>
    <div class="card-header bg-white border-bottom border-light-subtle py-3 px-4">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <span class="text-muted small fw-semibold me-1">Filter:</span>
            <button type="button" class="btn btn-sm btn-danger rounded-pill fw-semibold faq-filter-btn active" data-category="all">
                All <span class="badge bg-white text-danger ms-1"><?= count($faqs) ?></span>
            </button>
            <?php foreach ($usedCategories as $cat): ?>
            <?php $catCount = count(array_filter($faqs, static fn(array $f): bool => (string) ($f['category'] ?? '') === $cat)); ?>
            <button type="button" class="btn btn-sm btn-outline-<?= $categoryColors[$cat] ?? 'secondary' ?> rounded-pill fw-semibold faq-filter-btn" data-category="<?= esc($cat, 'attr') ?>">
                <?= esc($categoryLabels[$cat] ?? ucfirst(str_replace('_', ' ', $cat))) ?>
                <span class="badge bg-<?= $categoryColors[$cat] ?? 'secondary' ?> text-white ms-1"><?= esc((string) $catCount) ?></span>
            </button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="table-responsive">
        <?php if ($faqs === []): ?>
        <div class="text-center py-5">
            <div class="icon-shape icon-lg bg-gradient-light shadow-sm text-secondary mb-3 rounded-circle mx-auto">
                <i class="fa-regular fa-circle-check fs-3"></i>
            </div>
            <h5 class="fw-bold text-dark">No FAQs yet</h5>
            <p class="text-muted mb-3">Create your first FAQ entry to get started.</p>
            <button type="button" class="btn btn-sm btn-danger px-3 py-1.5 d-flex align-items-center gap-2 shadow-sm fw-semibold mx-auto" style="width: fit-content;" data-bs-toggle="modal" data-bs-target="#createFaqModal">
                <i class="fa-solid fa-plus"></i> New FAQ
            </button>
        </div>
        <?php else: ?>
        <table class="table align-middle mb-0" id="faqTable">
            <thead>
                <tr class="border-bottom border-light-subtle bg-light text-muted small text-uppercase">
                    <th class="fw-semibold py-3" style="width: 40px;"></th>
                    <th class="fw-semibold py-3">Question</th>
                    <th class="fw-semibold py-3">Category</th>
                    <th class="fw-semibold py-3">Language</th>
                    <th class="fw-semibold py-3">Status</th>
                    <th class="fw-semibold pe-4 py-3 text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="faqSortable">
                <?php foreach ($faqs as $index => $faq): ?>
                <?php $faqId = (int) $faq['id']; ?>
                <tr class="border-bottom border-light-subtle faq-row" data-id="<?= esc((string) $faqId, 'attr') ?>" data-category="<?= esc($faq['category'] ?? '', 'attr') ?>">
                    <td class="ps-3 text-muted faq-drag-handle" style="cursor: grab; width: 40px;">
                        <i class="fa-solid fa-grip-vertical"></i>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark small" style="max-width: 320px;">
                            <?= esc(mb_strimwidth((string) $faq['question'], 0, 80, '...')) ?>
                        </div>
                        <div class="text-muted small" style="max-width: 320px;">
                            <?= esc(mb_strimwidth((string) $faq['answer'], 0, 60, '...')) ?>
                        </div>
                    </td>
                    <td>
                        <?php $catColor = $categoryColors[$faq['category'] ?? ''] ?? 'secondary'; ?>
                        <span class="badge bg-<?= $catColor ?>-subtle text-<?= $catColor ?> border border-<?= $catColor ?>-subtle fw-semibold">
                            <?= esc($categoryLabels[$faq['category']] ?? ucfirst(str_replace('_', ' ', (string) $faq['category']))) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-light text-secondary border border-light-subtle fw-semibold">
                            <?= esc($languages[$faq['language']] ?? strtoupper((string) $faq['language'])) ?>
                        </span>
                    </td>
                    <td>
                        <?php if ((int) ($faq['is_active'] ?? 0) === 1): ?>
                            <span class="status-badge status-ok">ACTIVE</span>
                        <?php else: ?>
                            <span class="status-badge status-critical">INACTIVE</span>
                        <?php endif; ?>
                    </td>
                    <td class="pe-4 text-end">
                        <div class="d-inline-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold px-3 py-1.5" data-bs-toggle="modal" data-bs-target="<?= esc('#editFaqModal-' . $faqId, 'attr') ?>">
                                <i class="fa-solid fa-pen me-1"></i> Edit
                            </button>
                            <form method="POST" action="<?= esc(base_url('admin/faqs/delete/' . $faqId), 'attr') ?>" data-confirm="true" class="mb-0" data-confirm-title="Delete FAQ?" data-confirm-text="This FAQ entry will be permanently removed." data-confirm-icon="warning" data-confirm-button="Continue">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold py-1.5">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- Create FAQ Modal -->
<div class="modal fade" id="createFaqModal" tabindex="-1" aria-labelledby="createFaqModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="createFaqModalLabel">
                    <i class="fa-solid fa-circle-question text-danger me-2"></i>
                    Create FAQ
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url('admin/faqs/store'), 'attr') ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="createQuestion" class="form-label text-muted small fw-medium mb-1">Question <span class="text-danger">*</span></label>
                        <textarea name="question" id="createQuestion" class="form-control" rows="3" required maxlength="2000" placeholder="e.g. How do I book a blood donation appointment?"></textarea>
                    </div>

                    <div class="mb-3">
                        <label for="createAnswer" class="form-label text-muted small fw-medium mb-1">Answer <span class="text-danger">*</span></label>
                        <textarea name="answer" id="createAnswer" class="form-control" rows="4" required maxlength="5000" placeholder="Provide a clear and concise answer..."></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="createCategory" class="form-label text-muted small fw-medium mb-1">Category <span class="text-danger">*</span></label>
                            <select name="category" id="createCategory" class="form-select" required>
                                <option value="">Select category</option>
                                <?php foreach ($categoryLabels as $key => $label): ?>
                                <option value="<?= esc($key, 'attr') ?>"><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="createLanguage" class="form-label text-muted small fw-medium mb-1">Language</label>
                            <select name="language" id="createLanguage" class="form-select">
                                <option value="en">English</option>
                                <option value="tl">Tagalog / Filipino</option>
                                <option value="bik">Bikol / Bicol</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" id="createIsActive" class="form-check-input" value="1" checked>
                            <label for="createIsActive" class="form-check-label fw-semibold text-dark small">Active <span class="text-muted fw-normal">(visible to public)</span></label>
                        </div>
                    </div>

                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-secondary fw-semibold px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger fw-bold px-4">Create FAQ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit FAQ Modals -->
<?php foreach ($faqs as $faq): ?>
<?php $faqId = (int) $faq['id']; ?>
<div class="modal fade" id="<?= esc('editFaqModal-' . $faqId, 'attr') ?>" tabindex="-1" aria-labelledby="<?= esc('editFaqModalLabel-' . $faqId, 'attr') ?>" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="<?= esc('editFaqModalLabel-' . $faqId, 'attr') ?>">
                    <i class="fa-solid fa-pen text-danger me-2"></i>
                    Edit FAQ
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <form action="<?= esc(base_url('admin/faqs/update/' . $faqId), 'attr') ?>" method="post" class="needs-validation mb-0" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-medium mb-1">Question <span class="text-danger">*</span></label>
                        <textarea name="question" class="form-control" rows="3" required maxlength="2000"><?= esc((string) $faq['question']) ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label text-muted small fw-medium mb-1">Answer <span class="text-danger">*</span></label>
                        <textarea name="answer" class="form-control" rows="4" required maxlength="5000"><?= esc((string) $faq['answer']) ?></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label text-muted small fw-medium mb-1">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="">Select category</option>
                                <?php foreach ($categoryLabels as $key => $label): ?>
                                <option value="<?= esc($key, 'attr') ?>" <?= ($faq['category'] ?? '') === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label text-muted small fw-medium mb-1">Language</label>
                            <select name="language" class="form-select">
                                <option value="en" <?= ($faq['language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English</option>
                                <option value="tl" <?= ($faq['language'] ?? '') === 'tl' ? 'selected' : '' ?>>Tagalog / Filipino</option>
                                <option value="bik" <?= ($faq['language'] ?? '') === 'bik' ? 'selected' : '' ?>>Bikol / Bicol</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" class="form-check-input" value="1" <?= (int) ($faq['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold text-dark small">Active <span class="text-muted fw-normal">(visible to public)</span></label>
                        </div>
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

<?= $this->endSection("content") ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(base_url('assets/js/admin-faqs.js'), 'attr') ?>" defer></script>
<?= $this->endSection("scripts") ?>
