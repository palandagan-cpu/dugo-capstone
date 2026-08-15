<?php declare(strict_types=1) ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? "Verify Email - DUGO") ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= esc(base_url("assets/css/main.css"), 'attr') ?>">
</head>
<body class="bg-white">
    <div class="container-fluid p-0">
        <div class="row g-0 min-vh-100">
            <!-- Left Side: Red Branding Block (col-lg-6) -->
            <?= $this->include("auth/partials/_branding") ?>

            <!-- Right Side: Verify Block -->
            <div class="col-12 col-lg-6 bg-light bg-opacity-25 d-flex align-items-center justify-content-center p-4 p-md-5 position-relative">

                <!-- Back Link -->
                <form method="POST" action="<?= esc(base_url('verify-email/cancel'), 'attr') ?>" class="position-absolute top-0 start-0 m-4 m-md-5">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-primary small fw-medium text-decoration-none bg-transparent border-0 p-0">
                        <span class="d-inline-flex align-items-center">
                            <i class="fa-solid fa-arrow-left me-2"></i>Back to login
                        </span>
                    </button>
                </form>

                <div class="max-w-480 w-100">

                    <!-- Mobile Logo Header (visible only on smaller screens) -->
                    <div class="d-flex align-items-center d-lg-none mb-4 justify-content-center">
                        <span class="icon-shape icon-sm text-bg-primary rounded-circle d-inline-flex align-items-center justify-content-center me-2 flex-shrink-0">
                            <i class="fa-solid fa-droplet"></i>
                        </span>
                        <div class="lh-1 text-start">
                            <span class="d-block h6 mb-0 fw-bold text-dark" style="letter-spacing: 0.05em;">DUGO</span>
                            <span class="brand-caption text-muted" style="font-size: 0.7rem;">Red Cross &bull; Camarines Sur</span>
                        </div>
                    </div>

                    <!-- Header -->
                    <div class="text-center text-lg-start mb-4">
                        <div class="mb-3 d-flex justify-content-center justify-content-lg-start">
                            <div class="icon-shape text-bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center w-56 h-56">
                                <i class="fa-regular fa-envelope fs-4"></i>
                            </div>
                        </div>
                        <h2 class="fw-extrabold text-dark mb-1.5 h3" style="letter-spacing: -0.02em;">Check your email</h2>
                        <p class="text-muted small">We've sent a verification code to <strong><?= esc($user->email ?? $email ?? 'your email address') ?></strong>. Enter the code below to verify your account and continue.</p>
                    </div>

                    <?php if (session("message") !== null): ?>
                        <div class="alert alert-success rounded-4 border-0 shadow-sm p-3 mb-4 small" role="alert">
                            <i class="fa-solid fa-circle-check text-success me-1.5"></i><?= esc(
                                session("message"),
                            ) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (session("error") !== null): ?>
                        <div class="alert alert-danger rounded-4 border-0 shadow-sm p-3 mb-4 small" role="alert">
                            <i class="fa-solid fa-triangle-exclamation text-danger me-1.5"></i><?= esc(
                                session("error"),
                            ) ?>
                        </div>
                    <?php endif; ?>

                    <!-- Form Card -->
                    <div class="card border-0 shadow-sm rounded-4 p-3.5 p-md-4 mb-3">
                        <div class="text-center">
                            <p class="small text-muted mb-3">Please verify your email before continuing.</p>
                            <form action="<?= url_to('auth-action-verify') ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="mb-3 text-start">
                                    <label for="token" class="form-label text-muted small fw-medium mb-1">Verification code</label>
                                    <input type="text" class="form-control" id="token" name="token" value="<?= esc(old('token')) ?>" placeholder="000000" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm" data-loading-text="Verifying..." data-loading-spinner="fa-solid fa-spinner fa-spin ms-1.5">
                                    Verify email <i class="fa-solid fa-arrow-right ms-1.5"></i>
                                </button>
                            </form>
                            <p class="small text-muted mb-0">Didn't receive the email? Check your spam folder, then sign in again to send a fresh verification code.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="<?= esc(base_url("assets/js/auth.js"), "attr") ?>"></script>
</body>
</html>
