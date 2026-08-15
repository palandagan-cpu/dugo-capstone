<?php
declare(strict_types=1);

$queryParams = $queryParams ?? [];
$formatDate = static fn(?string $value, string $format = "D, M d"): string => format_date(
    $value,
    $format,
    "Date pending",
);

$eventsPager = $eventsPager ?? [];
$page = (int) ($eventsPager["page"] ?? 1);
$totalPages = (int) ($eventsPager["totalPages"] ?? 1);
$showing = (int) ($eventsPager["showing"] ?? 0);
$total = (int) ($eventsPager["total"] ?? 0);

$pageUrl = static function (array $overrides) use ($queryParams): string {
    $query = array_merge($queryParams, $overrides);

    foreach ($query as $key => $value) {
        if ($value === "" || $value === null) {
            unset($query[$key]);
        }
    }

    $queryString = http_build_query($query);

    return base_url("events") .
        ($queryString === "" ? "" : "?" . $queryString);
};

$suggestedEvents = [];
$remainingEvents = $events;
$showDonorTypeStep = empty($profile["last_donation_at"] ?? null);

if ($page === 1) {
    $suggestedEvents = array_slice($events, 0, 2);
    $remainingEvents = array_slice($events, 2);
}
?>
<?= $this->extend("layouts/Donors") ?>

<?= $this->section("content") ?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Blood drive events</h2>
    <p class="text-secondary mb-0">Find upcoming approved blood drives in your area.</p>
</div>

<?php if (!$profileComplete): ?>
<div class="alert alert-warning mb-4" role="alert">
    Complete your donor profile before booking an appointment.
    <a href="<?= esc(base_url("profile"), 'attr') ?>" class="alert-link">Update profile</a>
</div>
<?php endif; ?>

<div class="mb-5">
    <h5 class="mb-3 text-secondary fw-semibold">Suggested near you</h5>
    <div class="row g-3">
        <?php foreach ($suggestedEvents as $event): ?>
        <div class="col-md-6">
            <div class="card card-event">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <h6 class="event-title mb-0"><?= esc(
                        $event["title"],
                    ) ?></h6>
                    <span class="status-badge <?= ((int) $event[
                        "available_slots"
                    ]) <= 10
                        ? "status-critical"
                        : "status-ok" ?>">
                        <?= ((int) $event["available_slots"]) <= 10
                            ? "Limited Slots"
                            : "Open" ?>
                    </span>
                </div>

                <div class="mb-3">
                    <div class="event-meta-item mb-1">
                        <i class="fas fa-calendar-alt fa-fw"></i>
                        <?= esc(
                            $formatDate($event["event_date"] ?? null),
                        ) ?> &bull; <?= esc(
     (string) $event["start_time"],
 ) ?> - <?= esc((string) $event["end_time"]) ?>
                    </div>
                    <div class="event-meta-item mb-1">
                        <i class="fas fa-map-marker-alt fa-fw"></i> <?= esc(
                            $event["location"],
                        ) ?>
                    </div>
                    <div class="event-meta-item">
                        <i class="fas fa-users fa-fw"></i> <?= esc(
                            (string) $event["available_slots"],
                        ) ?> slots remaining
                    </div>
                </div>

                <button class="btn btn-sm <?= $profileComplete
                    ? "btn-danger"
                    : "btn-outline-danger" ?> w-100 mt-auto fw-semibold shadow-sm border-0" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal" data-booking-event-id="<?= esc(
     (string) $event["id"],
     "attr",
 ) ?>">Book Appointment</button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($suggestedEvents === []): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-muted">No upcoming approved drives are available yet.</div>
        </div>
        <?php endif; ?>
    </div>
</div>

<div>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="mb-0 text-secondary fw-semibold">All upcoming drives</h5>
    </div>

    <div class="row g-3">
        <?php foreach ($remainingEvents as $event): ?>
        <div class="col-md-4">
            <div class="card card-event">
                <h6 class="event-title mb-2"><?= esc($event["title"]) ?></h6>
                <div class="mb-3">
                    <div class="event-meta-item mb-1">
                        <i class="fas fa-calendar-alt fa-fw"></i>
                        <?= esc(
                            $formatDate($event["event_date"] ?? null),
                        ) ?> &bull; <?= esc(
     (string) $event["start_time"],
 ) ?> - <?= esc((string) $event["end_time"]) ?>
                    </div>
                    <div class="event-meta-item mb-1">
                        <i class="fas fa-map-marker-alt fa-fw"></i> <?= esc(
                            $event["location"],
                        ) ?>
                    </div>
                    <div class="event-meta-item">
                        <i class="fas fa-users fa-fw"></i> <?= esc(
                            (string) $event["available_slots"],
                        ) ?> slots remaining
                    </div>
                </div>
                <button class="btn btn-sm btn-outline-danger w-100 mt-auto fw-semibold" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal" data-booking-event-id="<?= esc(
                    (string) $event["id"],
                    "attr",
                ) ?>">Book Appointment</button>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($remainingEvents === [] && ($page > 1 || $suggestedEvents !== [])): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-muted">More approved drives will appear here as they are scheduled.</div>
        </div>
        <?php endif; ?>
    </div>

    <div class="card-footer bg-white border border-light-subtle shadow-sm rounded-4 d-flex justify-content-between align-items-center px-4 py-3 mt-4">
        <span class="text-muted small">Showing <?= esc((string) $showing) ?> of <?= esc((string) $total) ?> blood drives</span>
        <div class="d-flex align-items-center gap-3">
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= $page <= 1 ? "disabled text-muted" : "text-danger" ?>" href="<?= esc($pageUrl(["page" => $page - 1]), "attr") ?>">Prev</a>
            <span class="text-muted small">Page <?= esc((string) $page) ?> of <?= esc((string) $totalPages) ?></span>
            <a class="btn btn-sm btn-link text-decoration-none fw-semibold <?= $page >= $totalPages ? "disabled text-muted" : "text-danger" ?>" href="<?= esc($pageUrl(["page" => $page + 1]), "attr") ?>">Next</a>
        </div>
    </div>
</div>

<?= view("components/book_appointment_modal", [
    "profileComplete" => $profileComplete,
    "events" => $events,
    "bookingQuestionnaires" => $bookingQuestionnaires ?? [],
    "hasIdentityDocument" => $hasIdentityDocument ?? false,
    "showDonorTypeStep" => $showDonorTypeStep,
]) ?>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(
    base_url("assets/js/donor-booking.js"),
    "attr",
) ?>"></script>
<script src="<?= esc(
    base_url("assets/js/plugins/multistep-form.js"),
    "attr",
) ?>"></script>
<?= $this->endSection() ?>
