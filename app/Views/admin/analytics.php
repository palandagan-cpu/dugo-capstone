<?php declare(strict_types=1) ?>
<?= $this->extend("layouts/Admin") ?>

<?php
$calendarQueryString = http_build_query($calendarQuery);
$calendarUrl =
    base_url("admin/analytics/calendar-json") .
    ($calendarQueryString === "" ? "" : "?" . $calendarQueryString);
$countList = static function (array $counts): string {
    if ($counts === []) {
        return '<span class="text-secondary">No matching records</span>';
    }
    $html = "";
    foreach ($counts as $label => $value) {
        $html .=
            '<span class="badge rounded-pill text-bg-light border me-1 mb-1">' .
            esc(format_label((string) $label)) .
            ": " .
            esc((string) $value) .
            "</span>";
    }
    return $html;
};
$pageLink = static function (string $pageKey, int $page) use (
    $reportQueries,
): string {
    $report = str_replace("_page", "", $pageKey);
    $params = $reportQueries[$report] ?? [];

    $params[$pageKey] = $page;
    return current_url() . "?" . http_build_query($params) . "#tab-" . $report;
};
$reportExportUrl = static function (string $report, string $format) use (
    $reportQueries,
): string {
    $queryString = http_build_query($reportQueries[$report] ?? []);
    return base_url("admin/analytics/export/" . $report . "/" . $format) .
        ($queryString === "" ? "" : "?" . $queryString);
};
?>

<?= $this->section("styles") ?>
<link rel="stylesheet" href="<?= esc(base_url("assets/js/plugins/calendar.css"), 'attr') ?>">
<?= $this->endSection() ?>

