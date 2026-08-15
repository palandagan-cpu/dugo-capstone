<?php declare(strict_types=1) ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - DUGO</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"></noscript>

    <!-- FontAwesome -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    <!-- Page Specific Styles (e.g. FullCalendar) -->
    <?= $this->renderSection("styles") ?>

    <!-- Compiled CSS (Core Theme Overrides) -->
    <link rel="stylesheet" href="<?= esc(base_url("assets/css/main.css"), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url("assets/js/plugins/sweetalert2/sweetalert2.min.css"), 'attr') ?>">
</head>
<body class="bg-body">
    <div class="dashboard-wrapper">

        <!-- Sidebar -->
        <aside class="offcanvas-lg offcanvas-start dashboard-sidebar shadow-sm" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
            <div class="sidebar-header offcanvas-header border-bottom border-light py-3">
                <a href="<?= esc(base_url(), 'attr') ?>" class="text-decoration-none d-flex align-items-center">
                    <div class="sidebar-logo-icon me-2">
                        <i class="fa-solid fa-droplet"></i>
                    </div>
                    <div>
                        <h1 class="sidebar-logo-title mb-0" id="sidebarLabel">DUGO</h1>
                        <span class="sidebar-logo-subtitle">Red Cross &bull; Camarines Sur</span>
                    </div>
                </a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
            </div>

            <nav class="sidebar-nav offcanvas-body">
                <ul class="list-unstyled mb-0">
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "dashboard",
                        ), 'attr') ?>" class="nav-link <?= url_is("dashboard")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-border-all"></i> Dashboard
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "appointments",
                        ), 'attr') ?>" class="nav-link <?= url_is("appointments")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-calendar-check"></i> Appointments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "events",
                        ), 'attr') ?>" class="nav-link <?= url_is("events")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-location-dot"></i> Events
                        </a>
                    </li>
                    <li class="nav-item mt-4">
                        <a href="<?= esc(base_url(
                            "profile",
                        ), 'attr') ?>" class="nav-link <?= url_is("profile")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-user"></i> Profile
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Sidebar Footer -->
            <div class="sidebar-footer-card">
                <div class="footer-card-title">Philippine Red Cross</div>
                <div class="footer-card-subtitle">Camarines Sur Chapter</div>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="dashboard-content-wrapper">
            <!-- Top Header -->
            <header class="dashboard-header">
                <!-- Mobile Toggle (Visible only on mobile) -->
                <button class="btn btn-light d-lg-none btn-mobile-toggle me-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <!-- Search -->
                <div class="header-search-container d-none d-md-block">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <input type="text" class="form-control form-control-sm search-input" placeholder="Search donors, requests, events...">
                </div>

                <!-- Right Actions -->
                <div class="ms-auto d-flex align-items-center">

                    <!-- Quick QR Access -->
                    <div class="me-2 d-none d-sm-block">
                        <a href="<?= esc(base_url(
                            "profile",
                        ), 'attr') ?>" class="btn btn-light btn-action-circle" title="My Digital ID">
                            <i class="fa-solid fa-qrcode text-danger"></i>
                        </a>
                    </div>

                    <?= view('partials/notifications_bell') ?>

                    <!-- User Profile Dropdown -->
                    <div class="dropdown">
                        <a href="#" class="profile-dropdown-trigger dropdown-toggle" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="profile-avatar-circle me-2">
                                MS
                            </div>
                            <div class="d-none d-sm-block text-start">
                                <div class="profile-name"><?= esc(
                                    current_user_name() ?? "Donor",
                                ) ?></div>
                                <div class="profile-info">O+ &bull; Regular Donor</div>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="profileDropdown">
                            <li><a class="dropdown-item" href="<?= esc(base_url(
                                "profile",
                            ), 'attr') ?>"><i class="fa-regular fa-user me-2"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="#"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item link-danger" href="<?= esc(base_url(
                                "logout",
                            ), 'attr') ?>"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Sign out</a></li>
                        </ul>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="dashboard-main bg-body">
                <?= $this->renderSection("content") ?>
            </main>
        </div>
    <!-- Global Custom Toasts -->
    <?= view("partials/toasts") ?>

    <!-- DUGO Assist Chatbot Component -->
    <?= view("partials/chatbot") ?>

    <script src="<?= esc(base_url("assets/js/main.js"), 'attr') ?>"></script>
    <script src="<?= esc(base_url("assets/js/notifications-init.js"), 'attr') ?>"></script>
    <script src="<?= esc(base_url("assets/js/plugins/sweetalert2/sweetalert2.min.js"), 'attr') ?>"></script>

    <?= $this->renderSection("scripts") ?>
</body>
</html>
