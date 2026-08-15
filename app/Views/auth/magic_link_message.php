<?php declare(strict_types=1) ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title ?? "Check Your Email - DUGO") ?></title>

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

            <!-- Right Side: Message Block -->
            <div class="col-12 col-lg-6 bg-light bg-opacity-25 d-flex align-items-center justify-content-center p-4 p-md-5 position-relative">

                <!-- Back Link -->
                <a href="<?= esc(base_url("login"), 'attr') ?>" class="position-absolute top-0 start-0 m-4 m-md-5 link-primary small fw-medium">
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
                        <h2 class="fw-extrabold text-dark mb-1.5 h3" style="letter-spacing: -0.02em;">Check your email</h2>
                        <p class="text-muted small">We've sent a secure login link to your inbox.</p>
                    </div>

                    <!-- Message Card -->
                    <div class="card border-0 shadow-sm rounded-4 p-3.5 p-md-4 mb-3 text-center">
                        <div class="mb-4 mt-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success w-64 h-64">
                                <i class="fa-regular fa-envelope fa-2x"></i>
                            </span>
                        </div>
                        
                        <h3 class="h5 fw-bold text-dark mb-3">Login link sent!</h3>
                        <p class="text-muted small mb-0">
                            We just sent you an email with a Login link inside. It is only valid for <?= setting('Auth.magicLinkLifetime') / 60 ?> minutes.
                        </p>
                    </div>

                </div>
            </div>
        </div>
    </div>
</body>
</html>