<?= $this->section("content") ?>
<div class="report-shell">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Reports & analytics</h2>
            <p class="text-secondary mb-0">Live operational reports for donors, appointments, donations, stock, requests, organizations, and events.</p>
        </div>
        <div class="report-actions d-flex flex-wrap gap-2 align-items-start">
            <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print current report
            </button>
            <div class="dropdown">
                <button class="btn btn-sm btn-danger fw-semibold dropdown-toggle" data-bs-toggle="dropdown" type="button">
                    <i class="fa-solid fa-download me-1"></i> Export
                </button>
                <div class="dropdown-menu dropdown-menu-end shadow border-0">
                    <?php foreach ($reports as $report): ?>
                        <h6 class="dropdown-header"><?= esc(
                            ucwords($report),
                        ) ?></h6>
                        <a class="dropdown-item" href="<?= esc(
                            $reportExportUrl($report, "pdf"),
                            'attr',
                        ) ?>">PDF</a>
                        <a class="dropdown-item" href="<?= esc(
                            $reportExportUrl($report, "xlsx"),
                            'attr',
                        ) ?>">XLSX</a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <form class="report-filters report-filter-panel p-3 mb-4" method="get" action="<?= esc(current_url(), 'attr') ?>">
        <?php foreach ($reportQueries as $reportQuery): ?>
            <?php foreach ($reportQuery as $key => $value): ?>
                <?php if (!in_array($key, ["date_from", "date_to"], true)): ?>
                    <input type="hidden" name="<?= esc(
                        (string) $key,
                    ) ?>" value="<?= esc((string) $value) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php foreach ($calendarQuery as $key => $value): ?>
            <?php if (!in_array($key, ["date_from", "date_to"], true)): ?>
                <input type="hidden" name="<?= esc(
                    (string) $key,
                ) ?>" value="<?= esc((string) $value) ?>">
            <?php endif; ?>
        <?php endforeach; ?>
        <div class="row g-3 align-items-end">
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">From</label>
                <input type="date" name="date_from" value="<?= esc(
                    $dateFilters["date_from"],
                ) ?>" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label text-xs fw-bold text-uppercase text-secondary">To</label>
                <input type="date" name="date_to" value="<?= esc(
                    $dateFilters["date_to"],
                ) ?>" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-lg-4 d-flex gap-2">
                <button class="btn btn-sm btn-danger fw-semibold px-3" type="submit">Apply date range</button>
                <a class="btn btn-sm btn-outline-secondary fw-semibold px-3" href="<?= esc(base_url(
                    "admin/analytics",
                ), 'attr') ?>">Reset</a>
            </div>
        </div>
    </form>

    <div class="report-print-header">
        <h1 class="h4 fw-bold mb-1">DUGO Reports & Analytics</h1>
        <p class="mb-1">Generated <?= esc($generatedAt) ?> by <?= esc(
     $generatedBy,
 ) ?></p>
        <p class="text-secondary">
            Date: <?= esc($dateFilters["date_from"] ?: "Any") ?> to <?= esc(
     $dateFilters["date_to"] ?: "Any",
 ) ?>
        </p>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach (
            [
                ["Donors", $data["overview"]["donors"], "fa-user-group"],
                [
                    "Appointments",
                    $data["overview"]["appointments"],
                    "fa-calendar-check",
                ],
                [
                    "Collected units",
                    $data["overview"]["collected_units"],
                    "fa-droplet",
                ],
                [
                    "Usable stock",
                    $data["overview"]["usable_inventory"],
                    "fa-boxes-stacked",
                ],
                [
                    "Pending testing",
                    $data["overview"]["pending_testing_units"],
                    "fa-vial-circle-check",
                ],
                [
                    "Requests",
                    $data["overview"]["requests"],
                    "fa-hand-holding-heart",
                ],
                [
                    "Fulfilled units",
                    $data["overview"]["fulfilled_units"],
                    "fa-truck-medical",
                ],
                ["Events", $data["overview"]["events"], "fa-map-location-dot"],
            ]
            as $card
        ): ?>
            <div class="col-6 col-lg-3">
                <div class="card-stat h-100">
                    <div class="stat-icon"><i class="fa-solid <?= esc(
                        $card[2],
                    ) ?>"></i></div>
                    <div class="stat-content">
                        <span class="stat-label"><?= esc(
                            (string) $card[0],
                        ) ?></span>
                        <span class="stat-value"><?= esc(
                            number_format((int) $card[1]),
                        ) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <ul class="report-tabs nav nav-pills gap-2 mb-3" id="analyticsTabs" role="tablist">
        <?php foreach (
            [
                "overview" => "Overview",
                "donors" => "Donors",
                "appointments" => "Appointments",
                "donations" => "Donations",
                "inventory" => "Inventory",
                "requests" => "Blood Requests",
                "organizations" => "Organizations & Events",
                "printable" => "Printable Reports",
            ]
            as $key => $label
        ): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $key === "overview"
                    ? "active"
                    : "" ?>" data-bs-toggle="pill" data-bs-target="#tab-<?= esc(
    $key,
) ?>" type="button" role="tab">
                    <?= esc($label) ?>
                </button>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="tab-content">
        <section class="tab-pane fade show active" id="tab-overview" role="tabpanel">
            <div class="row g-3">
                <div class="col-12 col-xl-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Usable inventory by blood type</h5>
                            <div class="report-chart-container"><canvas data-chart='<?= esc(
                                $data["inventoryChartJson"],
                                "attr",
                            ) ?>'></canvas></div>
                            <div class="report-count-strip mt-3">
                                <?php foreach (
                                    $data["inventoryRows"]
                                    as $row
                                ): ?>
                                    <span class="badge rounded-pill text-bg-light border me-1 mb-1"><?= esc(
                                        (string) $row["blood_type"],
                                    ) ?>: <?= esc(
    (string) $row["units_available"],
) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Appointments by status</h5>
                            <div class="report-chart-container"><canvas data-chart='<?= esc(
                                $data["appointmentChartJson"],
                                "attr",
                            ) ?>'></canvas></div>
                            <div class="report-count-strip mt-3"><?= $countList(
                                $data["appointmentStatusCounts"],
                            ) ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-xl-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100">
                        <div class="card-body">
                            <h5 class="fw-bold mb-3">Donation units by blood type</h5>
                            <div class="report-chart-container"><canvas data-chart='<?= esc(
                                $data["donationChartJson"],
                                "attr",
                            ) ?>'></canvas></div>
                            <div class="report-count-strip mt-3"><?= $countList(
                                $data["donationBloodTypeCounts"],
                            ) ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-3 flex-wrap align-items-start mb-3">
                                <div>
                                    <h5 class="fw-bold mb-1">Calendar: drives and appointments</h5>
                                    <p class="text-secondary mb-0">Month view shows schedule summaries. Week and day views show more operational detail.</p>
                                </div>
                            </div>
                            <form class="report-filters report-filter-panel p-3 mb-3" method="get" action="<?= esc(current_url() . '#tab-overview', 'attr') ?>">
                                <input type="hidden" name="date_from" value="<?= esc(
                                    $dateFilters["date_from"],
                                ) ?>">
                                <input type="hidden" name="date_to" value="<?= esc(
                                    $dateFilters["date_to"],
                                ) ?>">
                                <div class="row g-3 align-items-end">
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Record type</label>
                                        <select name="calendar_record_type" class="form-select form-select-sm">
                                            <?php foreach (
                                                [
                                                    "all" =>
                                                        "Events and appointments",
                                                    "events" =>
                                                        "Blood drive events",
                                                    "appointments" =>
                                                        "Appointments",
                                                    "organization_drives" =>
                                                        "Organization drives",
                                                ]
                                                as $value => $label
                                            ): ?>
                                                <option value="<?= esc(
                                                    $value,
                                                ) ?>" <?= $calendarFilters[
    "record_type"
] === $value
    ? "selected"
    : "" ?>><?= esc($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Status</label>
                                        <select name="calendar_status" class="form-select form-select-sm">
                                            <?php foreach (
                                                [
                                                    "" => "All statuses",
                                                    "pending_review" =>
                                                        "Pending Review",
                                                    "booked" => "Booked",
                                                    "checked_in" =>
                                                        "Checked In",
                                                    "completed" => "Completed",
                                                    "cancelled" => "Cancelled",
                                                    "rejected" => "Rejected",
                                                    "missed" => "Missed",
                                                    "approved" => "Approved",
                                                    "pending" => "Pending",
                                                    "upcoming" => "Upcoming",
                                                    "ongoing" => "Ongoing",
                                                ]
                                                as $value => $label
                                            ): ?>
                                                <option value="<?= esc(
                                                    $value,
                                                ) ?>" <?= $calendarFilters[
    "status"
] === $value
    ? "selected"
    : "" ?>><?= esc($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Blood type</label>
                                        <select name="calendar_blood_type" class="form-select form-select-sm">
                                            <option value="">All blood types</option>
                                            <?php foreach (
                                                $bloodTypes
                                                as $bloodType
                                            ): ?>
                                                <option value="<?= esc(
                                                    $bloodType,
                                                ) ?>" <?= $calendarFilters[
    "blood_type"
] === $bloodType
    ? "selected"
    : "" ?>><?= esc($bloodType) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Donation type</label>
                                        <select name="calendar_donation_type" class="form-select form-select-sm">
                                            <?php foreach (
                                                [
                                                    "" => "All types",
                                                    "whole_blood" =>
                                                        "Whole blood",
                                                    "platelet" => "Platelet",
                                                    "plasma" => "Plasma",
                                                ]
                                                as $value => $label
                                            ): ?>
                                                <option value="<?= esc(
                                                    $value,
                                                ) ?>" <?= $calendarFilters[
    "screening_type"
] === $value
    ? "selected"
    : "" ?>><?= esc($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Event</label>
                                        <select name="calendar_event_id" class="form-select form-select-sm">
                                            <option value="0">All events</option>
                                            <?php foreach (
                                                $eventOptions
                                                as $event
                                            ): ?>
                                                <option value="<?= esc(
                                                    (string) $event["id"],
                                                ) ?>" <?= (int) $calendarFilters[
    "event_id"
] === (int) $event["id"]
    ? "selected"
    : "" ?>>
                                                    <?= esc(
                                                        (string) $event[
                                                            "title"
                                                        ],
                                                    ) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-6 col-lg-2">
                                        <label class="form-label text-xs fw-bold text-uppercase text-secondary">Organization</label>
                                        <select name="calendar_organization_id" class="form-select form-select-sm">
                                            <option value="0">All organizations</option>
                                            <?php foreach (
                                                $organizationOptions
                                                as $organization
                                            ): ?>
                                                <option value="<?= esc(
                                                    (string) $organization[
                                                        "id"
                                                    ],
                                                ) ?>" <?= (int) $calendarFilters[
    "organization_id"
] === (int) $organization["id"]
    ? "selected"
    : "" ?>>
                                                    <?= esc(
                                                        (string) $organization[
                                                            "name"
                                                        ],
                                                    ) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-12 col-lg-auto d-flex gap-2">
                                        <button class="btn btn-sm btn-danger fw-semibold px-3" type="submit">Apply calendar filter</button>
                                        <a class="btn btn-sm btn-outline-secondary fw-semibold px-3" href="<?= esc(
                                            current_url() .
                                                ($dateQuery === []
                                                    ? ""
                                                    : "?" .
                                                        http_build_query(
                                                            $dateQuery,
                                                        )) .
                                                "#tab-overview",
                                            'attr',
                                        ) ?>">Reset calendar</a>
                                    </div>
                                </div>
                            </form>
                            <div id="appointments-calendar" class="fc-calendar-wrap" data-initial-date="<?= esc(date("Y-m-d"), "attr") ?>" data-calendar-events="<?= esc(
                                $calendarUrl,
                                "attr",
                            ) ?>" data-calendar-report="true" data-modal-target=""></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="tab-pane fade" id="tab-donors" role="tabpanel">
            <?= view("admin/partials/reports/report_filters", [
                "report" => "donors",
                "filters" => $filtersByReport["donors"],
                "dateFilters" => $dateFilters,
                "bloodTypes" => $bloodTypes,
                "eventOptions" => $eventOptions,
                "organizationOptions" => $organizationOptions,
            ]) ?>
            <?= view("admin/partials/reports/report_table", [
                "title" => "Donor profile and access report",
                "counts" => [
                    "Profile status" => $data["donorProfileCounts"],
                    "Access state" => $data["donorAccessCounts"],
                    "Screening results" => $data["screeningResultCounts"],
                    "Donation type from screening" =>
                        $data["screeningTypeCounts"],
                ],
                "payload" => $payloads["donors"],
                "pager" => null,
                "pageKey" => "",
                "pageLink" => $pageLink,
            ]) ?>
        </section>

        <?php foreach (
            [
                "appointments" => [
                    "Appointments",
                    "appointmentsPager",
                    ["Status counts" => $data["appointmentStatusCounts"]],
                ],
                "donations" => [
                    "Donations",
                    "donationsPager",
                    [
                        "Donation status" => $data["donationStatusCounts"],
                        "Donation source" => $data["donationSourceCounts"],
                        "Units by blood type" =>
                            $data["donationBloodTypeCounts"],
                    ],
                ],
                "inventory" => [
                    "Inventory movements",
                    "inventoryPager",
                    [
                        "Usable inventory" => array_column(
                            $data["inventoryRows"],
                            "units_available",
                            "blood_type",
                        ),
                    ],
                ],
                "requests" => [
                    "Blood requests",
                    "requestsPager",
                    [
                        "Request status" => $data["requestStatusCounts"],
                        "Request units" => $data["requestUnitCounts"],
                    ],
                ],
                "organizations" => [
                    "Organizations and event performance",
                    "organizationsPager",
                    [
                        "Top organizations" => array_column(
                            $data["organizationPerformance"],
                            "event_count",
                            "name",
                        ),
                    ],
                ],
            ]
            as $report => $config
        ): ?>
            <section class="tab-pane fade" id="tab-<?= esc(
                $report,
            ) ?>" role="tabpanel">
                <?= view("admin/partials/reports/report_filters", [
                    "report" => $report,
                    "filters" => $filtersByReport[$report],
                    "dateFilters" => $dateFilters,
                    "bloodTypes" => $bloodTypes,
                    "eventOptions" => $eventOptions,
                    "organizationOptions" => $organizationOptions,
                ]) ?>
                <?= view("admin/partials/reports/report_table", [
                    "title" => $config[0],
                    "counts" => $config[2],
                    "payload" => $payloads[$report],
                    "pager" => $data[$config[1]],
                    "pageKey" => $report . "_page",
                    "pageLink" => $pageLink,
                ]) ?>
            </section>
        <?php endforeach; ?>

        <section class="tab-pane fade" id="tab-printable" role="tabpanel">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body">
                    <h5 class="fw-bold mb-2">Printable reports</h5>
                    <p class="text-secondary">Choose a report tab, then use Print current report. PDF and XLSX exports below use the same active filters.</p>
                    <div class="row g-3">
                        <?php foreach ($reports as $report): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="border rounded-4 p-3 h-100">
                                    <div class="fw-bold mb-2"><?= esc(
                                        ucwords($report),
                                    ) ?></div>
                                    <a class="btn btn-sm btn-outline-danger me-2" href="<?= esc(
                                        $reportExportUrl($report, "pdf"),
                                        'attr',
                                    ) ?>">PDF</a>
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= esc(
                                        $reportExportUrl($report, "xlsx"),
                                        'attr',
                                    ) ?>">XLSX</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(base_url("assets/js/plugins/charts.js"), 'attr') ?>"></script>
<script src="<?= esc(base_url("assets/js/plugins/calendar.js"), 'attr') ?>"></script>
<?= $this->endSection() ?>
