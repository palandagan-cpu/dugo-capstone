<?php declare(strict_types=1);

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
$statusClass = static fn(string $status): string => match ($status) {
    "approved", "upcoming", "ongoing" => "status-ok",
    "completed" => "status-low",
    "cancelled", "rejected" => "status-critical",
    default => "status-low",
};
$organizationOptions = $organizationOptions ?? [];
$reviewPager = is_array($reviewPager ?? null)
    ? $reviewPager
    : [
        "items" => [],
        "total" => 0,
        "showing" => 0,
        "page" => 1,
        "totalPages" => 1,
    ];
$reviewQueue = $reviewQueue ?? [];
$currentReturnPath = "/" . trim(uri_string(), "/");
$currentReturnPath .=
    (string) ($_SERVER["QUERY_STRING"] ?? "") === ""
        ? ""
        : "?" . (string) $_SERVER["QUERY_STRING"];

$queryParams = $queryParams ?? [];
$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === "" || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url("admin/events") . ($queryString === "" ? "" : "?" . $queryString);
};
?>
<?= $this->extend("layouts/Admin") ?>

<?= $this->section("styles") ?>
<link rel="stylesheet" href="<?= esc(
    base_url("assets/js/plugins/calendar.css"),
    "attr",
) ?>">
<?= $this->endSection() ?>

<?= $this->section("content") ?>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Blood drive events</h2>
        <p class="text-secondary mb-0">Create drives, set capacity, approve public listings, and cancel schedules.</p>
    </div>
</div>

