<?php declare(strict_types=1);

$layout = (string) ($layout ?? "layouts/Admin");
$basePath = (string) ($basePath ?? "/admin/inventory");
$inventoryRows = is_array($inventoryRows ?? null) ? $inventoryRows : [];
$movementPager = is_array($movementHistory ?? null)
    ? $movementHistory
    : [
        "items" => [],
        "total" => 0,
        "showing" => 0,
        "page" => 1,
        "totalPages" => 1,
    ];
$movementHistory = is_array($movementPager["items"] ?? null)
    ? $movementPager["items"]
    : [];
$movementFilters = is_array($movementFilters ?? null) ? $movementFilters : [];
$movementTypes = is_array($movementTypes ?? null) ? $movementTypes : [];
$criticalRows = is_array($criticalRows ?? null) ? $criticalRows : [];
$bloodTypes = is_array($bloodTypes ?? null) ? $bloodTypes : blood_types();
$inventoryTotal = (int) ($inventoryTotal ?? 0);
$inventoryCapacity = (int) ($inventoryCapacity ?? 140);
$capacityPercent =
    (int) ($capacityPercent ??
        inventory_capacity_percent($inventoryTotal, $inventoryCapacity));
$formatDate = static fn(
    ?string $value,
    string $format = "M d, Y h:i A",
): string => format_date($value, $format, "Not set");

$movementLabel = static fn(string $type): string => format_label($type);
$movementDirectionClass = static fn(string $type): string => in_array(
    $type,
    ["request_fulfilled", "transfer", "disposal"],
    true,
)
    ? "text-danger"
    : "text-success";
$movementReasons = [
    "Emergency support",
    "Inter-facility redistribution",
    "Capacity balancing",
    "Expired",
    "Damaged container",
    "Contamination concern",
    "Quality control issue",
    "Other",
];
$queryParams = $queryParams ?? [];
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
        [
            "search",
            "blood_type",
            "event_id",
            "movement_type",
            "date_from",
            "date_to",
        ]
        as $key
    ) {
        if (($filters[$key] ?? "") !== "" && ($filters[$key] ?? 0) !== 0) {
            return true;
        }
    }

    return false;
};
?>
<?= $this->extend($layout) ?>

<?= $this->section("content") ?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Real-time inventory</h2>
    <p class="text-secondary mb-0">Review tested donations, manage usable stock, and keep movement history audit-ready.</p>
</div>

<?php if ($criticalRows !== []): ?>
    <div class="alert alert-danger border-0 d-flex align-items-center rounded-4 mb-3 p-3" role="alert">
        <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
        <div><h6 class="alert-heading text-sm mb-1">Critical stock warning</h6><span class="small"><?= esc(
            implode(
                ", ",
                array_map(
                    static fn(array $row): string => (string) $row[
                        "blood_type"
                    ],
                    $criticalRows,
                ),
            ),
        ) ?> <?= count($criticalRows) === 1
     ? "is"
     : "are" ?> at or below critical threshold.</span></div>
    </div>
<?php endif; ?>

