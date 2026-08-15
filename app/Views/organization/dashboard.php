<?php declare(strict_types=1);

$organizationName = (string) ($organization["name"] ?? "Organization");
$statusClass = static fn(string $status): string => match ($status) {
    "approved",
    "upcoming",
    "ongoing"
        => "bg-primary bg-opacity-10 text-primary",
    "completed" => "bg-success bg-opacity-10 text-success",
    "pending", "under_review" => "bg-warning bg-opacity-10 text-warning",
    "rejected", "cancelled" => "bg-secondary bg-opacity-10 text-secondary",
    default => "bg-light text-secondary",
};
$statusIconClass = static fn(string $status): string => match ($status) {
    "completed" => "bg-success bg-opacity-10 text-success",
    "pending", "under_review" => "bg-warning bg-opacity-10 text-warning",
    "rejected", "cancelled" => "bg-secondary bg-opacity-10 text-secondary",
    default => "bg-danger bg-opacity-10 text-danger",
};
$statusLabel = static fn(string $status): string => format_label($status);
$formatDate = static fn(?string $value): string => format_date(
    $value,
    "F d, Y",
    "Date pending",
);
$formatTime = static fn(?string $value): string => format_date(
    $value,
    "h:i A",
    "Time pending",
);

$historyPager = is_array($historyPager ?? null)
    ? $historyPager
    : [
        "items" => [],
        "total" => 0,
        "showing" => 0,
        "page" => 1,
        "totalPages" => 1,
    ];
$events = is_array($historyPager["items"] ?? null)
    ? $historyPager["items"]
    : [];
$filters = is_array($filters ?? null) ? $filters : [];

$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === "" || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url("organization/dashboard") .
        ($queryString === "" ? "" : "?" . $queryString);
};

$hasFilters = static function (array $filters): bool {
    foreach (["search", "status", "date_from", "date_to"] as $key) {
        if (($filters[$key] ?? "") !== "") {
            return true;
        }
    }

    return false;
};
?>
<?= $this->extend("layouts/Organization") ?>

<?= $this->section("content") ?>

<div class="d-flex justify-content-between align-items-end mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Dashboard</h2>
        <p class="text-secondary mb-0">Welcome back to your partner portal. Monitor and request your blood drives.</p>
    </div>
</div>