<?php if (($errors = session()->getFlashdata("errors")) !== null): ?>
<div class="alert alert-danger mb-4" role="alert">
    <strong>Please review the event details.</strong>
    <ul class="mb-0 mt-2">
        <?php foreach ($errors as $error): ?>
            <li><?= esc($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row g-4 align-items-start">
    <div class="col-xl-8">
        <section class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white mb-4" aria-labelledby="events-calendar-title">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-2">
                    <div>
                        <h3 class="h5 fw-bold text-dark mb-1" id="events-calendar-title">Operations calendar</h3>
                        <p class="text-secondary small mb-0">Approved, upcoming, pending, completed, and cancelled drives from the database.</p>
                        <div class="d-flex flex-wrap gap-3 mt-2" aria-hidden="true">
                            <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                                <span class="calendar-legend-dot dot-active"></span>
                                <span>Active / Approved</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                                <span class="calendar-legend-dot dot-pending"></span>
                                <span>Pending / Review</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                                <span class="calendar-legend-dot dot-completed"></span>
                                <span>Completed</span>
                            </div>
                            <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                                <span class="calendar-legend-dot dot-cancelled"></span>
                                <span>Cancelled / Rejected</span>
                            </div>
                        </div>
                    </div>
                    <span class="status-badge status-critical align-self-start align-self-md-center">
                        <?= esc((string) $upcomingCount) ?> active
                    </span>
                    <form method="POST" action="<?= esc(base_url('admin/events/sync'), 'attr') ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-secondary btn-sm" title="Sync past events to completed">
                            <i class="fa-solid fa-rotate"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div class="card-body p-0">
                <div
                    id="appointments-calendar"
                    data-add-event-label="Add Event"
                    data-modal-target="createEventModal"
                    data-edit-modal-target="editEventModal"
                    data-calendar-events="<?= esc(
                        $calendarEventsJson,
                        "attr",
                    ) ?>"
                    data-initial-date="<?= esc($initialDate, "attr") ?>"
                    data-content-height="560"
                ></div>
            </div>
        </section>

        <!-- Edit Event Modal -->
        <div class="modal fade" id="editEventModal" tabindex="-1" aria-labelledby="editEventModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-white border-bottom py-3">
                        <div>
                            <h5 class="modal-title fw-bold text-dark" id="editEventModalLabel">Edit blood drive event</h5>
                            <p class="text-secondary small mb-0">Update event details, capacity, schedule, status, and review remarks.</p>
                        </div>
                        <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form id="editEventForm" action="" method="post" data-confirm="true" data-confirm-title="Save event changes?" data-confirm-text="This will update the event details, capacity, schedule, status, and review remarks." data-confirm-icon="question" data-confirm-button="Save event">
                        <?= csrf_field() ?>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium text-dark">Title</label>
                                    <input type="text" name="title" id="editEventTitle" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-medium text-dark">Location</label>
                                    <input type="text" name="location" id="editEventLocation" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-medium text-dark">Description</label>
                                    <textarea name="description" id="editEventDescription" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="col-12" id="editEventOrgContainer">
                                    <label class="form-label small fw-medium text-dark">Linked organization</label>
                                    <select name="organization_id" id="editEventOrg" class="form-select">
                                        <option value="">No linked organization</option>
                                        <?php foreach ($organizationOptions as $organization): ?>
                                            <option value="<?= esc((string) $organization["id"], "attr") ?>">
                                                <?= esc((string) $organization["name"]) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-medium text-dark">Review remarks</label>
                                    <textarea name="remarks" id="editEventRemarks" class="form-control" rows="2" placeholder="Optional admin notes for review decisions"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">Date</label>
                                    <input type="date" name="event_date" id="editEventDate" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">Start time</label>
                                    <input type="time" name="start_time" id="editEventStartTime" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">End time</label>
                                    <input type="time" name="end_time" id="editEventEndTime" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">Expected slots</label>
                                    <input type="number" name="expected_slots" id="editEventExpectedSlots" min="0" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">Available slots</label>
                                    <input type="number" name="available_slots" id="editEventAvailableSlots" min="0" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-medium text-dark">Status</label>
                                    <select name="status" id="editEventStatus" class="form-select" required>
                                        <?php foreach ($statuses as $statusOption): ?>
                                            <option value="<?= esc($statusOption) ?>"><?= esc(format_label($statusOption)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer d-flex justify-content-between">
                            <div>
                                <button type="submit" form="cancelEventForm" class="btn btn-outline-danger fw-semibold mb-0">Cancel event</button>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-light fw-semibold mb-0" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-danger fw-bold shadow-sm px-4 mb-0">Save changes</button>
                            </div>
                        </div>
                    </form>
                    <form id="cancelEventForm" action="" method="post" data-confirm="true" data-confirm-title="Cancel this event?" data-confirm-text="This will mark the blood drive event as cancelled and hide it from public booking lists." data-confirm-icon="warning" data-confirm-button="Cancel event">
                        <?= csrf_field() ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <aside class="d-flex flex-column gap-4" aria-label="Event operations summary">
            <section class="card border border-light-subtle shadow-sm rounded-4 bg-white">
                <div class="card-body p-4">
                    <h3 class="h6 fw-bold text-dark mb-3">Schedule health</h3>
                    <div class="d-grid gap-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-secondary">Active drives</span>
                            <span class="status-badge status-ok"><?= esc(
                                (string) $upcomingCount,
                            ) ?> active</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-secondary">Completed</span>
                            <span class="status-badge status-low"><?= esc(
                                (string) $completedCount,
                            ) ?> completed</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-secondary">Pending review</span>
                            <span class="status-badge status-low"><?= esc(
                                (string) $reviewCount,
                            ) ?> pending</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card border border-light-subtle shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div>
                            <h3 class="h6 fw-bold text-dark mb-1">Review queue</h3>
                            <p class="text-secondary small mb-0">Pending and under-review drives that need a listing decision.</p>
                        </div>
                        <span class="status-badge status-low"><?= esc((string) $reviewCount) ?> pending</span>
                    </div>

                    <?php if ($reviewQueue === []): ?>
                        <div class="text-center py-4">
                            <p class="fw-semibold text-dark mb-1">Nothing needs review.</p>
                            <p class="text-secondary small mb-0">New pending or under-review events will appear here.</p>
                        </div>
                    <?php else: ?>
                        <div class="review-queue-list d-grid gap-3 pe-2">
                            <?php foreach ($reviewQueue as $event): ?>
                                <?php
                                    $eventStatus = (string) $event["status"];
                                    $eventDate = (string) $event["event_date"];
                                    $startTime = substr((string) $event["start_time"], 0, 5);
                                    $endTime = substr((string) $event["end_time"], 0, 5);
                                    $organizationName = (string) ($event["organization_name"] ?? "");
                                ?>
                                <article class="border border-light-subtle rounded-4 p-3">
                                    <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                        <div>
                                            <h4 class="h6 fw-bold text-dark mb-1"><?= esc((string) $event["title"]) ?></h4>
                                            <p class="text-secondary small mb-0">
                                                <?= esc($eventDate) ?>, <?= esc($startTime) ?>-<?= esc($endTime) ?>
                                            </p>
                                            <p class="text-secondary small mb-0">
                                                <?= $organizationName !== "" ? esc($organizationName) : "No organization linked" ?>
                                            </p>
                                        </div>
                                        <span class="status-badge <?= esc($statusClass($eventStatus), "attr") ?>">
                                            <?= esc(format_label($eventStatus)) ?>
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <form action="<?= esc(base_url("admin/events/" . (string) $event["id"] . "/status"), "attr") ?>" method="post" data-confirm="true" data-confirm-title="Mark event upcoming?" data-confirm-text="This will approve the event for upcoming listings." data-confirm-icon="question" data-confirm-button="Mark upcoming">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="<?= esc($currentReturnPath, "attr") ?>">
                                            <input type="hidden" name="status" value="upcoming">
                                            <button type="submit" class="btn btn-sm btn-danger fw-semibold mb-0">Mark upcoming</button>
                                        </form>
                                        <form action="<?= esc(base_url("admin/events/" . (string) $event["id"] . "/status"), "attr") ?>" method="post" data-confirm="true" data-confirm-title="Reject this event?" data-confirm-text="This will mark the event as rejected and clear approval audit fields." data-confirm-icon="warning" data-confirm-button="Mark rejected">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="return_to" value="<?= esc($currentReturnPath, "attr") ?>">
                                            <input type="hidden" name="status" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-light fw-semibold mb-0">Mark rejected</button>
                                        </form>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white border-top d-flex justify-content-between align-items-center px-4 py-3">
                    <span class="text-muted small">Showing <?= esc((string) $reviewPager["showing"]) ?> of <?= esc((string) $reviewPager["total"]) ?></span>
                    <div class="d-flex align-items-center gap-3">
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $reviewPager["page"] <= 1 ? "disabled text-muted" : "text-danger" ?>" href="<?= esc($pageUrl(["review_page" => (int) $reviewPager["page"] - 1]), "attr") ?>">Prev</a>
                        <span class="text-muted small">Page <?= esc((string) $reviewPager["page"]) ?> of <?= esc((string) $reviewPager["totalPages"]) ?></span>
                        <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= (int) $reviewPager["page"] >= (int) $reviewPager["totalPages"] ? "disabled text-muted" : "text-danger" ?>" href="<?= esc($pageUrl(["review_page" => (int) $reviewPager["page"] + 1]), "attr") ?>">Next</a>
                    </div>
                </div>
            </section>
        </aside>
    </div>
</div>

<div class="modal fade" id="createEventModal" tabindex="-1" aria-labelledby="createEventModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold text-dark" id="createEventModalLabel">Create blood drive event</h5>
                    <p class="text-secondary small mb-0">Choose a date on the calendar or use the Add Event button.</p>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?= esc(
                base_url("admin/events"),
                "attr",
            ) ?>" method="post" data-confirm="true" data-confirm-title="Create this blood drive event?" data-confirm-text="This will add the event to the operations calendar with the selected status." data-confirm-icon="question" data-confirm-button="Create event">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-medium text-dark">Title</label>
                            <input type="text" name="title" class="form-control" value="<?= esc(
                                old("title") ?? "",
                            ) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-medium text-dark">Location</label>
                            <input type="text" name="location" class="form-control" value="<?= esc(
                                old("location") ?? "",
                            ) ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium text-dark">Description</label>
                            <textarea name="description" class="form-control" rows="2"><?= esc(
                                old("description") ?? "",
                            ) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium text-dark">Linked organization</label>
                            <select name="organization_id" class="form-select">
                                <option value="">No linked organization</option>
                                <?php foreach ($organizationOptions as $organization): ?>
                                    <option value="<?= esc((string) $organization["id"], "attr") ?>" <?= (string) old("organization_id", "") === (string) $organization["id"] ? "selected" : "" ?>>
                                        <?= esc((string) $organization["name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-medium text-dark">Review remarks</label>
                            <textarea name="remarks" class="form-control" rows="2" placeholder="Optional internal review notes"><?= esc(
                                old("remarks") ?? "",
                            ) ?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">Date</label>
                            <input type="date" name="event_date" class="form-control" value="<?= esc(
                                old("event_date") ?? date("Y-m-d"),
                            ) ?>" data-calendar-date-field="true" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">Start time</label>
                            <input type="time" name="start_time" class="form-control" value="<?= esc(
                                old("start_time") ?? "08:00",
                            ) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">End time</label>
                            <input type="time" name="end_time" class="form-control" value="<?= esc(
                                old("end_time") ?? "16:00",
                            ) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">Expected slots</label>
                            <input type="number" name="expected_slots" min="0" class="form-control" value="<?= esc(
                                old("expected_slots") ?? "50",
                            ) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">Available slots</label>
                            <input type="number" name="available_slots" min="0" class="form-control" value="<?= esc(
                                old("available_slots") ?? "50",
                            ) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-medium text-dark">Status</label>
                            <select name="status" class="form-select" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= esc($status) ?>" <?= old(
    "status",
    "pending",
) === $status
    ? "selected"
    : "" ?>><?= esc(format_label($status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light fw-semibold" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold shadow-sm px-4">Create event</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(
    base_url("assets/js/plugins/calendar.js"),
    "attr",
) ?>"></script>
<?= $this->endSection() ?>
