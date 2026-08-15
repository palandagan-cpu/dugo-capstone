<?php declare(strict_types=1);

$layout = (string) ($layout ?? "layouts/Admin");
$basePath = (string) ($basePath ?? "/admin/donations");
$recordPath = (string) ($recordPath ?? "/admin/donations/record");
$readyPager = is_array($readyAppointments ?? null)
    ? $readyAppointments
    : [
        "items" => [],
        "total" => 0,
        "showing" => 0,
        "page" => 1,
        "totalPages" => 1,
    ];
$pendingPager = is_array($pendingDonations ?? null)
    ? $pendingDonations
    : [
        "items" => [],
        "total" => 0,
        "showing" => 0,
        "page" => 1,
        "totalPages" => 1,
    ];
$readyAppointments = is_array($readyPager["items"] ?? null)
    ? $readyPager["items"]
    : [];
$pendingDonations = is_array($pendingPager["items"] ?? null)
    ? $pendingPager["items"]
    : [];
$readyFilters = is_array($readyFilters ?? null) ? $readyFilters : [];
$pendingFilters = is_array($pendingFilters ?? null) ? $pendingFilters : [];
$eventOptions = is_array($eventOptions ?? null) ? $eventOptions : [];
$donorOptions = is_array($donorOptions ?? null) ? $donorOptions : [];
$bloodTypes = is_array($bloodTypes ?? null)
    ? $bloodTypes
    : blood_types();
$currentReturnPath = "/" . trim(uri_string(), "/");
$currentReturnPath .=
    (string) ($_SERVER["QUERY_STRING"] ?? "") === ""
        ? ""
        : "?" . (string) $_SERVER["QUERY_STRING"];

$activeTab = "appointment";
if (
    session()->getFlashdata("errors") !== null ||
    old("source_type") !== null ||
    old("donor_mode") !== null
) {
    $activeTab = "direct";
}

$formatDate = static fn(
    ?string $value,
    string $format = "M d, Y h:i A",
): string => format_date($value, $format, "Not set");

$donorName = static function (array $row): string {
    $name = trim(
        (string) ($row["first_name"] ?? "") .
            " " .
            (string) ($row["last_name"] ?? ""),
    );

    return $name === "" ? "Donor profile" : $name;
};

$sourceLabel = static function (?string $source): string {
    return match ($source) {
        "walk_in" => "Walk-in",
        "manual" => "Manual",
        default => "Appointment",
    };
};

$queryParams = $queryParams ?? [];
$hiddenQueryInputs = static function (string $excludePrefix) use ($queryParams): string {
    $html = "";

    foreach ($queryParams as $key => $value) {
        if (
            !is_scalar($value) ||
            str_starts_with((string) $key, $excludePrefix)
        ) {
            continue;
        }

        $html .=
            '<input type="hidden" name="' .
            esc((string) $key, "attr") .
            '" value="' .
            esc((string) $value, "attr") .
            '">';
    }

    return $html;
};

$hasFilters = static function (array $filters): bool {
    foreach (
        ["search", "blood_type", "event_id", "date_from", "date_to"]
        as $key
    ) {
        if (($filters[$key] ?? "") !== "" && ($filters[$key] ?? 0) !== 0) {
            return true;
        }
    }

    return false;
};

$eventSelect = static function (
    array $events,
    string $name = "event_id",
): void {
    ?>
    <select name="<?= esc($name, "attr") ?>" class="form-select form-select-sm">
        <option value="0">No event / chapter office</option>
        <?php foreach ($events as $event): ?>
            <option value="<?= esc((string) $event["id"], "attr") ?>"><?= esc(
    (string) $event["title"],
) .
    (empty($event["event_date"])
        ? ""
        : " &middot; " . esc((string) $event["event_date"])) ?></option>
        <?php endforeach; ?>
    </select>
<?php
};