<?php if (! $profileComplete): ?>
<div class="alert alert-warning d-flex align-items-start rounded-4 mb-4 p-3 shadow-sm" role="alert">
    <i class="fa-solid fa-triangle-exclamation me-3 fs-5 mt-1"></i>
    <div class="d-flex justify-content-between align-items-start w-100">
        <div>
            <strong class="small d-block fw-bold mb-1">Complete your organization profile</strong>
            <span class="small">Please fill in all required fields before requesting a blood drive. Blood drive requests require a complete profile for admin verification.</span>
        </div>
        <a href="<?= esc(base_url('organization/profile'), 'attr') ?>" class="btn btn-sm btn-warning fw-semibold text-nowrap ms-3">Complete profile</a>
    </div>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-12 d-flex flex-column gap-4">
        <div class="card card-hero">
            <div class="position-absolute opacity-10 end-0 bottom-0 mb-n4 me-n3" style="font-size: 12rem; pointer-events: none; line-height: 1;">
                <i class="fa-solid fa-droplet text-white"></i>
            </div>

            <div class="position-relative z-1">
                <div class="row align-items-center g-3">
                    <div class="col-12 col-md-8">
                        <span class="badge bg-white bg-opacity-20 text-white px-3 py-1.5 mb-3 fw-semibold small" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                            <i class="fa-solid fa-handshake me-1"></i> <?= esc(
                                strtoupper(
                                    (string) ($organization[
                                        "organization_type"
                                    ] ?? "Co-operative partner"),
                                ),
                            ) ?>
                        </span>
                        <h1 class="fs-2 fw-bold text-white mb-2" style="font-weight: 800; letter-spacing: -0.5px;"><?= esc(
                            $organizationName,
                        ) ?></h1>
                        <p class="mb-0 text-white-75" style="font-size: 0.9rem;">
                            <strong><?= esc(
                                (string) $stats["thisYearDrives"],
                            ) ?></strong> drives organized this year <span class="mx-2 opacity-50">&bull;</span> <strong><?= esc(
    (string) $stats["totalDrives"],
) ?></strong> lifetime drives
                        </p>
                    </div>
                    <div class="col-12 col-md-4 text-md-end">
                        <a href="<?= esc(base_url(
                            "organization/request-drive",
                        ), 'attr') ?>" class="btn btn-light bg-white text-danger border-0 px-4 py-2.5 fw-bold shadow-sm d-inline-flex align-items-center">
                            <i class="fa-regular fa-calendar-plus me-2"></i> Request a drive
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon"><i class="fa-solid fa-calendar-days"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Total events</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc(
                                (string) $stats["totalEvents"],
                            ) ?></span>
                            <span class="text-secondary small fw-semibold">drives</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon stat-icon-secondary"><i class="fa-solid fa-calendar-plus"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Upcoming</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc((string) $stats["upcomingEvents"]) ?></span>
                            <span class="text-secondary small fw-semibold">events</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon stat-icon-secondary"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Appointments</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc(
                                (string) $stats["totalAppointments"],
                            ) ?></span>
                            <span class="text-secondary small fw-semibold">registered</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon"><i class="fa-solid fa-user-check"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Checked in</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc((string) $stats["checkedInDonors"]) ?></span>
                            <span class="text-secondary small fw-semibold">donors</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Event donations</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc(
                                (string) $stats["eventLinkedDonations"],
                            ) ?></span>
                            <span class="text-secondary small fw-semibold">records</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4 col-xl-2">
                <div class="card-stat h-100">
                    <div class="stat-icon stat-icon-secondary"><i class="fa-solid fa-vial-circle-check"></i></div>
                    <div class="stat-content">
                        <span class="stat-label">Available</span>
                        <div class="d-flex align-items-baseline gap-1">
                            <span class="stat-value"><?= esc((string) $stats["availableDonations"]) ?></span>
                            <span class="text-secondary small fw-semibold">donations</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
            <div class="card-body py-3">
                <div class="row g-3 small">
                    <div class="col-6 col-lg-2"><span class="text-secondary">Completed events</span><div class="fw-bold text-dark"><?= esc((string) $stats["completedEvents"]) ?></div></div>
                    <div class="col-6 col-lg-2"><span class="text-secondary">Appointment donations</span><div class="fw-bold text-dark"><?= esc((string) $stats["appointmentDonations"]) ?></div></div>
                    <div class="col-6 col-lg-2"><span class="text-secondary">Walk-in donations</span><div class="fw-bold text-dark"><?= esc((string) $stats["walkInDonations"]) ?></div></div>
                    <div class="col-6 col-lg-2"><span class="text-secondary">Manual donations</span><div class="fw-bold text-dark"><?= esc((string) $stats["manualDonations"]) ?></div></div>
                    <div class="col-6 col-lg-2"><span class="text-secondary">Pending testing</span><div class="fw-bold text-dark"><?= esc((string) $stats["pendingTestingDonations"]) ?></div></div>
                    <div class="col-6 col-lg-2"><span class="text-secondary">Rejected / discarded</span><div class="fw-bold text-dark"><?= esc((string) ((int) $stats["rejectedDonations"] + (int) $stats["discardedDonations"])) ?></div></div>
                </div>
            </div>
        </div>

        <div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h5 fw-bold text-dark mb-0">Event History</h3>
                <span class="badge-soft badge-soft-danger">
                    <i class="fa-solid fa-circle text-danger me-1" style="font-size: 0.35rem; vertical-align: middle;"></i> <?= esc(
                        (string) $stats["activeDrives"],
                    ) ?> active
                </span>
            </div>

            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden">
                <div class="card-header bg-white border-bottom px-4 py-3">
                    <form method="get" action="<?= esc(
                        base_url("organization/dashboard"),
                        "attr",
                    ) ?>" class="w-100 mb-0">
                        <input type="hidden" name="page" value="1">

                        <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center mb-0">
                            <div class="input-group input-group-sm flex-grow-1 max-w-300">
                                <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                                <input type="search" name="search" value="<?= esc(
                                    (string) ($filters["search"] ?? ""),
                                    "attr",
                                ) ?>" class="form-control" placeholder="Search event, location or code...">
                            </div>
                            <button class="btn btn-sm btn-outline-secondary px-3 gap-2 mb-0" type="button" data-bs-toggle="collapse" data-bs-target="#historyFiltersCollapse" aria-expanded="false" aria-controls="historyFiltersCollapse">
                                <i class="fa-solid fa-sliders"></i> Filters
                            </button>
                        </div>

                        <div class="collapse <?= $hasFilters($filters)
                            ? "show"
                            : "" ?>" id="historyFiltersCollapse">
                            <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-md-3">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">Status</label>
                                        <select name="status" class="form-select form-select-sm">
                                            <option value="">All Statuses</option>
                                            <?php
                                            $statuses = [
                                                "pending",
                                                "under_review",
                                                "approved",
                                                "upcoming",
                                                "ongoing",
                                                "completed",
                                                "rejected",
                                                "cancelled",
                                            ];
                                            foreach ($statuses as $statOpt): ?>
                                                <option value="<?= esc(
                                                    $statOpt,
                                                    "attr",
                                                ) ?>" <?= ($filters["status"] ??
    "") ===