<div class="row g-3 mb-4">
    <!-- Live Inventory Bento Box (2/3 width on desktop) -->
    <div class="col-12 col-lg-8">
        <div class="card border border-light-subtle shadow-sm h-100">
            <div class="card-body p-3.5 d-flex flex-column justify-content-between">
                <div>
                    <h6 class="text-dark fw-bold text-sm mb-3">Live inventory</h6>
                    <div class="row g-2">
                        <?= view('partials/live_inventory_grid', [
                            'inventoryRows' => $inventoryRows,
                            'colClass' => 'col-6 col-sm-4 col-xl-3'
                        ]) ?>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-top border-light-subtle">
                    <div class="d-flex justify-content-between align-items-end mb-2">
                        <div>
                            <span class="text-muted small fw-semibold d-block">Total capacity</span>
                            <div class="lh-1 mt-1">
                                <span class="fs-4 fw-bold text-dark"><?= esc((string) $inventoryTotal) ?></span>
                                <span class="text-muted ms-1 small">/ <?= esc((string) $inventoryCapacity) ?> bags</span>
                            </div>
                        </div>
                        <span class="text-primary fw-bold fs-5"><?= esc((string) $capacityPercent) ?>%</span>
                    </div>
                    <div class="progress progress-dugo">
                        <div class="progress-bar" role="progressbar" style="width: <?= esc((string) $capacityPercent) ?>%" aria-valuenow="<?= esc((string) $capacityPercent) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Controlled Movement Action -->
    <div class="col-12 col-lg-4">
        <div class="card border border-light-subtle shadow-sm h-100">
            <div class="card-body p-3.5">
                <h6 class="fw-bold text-dark mb-1">Record controlled movement</h6>
                <p class="text-muted text-xs mb-3">Transfer or dispose usable stock with a required reason. Destination is required for transfers and optional for disposal.</p>
                <form action="<?= esc(
                    base_url(trim($basePath, "/") . "/movements"),
                    "attr",
                ) ?>" method="post" data-confirm="true" data-confirm-title="Record controlled movement?" data-confirm-text="This will deduct usable inventory and create an audit entry." data-confirm-icon="question" data-confirm-button="Record movement">
                    <?= csrf_field() ?>
                    <div class="row g-2 mb-3">
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold mb-1">Movement type</label>
                            <select class="form-select text-dark" name="movement_type" required>
                                <option value="transfer">Transfer</option>
                                <option value="disposal">Disposal / discard</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small fw-semibold mb-1">Blood type</label>
                            <select class="form-select text-dark" name="blood_type">
                                <?php foreach ($bloodTypes as $bloodType): ?>
                                    <option value="<?= esc(
                                        (string) $bloodType,
                                        "attr",
                                    ) ?>"><?= esc(
    (string) $bloodType,
) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label text-muted small fw-semibold mb-1">Units</label>
                            <input type="number" class="form-control" name="units" value="1" min="1">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold mb-1">Destination</label>
                            <input type="text" class="form-control" name="destination" maxlength="190" placeholder="Facility, disposal area, or handler">
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold mb-1">Reason</label>
                            <select class="form-select" name="reason" required>
                                <option value="">Select reason</option>
                                <?php foreach ($movementReasons as $reason): ?>
                                    <option value="<?= esc($reason, "attr") ?>"><?= esc($reason) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label text-muted small fw-semibold mb-1">Remarks</label>
                            <input type="text" class="form-control" name="remarks" maxlength="255" placeholder="Optional batch, inspection, or authorization note">
                        </div>
                    </div>
                    <p class="text-muted text-xs mb-3">Rejected or discarded pending-testing donations do not reduce usable inventory.</p>
                    <button type="submit" class="btn btn-outline-secondary w-100 py-2 d-flex align-items-center justify-content-center gap-2 fw-semibold text-sm"><i class="fa-solid fa-clipboard-check"></i> Record movement</button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border shadow-sm">
    <div class="card-body">
        <div class="p-3.5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-dark mb-0">Movement history</h6>
            </div>
            <form method="get" action="<?= esc(
                base_url(trim($basePath, "/")),
                "attr",
            ) ?>" class="w-100">
                <?= $hiddenQueryInputs("movement_") ?>
                <input type="hidden" name="movement_page" value="1">

                <div class="d-flex gap-2 w-100 flex-wrap flex-md-nowrap align-items-center">
                    <div class="input-group input-group-sm flex-grow-1 max-w-300">
                        <span class="input-group-text bg-light border-light-subtle"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                        <input type="search" name="movement_search" value="<?= esc(
                            (string) ($movementFilters["search"] ?? ""),
                            "attr",
                        ) ?>" class="form-control" placeholder="Search remarks, destination, donation, or request...">
                    </div>
                    <button class="btn btn-sm btn-outline-secondary px-3 fw-semibold d-flex align-items-center gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#movementFiltersCollapse" aria-expanded="false" aria-controls="movementFiltersCollapse">
                        <i class="fa-solid fa-sliders"></i> Filters
                    </button>
                </div>

                <div class="collapse <?= $hasFilters($movementFilters)
                    ? "show"
                    : "" ?>" id="movementFiltersCollapse">
                    <div class="border border-light-subtle rounded-3 p-3 bg-light bg-opacity-25 mt-3">
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-md-3">
                                <label class="form-label text-muted text-xs fw-semibold mb-1">Type</label>
                                <select name="movement_type" class="form-select">
                                    <option value="">All</option>
                                    <?php foreach ($movementTypes as $type): ?>
                                        <option value="<?= esc(
                                            (string) $type,
                                            "attr",
                                        ) ?>" <?= ($movementFilters[
    "movement_type"
] ??
    "") ===
$type
    ? "selected"
    : "" ?>><?= esc($movementLabel((string) $type)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label text-muted text-xs fw-semibold mb-1">Blood</label>
                                <select name="movement_blood_type" class="form-select">
                                    <option value="">All</option>
                                    <?php foreach (
                                        $bloodTypes
                                        as $bloodType
                                    ): ?>
                                        <option value="<?= esc(
                                            (string) $bloodType,
                                            "attr",
                                        ) ?>" <?= ($movementFilters[
    "blood_type"
] ??
    "") ===