$donorSelect = static function (array $donors): void {
    ?>
    <select name="donor_profile_id" class="form-select form-select-sm" data-required-when-active="true">
        <option value="">Choose an existing donor</option>
        <?php foreach ($donors as $donor): ?>
            <?php $name = trim(
                (string) ($donor["first_name"] ?? "") .
                    " " .
                    (string) ($donor["last_name"] ?? ""),
            ); ?>
            <option value="<?= esc((string) $donor["id"], "attr") ?>"><?= esc(
    $name === "" ? "Donor profile" : $name,
) ?> &middot; <?= esc((string) ($donor["donor_code"] ?? "No code")) .
     (empty($donor["blood_type"])
         ? ""
         : " &middot; " . esc((string) $donor["blood_type"])) ?></option>
        <?php endforeach; ?>
    </select>
<?php
};

$bloodSelect = static function (
    array $bloodTypes,
    string $selected = "",
): void {
    ?>
    <select name="blood_type" class="form-select form-select-sm">
        <?php foreach ($bloodTypes as $bloodType): ?>
            <option value="<?= esc(
                (string) $bloodType,
                "attr",
            ) ?>" <?= $selected === (string) $bloodType
    ? "selected"
    : "" ?>><?= esc((string) $bloodType) ?></option>
        <?php endforeach; ?>
    </select>
<?php
};

$pageUrl = static function (array $overrides) use ($basePath, $queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === "" || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url(trim($basePath, "/")) .
        ($queryString === "" ? "" : "?" . $queryString);
};
?>
<?= $this->extend($layout) ?>

<?= $this->section("content") ?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Donations</h2>
    <p class="text-secondary mb-0">Record appointment, walk-in, and manual donations into testing. Inventory changes only after a donation is marked available.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card-stat"><div class="stat-icon"><i class="fa-solid fa-user-check"></i></div><div class="stat-content"><span class="stat-label">Ready to record</span><span class="stat-value"><?= esc(
            (string) $readyPager["total"],
        ) ?></span></div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat"><div class="stat-icon stat-icon-secondary"><i class="fa-solid fa-person-walking"></i></div><div class="stat-content"><span class="stat-label">Direct sources</span><span class="stat-value">Walk-in / Manual</span></div></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card-stat"><div class="stat-icon"><i class="fa-solid fa-vial-circle-check"></i></div><div class="stat-content"><span class="stat-label">Pending testing</span><span class="stat-value"><?= esc(
            (string) $pendingPager["total"],
        ) ?></span></div></div>
    </div>
</div>