$statOpt
    ? "selected"
    : "" ?>>
                                                    <?= esc(
                                                        $statusLabel($statOpt),
                                                    ) ?>
                                                </option>
                                            <?php endforeach;
                                            ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-3">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                        <select name="sort" class="form-select form-select-sm">
                                            <option value="event_date_desc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "event_date_desc"
                                                ? "selected"
                                                : "" ?>>Date Newest</option>
                                            <option value="event_date_asc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "event_date_asc"
                                                ? "selected"
                                                : "" ?>>Date Oldest</option>
                                            <option value="title_asc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "title_asc"
                                                ? "selected"
                                                : "" ?>>Title A-Z</option>
                                            <option value="title_desc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "title_desc"
                                                ? "selected"
                                                : "" ?>>Title Z-A</option>
                                            <option value="status_asc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "status_asc"
                                                ? "selected"
                                                : "" ?>>Status A-Z</option>
                                            <option value="expected_slots_desc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "expected_slots_desc"
                                                ? "selected"
                                                : "" ?>>Capacity High-Low</option>
                                            <option value="expected_slots_asc" <?= ($filters[
                                                "sort"
                                            ] ??
                                                "") ===
                                            "expected_slots_asc"
                                                ? "selected"
                                                : "" ?>>Capacity Low-High</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">From</label>
                                        <input type="date" name="date_from" value="<?= esc(
                                            (string) ($filters["date_from"] ??
                                                ""),
                                            "attr",
                                        ) ?>" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">To</label>
                                        <input type="date" name="date_to" value="<?= esc(
                                            (string) ($filters["date_to"] ??
                                                ""),
                                            "attr",
                                        ) ?>" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12 d-flex gap-2 mt-2">
                                        <button type="submit" class="btn btn-sm btn-danger px-4 fw-semibold mb-0">Apply</button>
                                        <a href="<?= esc(
                                            base_url("organization/dashboard"),
                                            "attr",
                                        ) ?>" class="btn btn-sm btn-outline-secondary px-4 fw-semibold mb-0">Clear</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="table-responsive m-3">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Drive & Location</th>
                                <th>Date & Time</th>
                                <th class="text-center">Donors Hosted</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Donation Records</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <?php
                                $status = (string) $event["status"];
                                $expectedSlots = max(
                                    0,
                                    (int) $event["expected_slots"],
                                );
                                $appointmentCount =
                                    (int) $event["appointment_count"];
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="icon-shape icon-md <?= esc(
                                                $statusIconClass($status),
                                            ) ?> rounded-3">
                                                <i class="fa-solid <?= $status ===
                                                "completed"
                                                    ? "fa-circle-check"
                                                    : "fa-calendar-plus" ?>"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark mb-0.5" style="font-size: 0.9rem;"><?= esc(
                                                    (string) $event["title"],
                                                ) ?></div>
                                                <div class="text-secondary small d-flex align-items-center" style="font-size: 0.75rem;">
                                                    <i class="fa-solid fa-location-dot me-1 text-muted"></i> <?= esc(
                                                        (string) $event[
                                                            "location"
                                                        ],
                                                    ) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="fw-semibold text-dark mb-0.5" style="font-size: 0.85rem;"><?= esc(
                                            $formatDate(
                                                $event["event_date"] ?? null,
                                            ),
                                        ) ?></div>
                                        <div class="text-secondary small" style="font-size: 0.75rem;"><?= esc(
                                            $formatTime(
                                                $event["start_time"] ?? null,
                                            ),
                                        ) ?> - <?= esc(
     $formatTime($event["end_time"] ?? null),
 ) ?></div>
                                    </td>
                                    <td class="py-3 text-center">
                                        <div class="fw-bold text-primary mb-1" style="font-size: 0.85rem;"><?= esc(
                                            (string) $appointmentCount,
                                        ) ?> <span class="text-muted fw-normal small">/ <?= esc(
     (string) $expectedSlots,
 ) ?> registered</span></div>
                                        <div class="text-muted small" style="font-size: 0.7rem;"><?= esc((string) ($event["checked_in_count"] ?? 0)) ?> checked in</div>
                                        <div class="progress mx-auto bg-light" style="height: 5px; width: 110px; border-radius: 3px;">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= esc(
                                                (string) $event[
                                                    "registration_percent"
                                                ],
                                                "attr",
                                            ) ?>%" aria-valuenow="<?= esc(
    (string) $event["registration_percent"],
    "attr",
) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-center">
                                        <span class="badge-soft badge-soft-danger text-xxs <?= esc(
                                            $statusClass($status),
                                        ) ?> px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                                            <?= esc($statusLabel($status)) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 text-center">
                                        <div class="fw-bold text-dark" style="font-size: 0.95rem;"><?= esc(
                                            (string) $event["donation_count"],
                                        ) ?></div>
                                        <div class="text-muted small" style="font-size: 0.7rem;">Apt <?= esc((string) ($event["appointment_donations"] ?? 0)) ?> &middot; Walk-in <?= esc((string) ($event["walk_in_donations"] ?? 0)) ?> &middot; Manual <?= esc((string) ($event["manual_donations"] ?? 0)) ?></div>
                                        <div class="text-muted small" style="font-size: 0.7rem;">Pending <?= esc((string) ($event["pending_testing_donations"] ?? 0)) ?> &middot; Available <?= esc((string) ($event["available_donations"] ?? 0)) ?> &middot; Rej/Disc <?= esc((string) ((int) ($event["rejected_donations"] ?? 0) + (int) ($event["discarded_donations"] ?? 0))) ?></div>
                                    </td>
                                    <td class="pe-4 py-3 text-end">
                                        <?php if ($status === "pending"): ?>
                                            <a href="<?= esc(
                                                base_url(
                                                    "organization/request-drive/" .
                                                        (string) $event["id"] .
                                                        "/edit",
                                                ),
                                                "attr",
                                            ) ?>" class="btn btn-sm btn-outline-danger fw-semibold">
                                                <i class="fa-regular fa-pen-to-square me-1"></i> Edit
                                            </a>
                                        <?php else: ?>
                                            <span class="badge-soft badge-soft-warning px-3 py-2">
                                                <i class="fa-solid fa-lock me-1"></i> Reviewed
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if ($events === []): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-secondary bg-white small">
                                        No blood drive requests or events match<?= $hasFilters(
                                            $filters,
                                        )
                                            ? " the active filters"
                                            : " your organization yet" ?>.
                                        <?php if ($hasFilters($filters)): ?>
                                            <a href="<?= esc(
                                                base_url(
                                                    "organization/dashboard",
                                                ),
                                                'attr',
                                            ) ?>">Clear filters</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                    <span class="text-muted small">Showing <?= esc(
                        (string) $historyPager["showing"],
                    ) ?> of <?= esc(
     (string) $historyPager["total"],
 ) ?> drive requests</span>
                    <div class="d-flex align-items-center gap-3">
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $historyPager[
                            "page"
                        ] <= 1
                            ? "disabled text-muted"
                            : "text-danger" ?>" href="<?= esc(
    $pageUrl(["page" => (int) $historyPager["page"] - 1]),
    "attr",
) ?>">Prev</a>
                        <span class="text-muted small">Page <?= esc(
                            (string) $historyPager["page"],
                        ) ?> of <?= esc(
     (string) $historyPager["totalPages"],
 ) ?></span>
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $historyPager[
                            "page"
                        ] >= (int) $historyPager["totalPages"]
                            ? "disabled text-muted"
                            : "text-danger" ?>" href="<?= esc(
    $pageUrl(["page" => (int) $historyPager["page"] + 1]),
    "attr",
) ?>">Next</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
