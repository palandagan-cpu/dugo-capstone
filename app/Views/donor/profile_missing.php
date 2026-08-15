<?php
declare(strict_types=1);
?>
<?= $this->extend('layouts/Donors') ?>

<?= $this->section('content') ?>

<div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
    <div class="d-flex align-items-start gap-3">
        <div class="icon-shape text-bg-warning rounded-circle">
            <i class="fa-solid fa-circle-exclamation"></i>
        </div>
        <div>
            <h2 class="h5 fw-bold text-dark mb-2">Donor profile missing</h2>
            <p class="text-secondary mb-0">
                Your account is signed in as a donor, but no donor profile record was found. Please contact support or register again so we can restore your profile safely.
            </p>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
