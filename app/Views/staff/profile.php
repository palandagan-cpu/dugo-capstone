<?php declare(strict_types=1); ?>
<?= $this->extend('layouts/Staff') ?>

<?= $this->section('content') ?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Staff profile</h2>
    <p class="text-secondary mb-0">Manage your staff details and password.</p>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold mb-3">Profile details</h3>
                <form action="<?= esc(base_url('staff/profile'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <label for="staffEmail" class="form-label small text-muted">Email</label>
                    <input id="staffEmail" type="email" class="form-control mb-3" name="email" value="<?= esc((string) old('email', $email ?? ''), 'attr') ?>" required>
                    <label for="staffPosition" class="form-label small text-muted">Position</label>
                    <input id="staffPosition" class="form-control mb-3" name="position" value="<?= esc((string) old('position', $profile['position'] ?? ''), 'attr') ?>">
                    <label for="staffContact" class="form-label small text-muted">Contact number</label>
                    <input id="staffContact" class="form-control mb-3" name="contact_number" value="<?= esc((string) old('contact_number', $profile['contact_number'] ?? ''), 'attr') ?>">
                    <button class="btn btn-danger fw-bold">Save profile</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-6">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body p-4">
                <h3 class="h5 fw-bold mb-3">Change password</h3>
                <form action="<?= esc(base_url('staff/profile/password'), 'attr') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="password" class="form-control mb-2" name="current_password" placeholder="Current password" required>
                    <input type="password" class="form-control mb-2" name="password" placeholder="New password" required>
                    <input type="password" class="form-control mb-3" name="password_confirm" placeholder="Confirm new password" required>
                    <button class="btn btn-outline-danger fw-bold">Update password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
