<?php declare(strict_types=1) ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - DUGO</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"></noscript>

    <!-- FontAwesome -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    <!-- Compiled CSS -->
    <link rel="stylesheet" href="<?= esc(base_url("assets/css/main.css"), 'attr') ?>">
    <link rel="stylesheet" href="<?= esc(base_url(
        "assets/js/plugins/sweetalert2/sweetalert2.min.css",
    ), 'attr') ?>">
    <?= $this->renderSection("styles") ?>
</head>
<body class="bg-body">
    <div class="dashboard-wrapper">

        <!-- Sidebar -->
        <aside class="offcanvas-lg offcanvas-start dashboard-sidebar shadow-sm" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
            <div class="sidebar-header offcanvas-header border-bottom border-light py-3">
                <a href="<?= esc(base_url(
                    "admin/dashboard",
                ), 'attr') ?>" class="text-decoration-none d-flex align-items-center">
                    <div class="sidebar-logo-icon me-2">
                        <i class="fa-solid fa-droplet"></i>
                    </div>
                    <div>
                        <h1 class="sidebar-logo-title mb-0" id="sidebarLabel">DUGO Admin</h1>
                        <span class="sidebar-logo-subtitle">Red Cross &bull; Camarines Sur</span>
                    </div>
                </a>
                <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close"></button>
            </div>

            <nav class="sidebar-nav offcanvas-body">
                <ul class="list-unstyled mb-0">
                    <!-- Overview -->
                    <li class="sidebar-category-header">Overview</li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/dashboard",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/dashboard")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-border-all"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/analytics",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/analytics")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-chart-pie"></i> Reports & analytics
                        </a>
                    </li>

                    <!-- Operations -->
                    <li class="sidebar-category-header">Operations</li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/inventory",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/inventory")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-droplet"></i> Inventory
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/donations",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/donations*")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-vial-circle-check"></i> Donations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/events",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/events")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-calendar"></i> Events
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/appointment-reviews",
                        ), 'attr') ?>" class="nav-link <?= url_is(
    "admin/appointment-reviews*",
)
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-clipboard-check"></i> Appointment reviews
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/recipients",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/recipients")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-hand-holding-heart"></i> Recipients
                        </a>
                    </li>

                    <!-- Administration -->
                    <li class="sidebar-category-header">Administration</li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/donors",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/donors")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-user-group"></i> Donors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/organizations",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/organizations")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-building"></i> Organizations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/questionnaires",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/questionnaires")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-circle-question"></i> Questionnaires
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/accounts",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/accounts")
    ? "active"
    : "" ?>">
                            <i class="fa-solid fa-users-gear"></i> Accounts
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= esc(base_url(
                            "admin/faqs",
                        ), 'attr') ?>" class="nav-link <?= url_is("admin/faqs*")
    ? "active"
    : "" ?>">
                            <i class="fa-regular fa-circle-question"></i> FAQs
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
                    <?= view('partials/notifications_bell') ?>

                    <div class="dropdown">
                        <a href="#" class="profile-dropdown-trigger dropdown-toggle" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="profile-avatar-circle me-2">
                                AO
                            </div>
                            <div class="d-none d-sm-block text-start">
                                <div class="profile-name"><?= esc(
                                    current_user_name() ?? "Admin Operator",
                                ) ?></div>
                                <div class="profile-info">Camarines Sur Chapter</div>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2" aria-labelledby="profileDropdown">
                            <li><a class="dropdown-item" href="<?= esc(base_url(
                                "admin/profile",
                            ), 'attr') ?>"><i class="fa-regular fa-user me-2"></i> Profile</a></li>
                            <li><a class="dropdown-item" href="<?= esc(base_url(
                                "admin/profile",
                            ), 'attr') ?>"><i class="fa-solid fa-gear me-2"></i> Settings</a></li>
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

    <script src="<?= esc(base_url("assets/js/main.js?v=" . filemtime(WRITEPATH . "../public/assets/js/main.js")), 'attr') ?>"></script>
    <script src="<?= esc(base_url("assets/js/notifications-init.js"), 'attr') ?>"></script>
    <script src="<?= esc(base_url("assets/js/admin.js"), 'attr') ?>"></script>
    <script src="<?= esc(base_url(
        "assets/js/plugins/sweetalert2/sweetalert2.min.js",
    ), 'attr') ?>"></script>
    <script src="<?= esc(base_url("assets/js/plugins/sortable/sortable.min.js"), 'attr') ?>" defer></script>

    <?= $this->renderSection("scripts") ?>
</body>
</html>