<div class="row g-4 align-items-start">
    <div class="col-12 col-xl-7">
        <div class="nav nav-pills segmented-control mb-4" id="record-tabs" role="tablist">
            <button class="nav-link w-100 <?= $activeTab === "appointment" ? "active" : "" ?>" id="appointment-tab" data-bs-toggle="pill" data-bs-target="#panel-appointment" type="button" role="tab" aria-controls="panel-appointment" aria-selected="<?= $activeTab === "appointment" ? "true" : "false" ?>">
                <i class="fa-solid fa-calendar-check me-2"></i>Appointments Queue
            </button>
            <button class="nav-link w-100 <?= $activeTab === "direct" ? "active" : "" ?>" id="direct-tab" data-bs-toggle="pill" data-bs-target="#panel-direct" type="button" role="tab" aria-controls="panel-direct" aria-selected="<?= $activeTab === "direct" ? "true" : "false" ?>">
                <i class="fa-solid fa-circle-plus me-2"></i>Direct Entry
            </button>
        </div>

        <div class="tab-content" id="record-tabs-content">
            <div id="panel-appointment" class="tab-pane fade <?= $activeTab === "appointment" ? "show active" : "" ?>" role="tabpanel" aria-labelledby="appointment-tab">
            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden mb-4">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Ready to Record</h5>
                        <p class="text-secondary small mb-0">Checked-in appointments only. Recording completes the appointment and creates a pending-testing donation.</p>
                    </div>
                </div>
                <form method="get" action="<?= esc(
                    base_url(trim($basePath, "/")),
                    "attr",
                ) ?>" class="w-100">
                    <?= $hiddenQueryInputs("ready_") ?>
                    <input type="hidden" name="ready_page" value="1">
                    <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center">
                        <div class="input-group input-group-sm flex-grow-1 max-w-320">
                            <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                            <input type="search" name="ready_search" value="<?= esc(
                                (string) ($readyFilters["search"] ?? ""),
                                "attr",
                            ) ?>" class="form-control" placeholder="Search donor, code, or event">
                        </div>
                        <button class="btn btn-sm btn-outline-secondary px-3 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#readyFiltersCollapse" aria-expanded="false" aria-controls="readyFiltersCollapse">
                            <i class="fa-solid fa-sliders me-1"></i> Filters
                        </button>
                        <button class="btn btn-sm btn-danger px-3 fw-semibold" type="submit">Apply</button>
                    </div>
                    <div class="collapse <?= $hasFilters($readyFilters)
                        ? "show"
                        : "" ?>" id="readyFiltersCollapse">
                        <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-3">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Blood</label>
                                    <select name="ready_blood_type" class="form-select form-select-sm">
                                        <option value="">All</option>
                                        <?php foreach (
                                            $bloodTypes
                                            as $bloodType
                                        ): ?>
                                            <option value="<?= esc(
                                                (string) $bloodType,
                                                "attr",
                                            ) ?>" <?= (string) ($readyFilters[
    "blood_type"
] ?? "") === (string) $bloodType
    ? "selected"
    : "" ?>><?= esc((string) $bloodType) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Event</label>
                                    <select name="ready_event_id" class="form-select form-select-sm">
                                        <option value="0">All events</option>
                                        <?php foreach (
                                            $eventOptions
                                            as $event
                                        ): ?>
                                            <option value="<?= esc(
                                                (string) $event["id"],
                                                "attr",
                                            ) ?>" <?= (int) ($readyFilters[
    "event_id"
] ?? 0) === (int) $event["id"]
    ? "selected"
    : "" ?>><?= esc((string) $event["title"]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                    <select name="ready_sort" class="form-select form-select-sm">
                                        <option value="checked_in_oldest" <?= (string) ($readyFilters[
                                            "sort"
                                        ] ?? "") === "checked_in_oldest"
                                            ? "selected"
                                            : "" ?>>Checked in oldest</option>
                                        <option value="checked_in_newest" <?= (string) ($readyFilters[
                                            "sort"
                                        ] ?? "") === "checked_in_newest"
                                            ? "selected"
                                            : "" ?>>Checked in newest</option>
                                        <option value="donor_asc" <?= (string) ($readyFilters[
                                            "sort"
                                        ] ?? "") === "donor_asc"
                                            ? "selected"
                                            : "" ?>>Donor A-Z</option>
                                        <option value="event_asc" <?= (string) ($readyFilters[
                                            "sort"
                                        ] ?? "") === "event_asc"
                                            ? "selected"
                                            : "" ?>>Event A-Z</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">From</label>
                                    <input type="date" name="ready_date_from" value="<?= esc(
                                        (string) ($readyFilters["date_from"] ??
                                            ""),
                                        "attr",
                                    ) ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">To</label>
                                    <input type="date" name="ready_date_to" value="<?= esc(
                                        (string) ($readyFilters["date_to"] ??
                                            ""),
                                        "attr",
                                    ) ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 col-md-4 d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold">Apply filters</button>
                                    <a href="<?= esc(
                                        base_url(trim($basePath, "/")),
                                        "attr",
                                    ) ?>" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="table-responsive max-h-480 overflow-y-auto">
                <table class="table align-middle mb-0 min-w-720">
                    <thead>
                        <tr class="bg-light text-muted text-xxs text-uppercase letter-wider">
                            <th class="px-4 py-2.5">Donor</th>
                            <th class="px-3 py-2.5">Event</th>
                            <th class="px-3 py-2.5">Blood</th>
                            <th class="px-4 py-2.5 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($readyAppointments as $appointment): ?>
                        <?php $defaultBloodType =
                            (string) ($appointment["blood_type"] ?? ""); ?>
                        <tr>
                            <td class="px-4 py-3">
                                <div class="fw-bold text-dark"><?= esc(
                                    $donorName($appointment),
                                ) ?></div>
                                <div class="text-secondary small"><?= esc(
                                    (string) ($appointment["donor_code"] ??
                                        "No donor code"),
                                ) ?> &middot; <?= esc(
     (string) ($appointment["appointment_code"] ?? "No appointment code"),
 ) ?></div>
                                <div class="text-muted text-xs">Checked in <?= esc(
                                    $formatDate(
                                        $appointment["checked_in_at"] ?? null,
                                    ),
                                ) ?></div>
                            </td>
                            <td class="px-3 py-3">
                                <div class="fw-semibold text-dark small"><?= esc(
                                    (string) ($appointment["event_title"] ??
                                        "Blood drive"),
                                ) ?></div>
                                <div class="text-secondary text-xs"><?= esc(
                                    (string) ($appointment["event_location"] ??
                                        "Location pending"),
                                ) ?></div>
                            </td>
                            <td class="px-3 py-3"><span class="badge-soft badge-soft-secondary"><?= esc(
                                $defaultBloodType === ""
                                    ? "Unknown"
                                    : $defaultBloodType,
                            ) ?></span></td>
                            <td class="px-4 py-3 text-end">
                                <button class="btn btn-sm btn-outline-danger fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#record-appointment-<?= esc(
                                    (string) $appointment["id"],
                                    "attr",
                                ) ?>">Record</button>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="4" class="p-0 border-0">
                                <div class="collapse" id="record-appointment-<?= esc(
                                    (string) $appointment["id"],
                                    "attr",
                                ) ?>">
                                    <div class="bg-light bg-opacity-25 border-top p-3">
                                        <form action="<?= esc(
                                            base_url(trim($recordPath, "/")),
                                            "attr",
                                        ) ?>" method="post" class="row g-3 align-items-end" data-confirm="true" data-confirm-title="Record this appointment donation?" data-confirm-text="This creates a pending-testing donation and completes the checked-in appointment." data-confirm-icon="question" data-confirm-button="Record donation">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="<?= esc(
                                                $currentReturnPath,
                                                "attr",
                                            ) ?>">
                                            <input type="hidden" name="source_type" value="appointment">
                                            <input type="hidden" name="appointment_id" value="<?= esc(
                                                (string) $appointment["id"],
                                                "attr",
                                            ) ?>">
                                            <div class="col-6 col-md-2"><label class="form-label text-muted text-xs fw-semibold mb-1">Blood type</label><?php $bloodSelect(
                                                $bloodTypes,
                                                $defaultBloodType,
                                            ); ?></div>
                                            <div class="col-6 col-md-2"><label class="form-label text-muted text-xs fw-semibold mb-1">Units</label><input type="number" name="units" class="form-control form-control-sm" min="1" value="1"></div>
                                            <div class="col-12 col-md-5"><label class="form-label text-muted text-xs fw-semibold mb-1">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm" maxlength="1000" placeholder="Optional note"></div>
                                            <div class="col-12 col-md-3"><button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold">Save Donation</button></div>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($readyAppointments === []): ?>
                        <tr><td colspan="4" class="text-center py-5 text-secondary small">No checked-in appointments are ready to record.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc(
                    (string) $readyPager["showing"],
                ) ?> of <?= esc((string) $readyPager["total"]) ?></span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $readyPager[
                        "page"
                    ] <= 1
                        ? "disabled text-muted"
                        : "text-danger" ?>" href="<?= esc(
    $pageUrl(["ready_page" => (int) $readyPager["page"] - 1]),
    "attr",
) ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc(
                        (string) $readyPager["page"],
                    ) ?> of <?= esc(
     (string) $readyPager["totalPages"],
 ) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $readyPager[
                        "page"
                    ] >= (int) $readyPager["totalPages"]
                        ? "disabled text-muted"
                        : "text-danger" ?>" href="<?= esc(
    $pageUrl(["ready_page" => (int) $readyPager["page"] + 1]),
    "attr",
) ?>">Next</a>
                </div>
            </div>
        </div>
        </div>

        <div id="panel-direct" class="tab-pane fade <?= $activeTab === "direct" ? "show active" : "" ?>" role="tabpanel" aria-labelledby="direct-tab">
            <div class="row g-4">
                <div class="col-12">
                    <div class="card border border-light-subtle rounded-4 bg-white shadow-sm">
                    <div class="card-header bg-white border-bottom px-4 py-3">
                        <h5 class="fw-bold text-dark mb-1">Record Direct Donation</h5>
                        <p class="text-secondary small mb-0">Record on-site walk-in donations or historical manual records.</p>
                    </div>
                    <div class="card-body px-4 py-3">
                        <form action="<?= esc(
                            base_url(trim($recordPath, "/")),
                            "attr",
                        ) ?>" method="post" class="row g-3" data-donor-mode-form="true" data-confirm="true" data-confirm-title="Record this donation?" data-confirm-text="This creates a pending-testing donation. Inventory will not change yet." data-confirm-icon="question" data-confirm-button="Record donation">
                            <?= csrf_field() ?>
                            <input type="hidden" name="return_to" value="<?= esc(
                                $currentReturnPath,
                                "attr",
                            ) ?>">

                            <div class="col-12">
                                <label class="form-label text-muted text-xs fw-semibold mb-2">Donation type</label>
                                <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Choose donation type">
                                    <input class="btn-check" type="radio" name="source_type" id="source-walk-in" value="walk_in" checked>
                                    <label class="btn btn-outline-secondary fw-semibold" for="source-walk-in">
                                        <i class="fa-solid fa-person-walking me-1"></i> Walk-in
                                    </label>
                                    <input class="btn-check" type="radio" name="source_type" id="source-manual" value="manual">
                                    <label class="btn btn-outline-secondary fw-semibold" for="source-manual">
                                        <i class="fa-solid fa-file-signature me-1"></i> Manual (Historical)
                                    </label>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label text-muted text-xs fw-semibold mb-2">Donor source</label>
                                <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Choose donor source">
                                    <input class="btn-check" type="radio" name="donor_mode" id="donor-existing" value="existing" checked>
                                    <label class="btn btn-outline-secondary fw-semibold" for="donor-existing">
                                        <i class="fa-solid fa-id-card me-1"></i> Existing profile
                                    </label>
                                    <input class="btn-check" type="radio" name="donor_mode" id="donor-new" value="new">
                                    <label class="btn btn-outline-secondary fw-semibold" for="donor-new">
                                        <i class="fa-solid fa-user-plus me-1"></i> New profile-only donor
                                    </label>
                                </div>
                                <div class="form-text text-secondary">Choose one path. The fields below will adjust to match.</div>
                            </div>

                            <div class="col-12" data-donor-mode-panel="existing">
                                <div class="row g-2 align-items-end">
                                    <div class="col-12 col-lg-7">
                                        <label class="form-label text-muted text-xs fw-semibold mb-1">Existing donor</label>
                                        <?php $donorSelect($donorOptions); ?>
                                    </div>
                                    <div class="col-12 col-lg-5">
                                        <div class="text-secondary small bg-light rounded-3 px-3 py-2">Use this when the donor already has a profile. No new profile will be created.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 d-none" data-donor-mode-panel="new" aria-hidden="true">
                                <div class="row g-2">
                                    <div class="col-12">
                                        <div class="text-secondary small bg-light rounded-3 px-3 py-2">Creates a profile-only donor: no login, no portal access, and no QR token.</div>
                                    </div>
                                    <div class="col-12 col-md-6"><label class="form-label text-muted text-xs fw-semibold mb-1">First name</label><input type="text" name="first_name" class="form-control form-control-sm" maxlength="80" data-required-when-active="true" disabled></div>
                                    <div class="col-12 col-md-6"><label class="form-label text-muted text-xs fw-semibold mb-1">Last name</label><input type="text" name="last_name" class="form-control form-control-sm" maxlength="80" data-required-when-active="true" disabled></div>
                                    <div class="col-12 col-md-6"><label class="form-label text-muted text-xs fw-semibold mb-1">Contact number</label><input type="text" name="contact_number" class="form-control form-control-sm" maxlength="40" disabled></div>
                                    <div class="col-12 col-md-6"><label class="form-label text-muted text-xs fw-semibold mb-1">Address</label><input type="text" name="address" class="form-control form-control-sm" maxlength="255" disabled></div>
                                </div>
                            </div>

                            <div class="col-12 col-md-6"><label class="form-label text-muted text-xs fw-semibold mb-1">Event</label><?php $eventSelect(
                                $eventOptions,
                            ); ?></div>
                            <div class="col-12 col-md-6 d-none" data-source-type-panel="manual"><label class="form-label text-muted text-xs fw-semibold mb-1">Donation date</label><input type="date" name="donation_date" class="form-control form-control-sm" disabled></div>
                            <div class="col-6 col-md-3"><label class="form-label text-muted text-xs fw-semibold mb-1">Blood type</label><?php $bloodSelect(
                                $bloodTypes,
                            ); ?></div>
                            <div class="col-6 col-md-3"><label class="form-label text-muted text-xs fw-semibold mb-1">Units</label><input type="number" name="units" class="form-control form-control-sm" min="1" value="1"></div>
                            <div class="col-12 col-md-9"><label class="form-label text-muted text-xs fw-semibold mb-1 remarks-label">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm" maxlength="1000" placeholder="Optional note"></div>
                            <div class="col-12 col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-danger btn-sm w-100 fw-semibold submit-btn">Record Donation</button></div>
                        </form>
                    </div>
                </div>
        </div>
        </div>
        </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm overflow-hidden">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                    <div>
                        <h5 class="fw-bold text-dark mb-1">Pending Testing</h5>
                        <p class="text-secondary small mb-0">Only donations marked available will post to inventory.</p>
                    </div>
                </div>
                <form method="get" action="<?= esc(
                    base_url(trim($basePath, "/")),
                    "attr",
                ) ?>" class="w-100">
                    <?= $hiddenQueryInputs("pending_") ?>
                    <input type="hidden" name="pending_page" value="1">
                    <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center">
                        <div class="input-group input-group-sm flex-grow-1 max-w-320">
                            <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                            <input type="search" name="pending_search" value="<?= esc(
                                (string) ($pendingFilters["search"] ?? ""),
                                "attr",
                            ) ?>" class="form-control" placeholder="Search donor, donation code, or event">
                        </div>
                        <button class="btn btn-sm btn-outline-secondary px-3 fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#pendingFiltersCollapse" aria-expanded="false" aria-controls="pendingFiltersCollapse">
                            <i class="fa-solid fa-sliders me-1"></i> Filters
                        </button>
                        <button class="btn btn-sm btn-danger px-3 fw-semibold" type="submit">Apply</button>
                    </div>
                    <div class="collapse <?= $hasFilters($pendingFilters)
                        ? "show"
                        : "" ?>" id="pendingFiltersCollapse">
                        <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                            <div class="row g-2 align-items-end">
                                <div class="col-6">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Blood</label>
                                    <select name="pending_blood_type" class="form-select form-select-sm">
                                        <option value="">All</option>
                                        <?php foreach (
                                            $bloodTypes
                                            as $bloodType
                                        ): ?>
                                            <option value="<?= esc(
                                                (string) $bloodType,
                                                "attr",
                                            ) ?>" <?= (string) ($pendingFilters[
    "blood_type"
] ?? "") === (string) $bloodType
    ? "selected"
    : "" ?>><?= esc((string) $bloodType) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                    <select name="pending_sort" class="form-select form-select-sm">
                                        <option value="created_newest" <?= (string) ($pendingFilters[
                                            "sort"
                                        ] ?? "") === "created_newest"
                                            ? "selected"
                                            : "" ?>>Newest</option>
                                        <option value="created_oldest" <?= (string) ($pendingFilters[
                                            "sort"
                                        ] ?? "") === "created_oldest"
                                            ? "selected"
                                            : "" ?>>Oldest</option>
                                        <option value="donor_asc" <?= (string) ($pendingFilters[
                                            "sort"
                                        ] ?? "") === "donor_asc"
                                            ? "selected"
                                            : "" ?>>Donor A-Z</option>
                                        <option value="blood_type_asc" <?= (string) ($pendingFilters[
                                            "sort"
                                        ] ?? "") === "blood_type_asc"
                                            ? "selected"
                                            : "" ?>>Blood type</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">Event</label>
                                    <select name="pending_event_id" class="form-select form-select-sm">
                                        <option value="0">All events</option>
                                        <?php foreach (
                                            $eventOptions
                                            as $event
                                        ): ?>
                                            <option value="<?= esc(
                                                (string) $event["id"],
                                                "attr",
                                            ) ?>" <?= (int) ($pendingFilters[
    "event_id"
] ?? 0) === (int) $event["id"]
    ? "selected"
    : "" ?>><?= esc((string) $event["title"]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">From</label>
                                    <input type="date" name="pending_date_from" value="<?= esc(
                                        (string) ($pendingFilters[
                                            "date_from"
                                        ] ?? ""),
                                        "attr",
                                    ) ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-6">
                                    <label class="form-label text-muted text-xs fw-semibold mb-1">To</label>
                                    <input type="date" name="pending_date_to" value="<?= esc(
                                        (string) ($pendingFilters["date_to"] ??
                                            ""),
                                        "attr",
                                    ) ?>" class="form-control form-control-sm">
                                </div>
                                <div class="col-12 d-flex gap-2">
                                    <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold">Apply filters</button>
                                    <a href="<?= esc(
                                        base_url(trim($basePath, "/")),
                                        "attr",
                                    ) ?>" class="btn btn-sm btn-outline-secondary w-100 fw-semibold">Clear</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="max-h-480 overflow-y-auto">
                <div class="list-group list-group-flush">
                    <?php foreach ($pendingDonations as $donation): ?>
                        <div class="list-group-item px-4 py-3 border-0 border-bottom border-light-subtle bg-transparent">
                            <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
                                <div>
                                    <div class="fw-bold text-dark"><?= esc(
                                        $donorName($donation),
                                    ) ?></div>
                                    <div class="text-secondary small"><?= esc(
                                        (string) ($donation["donation_code"] ??
                                            "No donation code"),
                                    ) ?> &middot; <?= esc(
     $sourceLabel((string) ($donation["source_type"] ?? "appointment")),
 ) ?></div>
                                    <div class="text-muted text-xs"><?= esc(
                                        (string) ($donation[
                                            "appointment_code"
                                        ] ?? "No appointment"),
                                    ) ?> &middot; <?= esc(
     (string) ($donation["event_title"] ?? "No event"),
 ) ?></div>
                                    <div class="text-muted text-xs">Recorded by <?= esc(
                                        $recordedByLabels[$donation['recorded_by'] ?? null] ?? 'Unassigned',
                                    ) ?> &middot; <?= esc(
     (string) ($donation["recorded_at"] ??
         ($donation["created_at"] ?? "No date")),
 ) ?></div>
                                </div>
                                <div class="text-end">
                                    <span class="badge-soft badge-soft-warning">PENDING TESTING</span>
                                    <div class="fw-bold text-dark small mt-2"><?= esc(
                                        (string) ($donation["blood_type"] ??
                                            "Unknown"),
                                    ) ?> &middot; <?= esc(
     (string) ($donation["units"] ?? 1),
 ) ?> unit<?= (int) ($donation["units"] ?? 1) === 1 ? "" : "s" ?></div>
                                </div>
                            </div>
                            <?php if (
                                (string) ($donation["remarks"] ?? "") !== ""
                            ): ?>
                                <div class="text-secondary small bg-light rounded p-2 mb-2"><?= esc(
                                    (string) $donation["remarks"],
                                ) ?></div>
                            <?php endif; ?>

                            <div class="text-end mt-2">
                                <button class="btn btn-sm btn-outline-warning fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#review-<?= esc(
                                    (string) $donation["id"],
                                    "attr",
                                ) ?>">Review results</button>
                            </div>

                            <div class="collapse" id="review-<?= esc(
                                (string) $donation["id"],
                                "attr",
                            ) ?>">
                                <div class="bg-light border border-light-subtle rounded-3 p-3 mt-3">
                                    <form action="<?= esc(
                                        base_url(
                                            trim($basePath, "/") .
                                                "/" .
                                                (int) $donation["id"] .
                                                "/status",
                                        ),
                                        "attr",
                                    ) ?>" method="post" class="row g-2 align-items-end" data-confirm="true" data-confirm-title="Update testing status?" data-confirm-text="This donation will leave the pending-testing queue." data-confirm-icon="question" data-confirm-button="Update status">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="return_to" value="<?= esc(
                                            $currentReturnPath,
                                            "attr",
                                        ) ?>">
                                        <div class="col-12"><label class="form-label text-muted text-xs fw-semibold mb-1">Testing remarks</label><input type="text" name="remarks" class="form-control form-control-sm" maxlength="1000" placeholder="Optional lab notes"></div>
                                        <div class="col-4"><button type="submit" name="status" value="available" class="btn btn-sm btn-danger w-100 fw-semibold text-xxs py-1.5" data-confirm-title="Mark donation available?" data-confirm-text="This adds tested units to usable inventory once." data-confirm-button="Mark available">Available</button></div>
                                        <div class="col-4"><button type="submit" name="status" value="rejected" class="btn btn-sm btn-outline-secondary w-100 fw-semibold text-xxs py-1.5" data-confirm-title="Reject this donation?" data-confirm-text="Inventory will not change." data-confirm-button="Reject donation">Reject</button></div>
                                        <div class="col-4"><button type="submit" name="status" value="discarded" class="btn btn-sm btn-outline-danger w-100 fw-semibold text-xxs py-1.5" data-confirm-title="Discard this donation?" data-confirm-text="Inventory will not change." data-confirm-button="Discard donation">Discard</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($pendingDonations === []): ?>
                        <div class="text-center text-secondary py-5 bg-white small">No donations are pending testing.</div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                <span class="text-muted small">Showing <?= esc(
                    (string) $pendingPager["showing"],
                ) ?> of <?= esc((string) $pendingPager["total"]) ?></span>
                <div class="d-flex align-items-center gap-3">
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $pendingPager[
                        "page"
                    ] <= 1
                        ? "disabled text-muted"
                        : "text-danger" ?>" href="<?= esc(
    $pageUrl(["pending_page" => (int) $pendingPager["page"] - 1]),
    "attr",
) ?>">Prev</a>
                    <span class="text-muted small">Page <?= esc(
                        (string) $pendingPager["page"],
                    ) ?> of <?= esc(
     (string) $pendingPager["totalPages"],
 ) ?></span>
                    <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $pendingPager[
                        "page"
                    ] >= (int) $pendingPager["totalPages"]
                        ? "disabled text-muted"
                        : "text-danger" ?>" href="<?= esc(
    $pageUrl(["pending_page" => (int) $pendingPager["page"] + 1]),
    "attr",
) ?>">Next</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<?= $this->endSection() ?>
