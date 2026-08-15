<?php declare(strict_types=1) ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? "Forgot Password - DUGO") ?></title>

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

            <!-- Right Side: Form Block -->
            <div class="col-12 col-lg-6 bg-light bg-opacity-25 d-flex align-items-center justify-content-center p-4 p-md-5 position-relative">

                <!-- Back Link -->
                <a href="<?= esc(base_url(
                    "login",
                ), 'attr') ?>" class="position-absolute top-0 start-0 m-4 m-md-5 link-primary small fw-medium">
                  <span class="d-inline-flex align-items-center">
                    <i class="fa-solid fa-arrow-left me-2"></i>Back to login
                  </span>
                </a>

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
                        <h2 class="fw-extrabold text-dark mb-1.5 h3" style="letter-spacing: -0.02em;">Reset password</h2>
                        <p class="text-muted small">Enter the email associated with your account and we'll send you a link to reset your password.</p>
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
                        <form action="<?= esc(base_url("forgot-password"), 'attr') ?>" method="post">
                            <?= csrf_field() ?>

                            <!-- Email -->
                            <div class="mb-4">
                                <label for="email" class="form-label text-muted small fw-medium mb-1">Email address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" placeholder="demo@dugo.ph" required>
                            </div>

                            <!-- Turnstile -->
                            <?= turnstile_render() ?>

                            <!-- Submit Button -->
                                <button type="submit" class="btn btn-primary w-100 mb-3 shadow-sm" data-loading-text="Sending..." data-loading-spinner="fa-solid fa-spinner fa-spin ms-1.5">
                                Send reset link <i class="fa-solid fa-paper-plane ms-1.5"></i>
                            </button>

                            <!-- Footer Link -->
                            <div class="text-center small">
                                <span class="text-muted">Remembered your password?</span>
                                <a href="<?= esc(base_url(
                                    "login",
                                ), 'attr') ?>" class="text-primary text-decoration-none fw-bold ms-1">Sign in</a>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </div>
    <script src="<?= esc(base_url("assets/js/auth.js"), "attr") ?>"></script>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
</body>
</html>
