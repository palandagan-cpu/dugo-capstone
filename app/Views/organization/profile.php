<?php

declare(strict_types=1);

$value = static function (string $input, string $field, string $fallback = '') use ($organization): string {
    $organizationValue = is_array($organization) ? ($organization[$field] ?? $fallback) : $fallback;

    return (string) old($input, $organizationValue);
};
?>
<?= $this->extend("layouts/Organization") ?>

<?= $this->section("content") ?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="icon-shape icon-lg bg-gradient-danger shadow-sm">
        <i class="fa-solid fa-building fs-4"></i>
    </div>
    <div>
        <h2 class="fw-bold text-dark mb-1">Organization profile</h2>
        <p class="text-secondary mb-0">Manage organization settings and administrative portal details.</p>
    </div>
</div>

<?php if (! $profileComplete): ?>
<div class="alert alert-warning d-flex align-items-start rounded-4 mb-4 p-3 shadow-sm" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-3 fs-5 mt-1"></i>
    <div>
        <strong class="small d-block fw-bold mb-1">Complete your organization profile</strong>
        <span class="small">Please fill in all required fields before requesting a blood drive. Blood drive requests require a complete profile for admin verification.</span>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 justify-content-center">
    <div class="col-12 col-lg-10">
        <form action="<?= esc(base_url("organization/profile"), "attr") ?>" method="post" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="row mb-4 pb-4 border-bottom border-light">
                <div class="col-12 col-md-4 mb-3 mb-md-0">
                    <h6 class="fw-bold text-dark mb-1">Identity</h6>
                    <p class="text-muted small pe-md-4 mb-0">Official group credentials. These will represent your organization on public drive announcements.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="organizationName" class="form-label small fw-medium text-dark">Organization name<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="organizationName" name="organization_name" value="<?= esc($value('organization_name', 'name')) ?>" required>
                            <div class="invalid-feedback small">Please provide the organization name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="partnerId" class="form-label small fw-medium text-muted">Partner ID <i class="fa-solid fa-lock ms-1"></i></label>
                            <input type="text" class="form-control bg-light text-muted border-light-subtle" id="partnerId" value="<?= esc((string) ($organization['organization_code'] ?? 'Assigned after save')) ?>" readonly>
                            <div class="form-text small"><i class="fa-solid fa-lock me-1"></i> Managed by Red Cross</div>
                        </div>
                        <div class="col-md-6">
                            <label for="orgType" class="form-label small fw-medium text-dark">Organization Type<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="orgType" name="organization_type" value="<?= esc($value('organization_type', 'organization_type')) ?>" placeholder="e.g. Civic Organization" required>
                            <div class="invalid-feedback small">Please provide the organization type.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4 pb-4 border-bottom border-light">
                <div class="col-12 col-md-4 mb-3 mb-md-0">
                    <h6 class="fw-bold text-dark mb-1">Leadership</h6>
                    <p class="text-muted small pe-md-4 mb-0">Current serving chairperson or club president executing organizational authority.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="president" class="form-label small fw-medium text-dark">President Name<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="president" name="contact_person" value="<?= esc($value('contact_person', 'contact_person')) ?>" required>
                            <div class="invalid-feedback small">Please provide the president's name.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="presidentTerm" class="form-label small fw-medium text-dark">President Term<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="presidentTerm" name="president_term" value="<?= esc($value('president_term', 'president_term')) ?>" placeholder="2026 - 2027" pattern="^\d{4}[ -]?-[ -]?\d{4}$" required>
                            <div class="invalid-feedback small">Please provide a valid term format (e.g., 2026-2027).</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4 pb-4 border-bottom border-light">
                <div class="col-12 col-md-4 mb-3 mb-md-0">
                    <h6 class="fw-bold text-dark mb-1">Contact Details</h6>
                    <p class="text-muted small pe-md-4 mb-0">Official endpoints to coordinate event planning and logistics dispatch.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-medium text-dark">Email address<span class="text-danger ms-1">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= esc($value('email', 'email')) ?>" required>
                            <div class="invalid-feedback small">Please provide a valid email.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="contact" class="form-label small fw-medium text-dark">Contact number<span class="text-danger ms-1">*</span></label>
                            <input type="tel" class="form-control" id="contact" name="contact_number" value="<?= esc($value('contact_number', 'contact_number')) ?>" pattern="^(?:\+63|63|0)?[ -]?\(?0?9\d{2}\)?[ -]?\d{3}[ -]?\d{4}$|^(?:\+63|63|0)?[ -]?\(?0?[2-9]\d{0,2}\)?[ -]?\d{3,4}[ -]?\d{4}$" required>
                            <div class="invalid-feedback small">Please provide a valid Philippines phone number.</div>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label small fw-medium text-dark">Address<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="address" name="address" value="<?= esc($value('address', 'address')) ?>" required>
                            <div class="invalid-feedback small">Please provide the organization address.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row mb-4 pb-4 border-bottom border-light">
                <div class="col-12 col-md-4 mb-3 mb-md-0">
                    <h6 class="fw-bold text-muted mb-1">Operational Metrics</h6>
                    <p class="text-muted small pe-md-4 mb-0">Dynamic performance tallies monitored and logged directly by PRC coordinators.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="eventsThisYear" class="form-label small fw-medium text-muted">Events this year <i class="fa-solid fa-lock ms-1"></i></label>
                            <input type="text" class="form-control bg-light text-muted border-light-subtle" id="eventsThisYear" value="<?= esc((string) $stats['thisYearDrives']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="totalEvents" class="form-label small fw-medium text-muted">Total lifetime events <i class="fa-solid fa-lock ms-1"></i></label>
                            <input type="text" class="form-control bg-light text-muted border-light-subtle" id="totalEvents" value="<?= esc((string) $stats['totalDrives']) ?>" readonly>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end align-items-center pt-3 mt-4">
                <a href="<?= esc(current_url(), "attr") ?>" class="btn btn-link text-muted text-decoration-none small fw-medium me-3">Discard changes</a>
                <button type="submit" class="btn btn-danger fw-bold shadow-sm border-0 px-4 py-2">Save changes</button>
            </div>
        </form>

        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm mt-4">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold text-dark mb-1">Change password</h3>
                <p class="text-secondary small mb-3">Confirm your current password before setting a new one.</p>
                <form action="<?= esc(base_url('organization/profile/password'), 'attr') ?>" method="post" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-4">
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="orgCurrentPw" name="current_password" placeholder="Current password" autocomplete="current-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="orgCurrentPw" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="orgNewPw" name="password" placeholder="New password" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="orgNewPw" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="input-group password-input-group">
                            <input type="password" class="form-control" id="orgConfirmPw" name="password_confirm" placeholder="Confirm new password" autocomplete="new-password" required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="orgConfirmPw" aria-label="Show password" aria-pressed="false">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12"><button class="btn btn-outline-danger fw-bold">Update password</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
