<?php declare(strict_types=1) ?>
<?php
$isAuthenticated = is_logged_in();
$dashboardPath = dashboard_path_for(current_account_type());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(
        $title ?? "DUGO - Digital Unified Gateway for Blood Operations",
    ) ?></title>

    <!-- Google Fonts: Figtree -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>

    <!-- FontAwesome -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    <!-- Compiled CSS -->
    <link rel="stylesheet" href="<?= esc(base_url("assets/css/main.css"), 'attr') ?>">
</head>
<body class="bg-body">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white py-2 border-bottom border-light sticky-top z-3 landing-navbar">
        <div class="container">
            <div class="d-flex align-items-center gap-3">
                <a class="navbar-brand d-flex align-items-center me-0" href="<?= esc(base_url(), 'attr') ?>">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2 flex-shrink-0 w-36 h-36">
                        <i class="fa-solid fa-droplet fs-6"></i>
                    </div>
                    <div>
                        <h1 class="h6 mb-0 fw-bold lh-sm text-dark" style="letter-spacing: 0.05em;">DUGO</h1>
                        <span class="brand-caption text-muted">Red Cross &bull; Camarines Sur</span>
                    </div>
                </a>

                <ul class="navbar-nav d-none d-lg-flex flex-row align-items-center gap-2 small">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#inventory">Inventory</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#events">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(
                            "faqs",
                        ), 'attr') ?>">FAQ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#contact">Contact</a>
                    </li>
                </ul>
            </div>

            <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav d-lg-none align-items-start gap-2 mt-3 mb-3">
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#inventory">Inventory</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#events">Events</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#about">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(
                            "faqs",
                        ), 'attr') ?>">FAQ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(), 'attr') ?>#contact">Contact</a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto align-items-center gap-2 mt-3 mt-lg-0 small">
                    <?php if ($isAuthenticated): ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(
                            base_url($dashboardPath),
                            "attr",
                        ) ?>">
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-danger" href="<?= esc(
                            base_url("logout"),
                            "attr",
                        ) ?>">
                            Sign out
                        </a>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(
                            "login",
                        ), 'attr') ?>">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-semibold text-dark" href="<?= esc(base_url(
                            "register",
                        ), 'attr') ?>">Register</a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-primary btn-sm px-3" href="<?= esc(base_url(
                            "request-blood",
                        ), 'attr') ?>">
                            Request Blood <i class="fa-solid fa-arrow-right ms-2"></i>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Global Alert Banner -->
    <div class="bg-primary text-white py-2 px-4 px-lg-5 d-flex flex-column flex-md-row justify-content-between align-items-center">
        <div class="d-flex align-items-center">
            <i class="fa-solid fa-triangle-exclamation me-2 fs-5"></i>
            <span class="fw-medium text-white">Critical shortage:</span>
            <span class="ms-1 text-white-50">B-, AB- below safe threshold. Donors urgently needed.</span>
        </div>
        <a href="#" class="text-white text-decoration-none fw-semibold mt-2 mt-md-0 d-flex align-items-center border-bottom border-white pb-1 small">
            Donate now <i class="fa-solid fa-chevron-right ms-1 fa-sm"></i>
        </a>
    </div>

    <!-- Main Content -->
    <main>
        <?= $this->renderSection("content") ?>
    </main>

    <!-- Footer -->
    <footer class="bg-white py-5 mt-5 border-top border-light" id="contact">
        <div class="container">
            <div class="row gy-4">
                <div class="col-12 col-lg-5">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-2 flex-shrink-0 w-36 h-36">
                            <i class="fa-solid fa-droplet fs-6"></i>
                        </div>
                        <div class="lh-1">
                            <h2 class="h6 mb-0 fw-bold lh-1 text-dark">DUGO</h2>
                            <span class="brand-caption text-muted">Red Cross &bull; Camarines Sur</span>
                        </div>
                    </div>
                    <p class="text-muted small pe-lg-5">Digital Unified Gateway for Blood Operations: modernizing the Philippine Red Cross Camarines Sur Chapter's lifeline.</p>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 offset-lg-1">
                    <h3 class="h6 fw-bold mb-3">Contact</h3>
                    <ul class="list-unstyled text-muted small d-flex flex-column gap-2">
                        <li><i class="fa-solid fa-location-dot fa-fw me-2"></i> Naga City, Camarines Sur</li>
                        <li><i class="fa-solid fa-phone fa-fw me-2"></i> +63 (54) 472-2456</li>
                        <li><i class="fa-solid fa-envelope fa-fw me-2"></i> camsur@redcross.org.ph</li>
                    </ul>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <h3 class="h6 fw-bold mb-3">Portals</h3>
                    <ul class="list-unstyled small d-flex flex-column gap-2">
                        <li><a href="#" class="text-muted text-decoration-none">Donor</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Staff</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Organization</a></li>
                        <li><a href="#" class="text-muted text-decoration-none">Administrator</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-5 pt-4 border-top border-light text-center">
                <p class="text-muted small mb-0">&copy; <?= date(
                    "Y",
                ) ?> Philippine Red Cross Camarines Sur Chapter. DUGO platform.</p>
            </div>
        </div>
    <!-- DUGO Assist Chatbot Component -->
    <?= view("partials/chatbot") ?>

    <!-- Main JS Bundle (includes Bootstrap) -->
    <script src="<?= esc(base_url("assets/js/main.js"), 'attr') ?>"></script>

    <?= $this->renderSection("scripts") ?>
</body>
</html>