$bloodType
    ? "selected"
    : "" ?>><?= esc((string) $bloodType) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label text-muted text-xs fw-semibold mb-1">Sort</label>
                                <select name="movement_sort" class="form-select">
                                    <option value="created_desc" <?= ($movementFilters[
                                        "sort"
                                    ] ??
                                        "") ===
                                    "created_desc"
                                        ? "selected"
                                        : "" ?>>Newest</option>
                                    <option value="created_asc" <?= ($movementFilters[
                                        "sort"
                                    ] ??
                                        "") ===
                                    "created_asc"
                                        ? "selected"
                                        : "" ?>>Oldest</option>
                                    <option value="blood_type_asc" <?= ($movementFilters[
                                        "sort"
                                    ] ??
                                        "") ===
                                    "blood_type_asc"
                                        ? "selected"
                                        : "" ?>>Blood type</option>
                                    <option value="type_asc" <?= ($movementFilters[
                                        "sort"
                                    ] ??
                                        "") ===
                                    "type_asc"
                                        ? "selected"
                                        : "" ?>>Type</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label text-muted text-xs fw-semibold mb-1">From</label>
                                <input type="date" name="movement_date_from" value="<?= esc(
                                    (string) ($movementFilters["date_from"] ??
                                        ""),
                                    "attr",
                                ) ?>" class="form-control">
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label text-muted text-xs fw-semibold mb-1">To</label>
                                <input type="date" name="movement_date_to" value="<?= esc(
                                    (string) ($movementFilters["date_to"] ??
                                        ""),
                                    "attr",
                                ) ?>" class="form-control">
                            </div>
                            <div class="col-12 d-flex gap-2 mt-2">
                                <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold">Apply</button>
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
        <div class="table-responsive mt-3">
            <table class="table align-middle min-w-800">
                <thead>
                    <tr class="border-bottom border-light-subtle bg-light text-muted text-xxs text-uppercase letter-wider">
                        <th class="py-2.5 px-4 fw-bold">Time</th>
                        <th class="py-2.5 px-3 fw-bold">Type</th>
                        <th class="py-2.5 px-3 fw-bold">Blood</th>
                        <th class="py-2.5 px-3 fw-bold">Units</th>
                        <th class="py-2.5 px-3 fw-bold">Balance</th>
                        <th class="py-2.5 px-3 fw-bold">Donation</th>
                        <th class="py-2.5 px-3 fw-bold">Request</th>
                        <th class="py-2.5 px-3 fw-bold">Destination</th>
                        <th class="py-2.5 px-3 fw-bold">Reason</th>
                        <th class="py-2.5 px-3 fw-bold">Processed by</th>
                        <th class="py-2.5 px-4 fw-bold">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($movementHistory as $movement): ?>
                        <tr class="border-bottom border-light-subtle">
                            <td class="py-3 px-4 text-secondary small"><?= esc(
                                $formatDate($movement["created_at"] ?? null),
                            ) ?></td>
                            <td class="py-3 px-3"><span class="fw-semibold small <?= esc(
                                $movementDirectionClass(
                                    (string) ($movement["movement_type"] ?? ""),
                                ),
                                "attr",
                            ) ?>"><?= esc(
    $movementLabel((string) ($movement["movement_type"] ?? "movement")),
) ?></span></td>
                            <td class="py-3 px-3 fw-bold text-dark small"><?= esc(
                                (string) ($movement["blood_type"] ?? "Unknown"),
                            ) ?></td>
                            <td class="py-3 px-3 text-dark small"><?= esc(
                                (string) ($movement["units"] ?? 0),
                            ) ?></td>
                            <td class="py-3 px-3 text-dark small"><?= esc(
                                (string) ($movement["balance_after"] ?? 0),
                            ) ?></td>
                            <td class="py-3 px-3 text-secondary small"><?= esc(
                                (string) ($movement["donation_code"] ?? "None"),
                            ) ?></td>
                            <td class="py-3 px-3 text-secondary small"><?= esc(
                                (string) ($movement["request_code"] ?? "None"),
                            ) ?></td>
                            <td class="py-3 px-3 text-secondary small"><?= esc(
                                (string) ($movement["destination"] ?? "None"),
                            ) ?></td>
                            <td class="py-3 px-3 text-secondary small"><?= esc(
                                (string) ($movement["reason"] ?? "None"),
                            ) ?></td>
                            <td class="py-3 px-3 text-secondary small"><?= esc(
                                $processedByLabels[$movement['processed_by'] ?? null] ?? 'Unassigned',
                            ) ?></td>
                            <td class="py-3 px-4 text-secondary small">
                                <?= esc(
                                    (string) ($movement["note"] ?? "None"),
                                ) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($movementHistory === []): ?>
                        <tr><td colspan="11" class="text-center py-4 text-muted bg-white small"><div class="py-3">No movements match<?= $hasFilters(
                            $movementFilters,
                        )
                            ? " the active filters"
                            : "" ?>. <?php if (
    $hasFilters($movementFilters)
): ?><a href="<?= esc(
    base_url(trim($basePath, "/")),
    "attr",
) ?>">Clear filters</a><?php endif; ?></div></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center px-4 py-3">
            <span class="text-muted small">Showing <?= esc(
                (string) $movementPager["showing"],
            ) ?> of <?= esc(
     (string) $movementPager["total"],
 ) ?> movements</span>
            <div class="d-flex align-items-center gap-3"><a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $movementPager[
                "page"
            ] <= 1
                ? "disabled text-muted"
                : "text-danger" ?>" href="<?= esc(
    $pageUrl(["movement_page" => (int) $movementPager["page"] - 1]),
    "attr",
) ?>">Prev</a><span class="text-muted small">Page <?= esc(
    (string) $movementPager["page"],
) ?> of <?= esc(
     (string) $movementPager["totalPages"],
 ) ?></span><a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $movementPager[
    "page"
] >= (int) $movementPager["totalPages"]
    ? "disabled text-muted"
    : "text-danger" ?>" href="<?= esc(
    $pageUrl(["movement_page" => (int) $movementPager["page"] + 1]),
    "attr",
) ?>">Next</a></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
