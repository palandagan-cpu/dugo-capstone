<?php
declare(strict_types=1);

$firstName = (string) ($profile["first_name"] ?? "Donor");
$bloodType = $profile["blood_type"] ?? "Unknown";
$totalPercent = inventory_capacity_percent(
    (int) $inventoryTotal,
    (int) $inventoryCapacity,
);
$livesImpacted = (int) $donationCount * 3;
$donorTier = match (true) {
    (int) $donationCount >= 10 => "Gold",
    (int) $donationCount >= 3 => "Silver",
    (int) $donationCount >= 1 => "Bronze",
    default => "New",
};
$formatDate = static fn(?string $value, string $format = "M d, Y"): string => format_date(
    $value,
    $format,
    "Not yet available",
);
?>
<?= $this->extend("layouts/Donors") ?>

<?= $this->section("content") ?>

<?php if (!$profileComplete): ?>
<div class="alert alert-warning mb-4" role="alert">
    Complete your donor profile to activate your QR ID and unlock appointment booking.
    <a href="<?= esc(base_url("profile"), 'attr') ?>" class="alert-link">Update profile</a>
</div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-xl-8 d-flex flex-column gap-4">
        <div class="card card-hero">
            <p class="card-hero-subtitle">Welcome back,</p>
            <h1 class="card-hero-title"><?= esc($firstName) ?></h1>

            <p class="card-hero-body">
                <?= $profileComplete
                    ? "Your basic donor profile is complete. Your QR ID is ready for check-in once booking is available."
                    : "Your donor profile is almost ready. Complete the required details to activate your QR ID." ?>
            </p>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-sm bg-white text-primary fw-bold border-0 shadow-sm" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal">
                    Book appointment <i class="fa-solid fa-chevron-right" style="font-size: 0.7rem;"></i>
                </button>
                <a class="btn btn-sm btn-outline-light fw-semibold border-2" href="<?= esc(base_url(
                    "profile",
                ), 'attr') ?>">
                    View my QR ID
                </a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-md-4">
                <div class="card-stat">
                    <div class="stat-icon">
                        <i class="fa-solid fa-hand-holding-medical"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Lives impacted</span>
                        <span class="stat-value"><?= esc(
                            (string) $livesImpacted,
                        ) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card-stat">
                    <div class="stat-icon stat-icon-secondary">
                        <i class="fa-solid fa-medal"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">Donor tier</span>
                        <span class="stat-value"><?= esc($donorTier) ?></span>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="card-stat">
                    <div class="stat-icon">
                        <i class="fa-solid fa-qrcode"></i>
                    </div>
                    <div class="stat-content">
                        <span class="stat-label">QR ID</span>
                        <span class="stat-value"><?= $activeQrToken
                            ? "Ready"
                            : "Locked" ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="d-flex flex-column flex-sm-row justify-content-sm-between align-items-sm-end mb-3 gap-2">
                <div>
                    <h3 class="h5 fw-bold mb-1">Inventory transparency</h3>
                    <p class="text-muted small mb-0">Live from Camarines Sur Chapter</p>
                </div>
                <span class="badge border border-success text-success bg-white px-2 py-1 fw-semibold" style="font-size: 0.7rem;">
                    <i class="fa-solid fa-circle text-success me-1" style="font-size: 0.35rem; vertical-align: middle;"></i> Live
                </span>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-white">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <div>
                        <span class="text-muted text-uppercase fw-bold" style="letter-spacing: 0.05em; font-size: 0.7rem;">Total Inventory</span>
                        <div class="mt-1">
                            <span class="fs-3 fw-bold text-dark lh-1"><?= esc(
                                (string) $inventoryTotal,
                            ) ?></span>
                            <span class="text-muted small">/ <?= esc(
                                (string) $inventoryCapacity,
                            ) ?> bags</span>
                        </div>
                    </div>
                    <div class="fw-bold text-primary small"><?= esc(
                        (string) $totalPercent,
                    ) ?>%</div>
                </div>
                <div class="progress progress-dugo">
                    <div class="progress-bar" role="progressbar" style="width: <?= esc(
                        (string) $totalPercent,
                    ) ?>%" aria-valuenow="<?= esc(
    (string) $totalPercent,
) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="table-responsive">
                    <table class="table table-borderless table-hover align-middle mb-0">
                        <thead class="bg-light text-muted" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em;">
                            <tr>
                                <th class="ps-3 py-2 fw-semibold">Blood Type</th>
                                <th class="py-2 fw-semibold text-end">Units</th>
                                <th class="py-2 fw-semibold w-50">Stock Level</th>
                                <th class="pe-3 py-2 fw-semibold text-end">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($inventoryRows as $row): ?>
                            <tr class="border-bottom border-light">
                                <td class="ps-3 py-2">
                                    <div class="d-flex align-items-center">
                                        <div class="blood-type-icon <?= esc(
                                            $row["status_class"],
                                        ) ?> me-2">
                                            <i class="fa-solid fa-droplet"></i>
                                        </div>
                                        <span class="fw-bold text-dark fs-6"><?= esc(
                                            $row["blood_type"],
                                        ) ?></span>
                                    </div>
                                </td>
                                <td class="py-2 text-end">
                                    <span class="fw-semibold text-dark fs-6"><?= esc(
                                        (string) $row["units_available"],
                                    ) ?></span>
                                </td>
                                <td class="py-2 px-3">
                                    <div class="progress progress-dugo progress-sm">
                                        <div class="progress-bar progress-bar-dugo <?= esc(
                                            $row["status_class"],
                                        ) ?>" role="progressbar" style="width: <?= esc(
    (string) $row["capacity_percent"],
) ?>%;" aria-valuenow="<?= esc(
    (string) $row["capacity_percent"],
) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                </td>
                                <td class="pe-3 py-2 text-end">
                                    <span class="status-badge <?= esc(
                                        $row["status_class"],
                                    ) ?> d-inline-block text-center"><?= esc(
     strtoupper((string) $row["status"]),
 ) ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if ($inventoryRows === []): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">Inventory rows are not seeded yet.</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h5 fw-bold mb-0">Upcoming events</h3>
                <a href="<?= esc(base_url(
                    "events",
                ), 'attr') ?>" class="small fw-semibold text-decoration-none">View all</a>
            </div>

            <div class="row g-3">
                <?php foreach ($events as $event): ?>
                <div class="col-12 col-md-6">
                    <div class="card-event">
                        <div class="event-date">
                            <i class="fa-regular fa-calendar"></i> <?= esc(
                                $formatDate(
                                    $event["event_date"] ?? null,
                                    "D, M d",
                                ),
                            ) ?>
                        </div>
                        <h4 class="event-title"><?= esc($event["title"]) ?></h4>
                        <p class="event-organizer"><?= esc(
                            ucfirst((string) $event["status"]),
                        ) ?> drive</p>

                        <div class="event-footer">
                            <div class="event-meta-item">
                                <i class="fa-solid fa-location-dot"></i> <?= esc(
                                    $event["location"],
                                ) ?>
                            </div>
                            <div class="event-meta-item">
                                <i class="fa-regular fa-user"></i> <?= esc(
                                    (string) $event["available_slots"],
                                ) ?> slots
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if ($events === []): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-muted">No approved upcoming blood drives yet.</div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-4 d-flex flex-column gap-4">
        <div class="card-eligibility">
            <div class="eligibility-status-header <?= $profileComplete
                ? "text-success"
                : "text-warning" ?>">
                <i class="fa-regular <?= $profileComplete
                    ? "fa-circle-check"
                    : "fa-circle-dot" ?> fs-6"></i>
                <span>Profile</span>
            </div>

            <h3 class="eligibility-status-title"><?= $profileComplete
                ? "Complete"
                : "Incomplete" ?></h3>
            <p class="eligibility-status-date">QR ID: <?= $activeQrToken
                ? "available"
                : "not available yet" ?></p>

            <div class="eligibility-details-list">
                <div class="eligibility-detail-row">
                    <span class="text-muted">Blood type</span>
                    <span class="fw-bold text-dark"><?= esc(
                        $bloodType ?? "Unknown",
                    ) ?></span>
                </div>
                <div class="eligibility-detail-row">
                    <span class="text-muted">Verified donations</span>
                    <span class="fw-bold text-dark"><?= esc(
                        (string) $donationCount,
                    ) ?></span>
                </div>
                <div class="eligibility-detail-row">
                    <span class="text-muted">Latest donation</span>
                    <span class="fw-semibold text-dark"><?= esc(
                        $formatDate($profile["last_donation_at"] ?? null),
                    ) ?></span>
                </div>
                <div class="eligibility-detail-row">
                    <span class="text-muted">Next appointment</span>
                    <span class="fw-bold text-primary"><?= esc(
                        $formatDate($nextAppointment["scheduled_at"] ?? null),
                    ) ?></span>
                </div>
            </div>
        </div>

        <div class="card-suggested">
            <span class="suggested-tag">Next Step</span>
            <?php if ($nextAppointment !== null): ?>
                <h4 class="suggested-title"><?= esc(
                    $nextAppointment["title"] ?? "Scheduled appointment",
                ) ?></h4>
                <p class="suggested-subtitle"><?= esc(
                    $formatDate(
                        $nextAppointment["scheduled_at"] ?? null,
                        "M d, Y h:i A",
                    ),
                ) ?></p>
                <div class="suggested-details">
                    <div class="suggested-detail-item">
                        <i class="fa-solid fa-location-dot"></i>
                        <span><?= esc(
                            $nextAppointment["location"] ?? "Location pending",
                        ) ?></span>
                    </div>
                </div>
            <?php elseif ($events !== []): ?>
                <?php $suggested = $events[0]; ?>
                <h4 class="suggested-title"><?= esc($suggested["title"]) ?></h4>
                <p class="suggested-subtitle">Closest available drive</p>
                <div class="suggested-details">
                    <div class="suggested-detail-item">
                        <i class="fa-solid fa-location-dot"></i>
                        <span><?= esc($suggested["location"]) ?></span>
                    </div>
                    <div class="suggested-detail-item">
                        <i class="fa-regular fa-calendar"></i>
                        <span><?= esc(
                            $formatDate(
                                $suggested["event_date"] ?? null,
                                "M d",
                            ),
                        ) ?>, <?= esc(
    (string) ($suggested["start_time"] ?? ""),
) ?> - <?= esc((string) ($suggested["end_time"] ?? "")) ?></span>
                    </div>
                </div>
            <?php else: ?>
                <h4 class="suggested-title">Watch for new drives</h4>
                <p class="suggested-subtitle">Approved events will appear here.</p>
            <?php endif; ?>

            <button class="btn btn-sm btn-primary w-100 shadow-sm" data-bs-toggle="modal" data-bs-target="#bookAppointmentModal">
                Book appointment
            </button>
        </div>

        <div class="flex-grow-1">
            <h3 class="h6 fw-bold mb-3">Recent activity</h3>
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white h-100">
                <div class="timeline" style="margin-left: 0.25rem;">
                    <div class="timeline-item" style="padding-bottom: 1.5rem;">
                        <div class="timeline-title" style="font-size: 0.85rem;">Profile <?= $profileComplete
                            ? "completed"
                            : "started" ?></div>
                        <div class="timeline-date" style="font-size: 0.75rem;"><?= esc(
                            $formatDate(
                                $profile["updated_at"] ??
                                    ($profile["created_at"] ?? null),
                            ),
                        ) ?></div>
                    </div>
                    <div class="timeline-item" style="padding-bottom: 1.5rem;">
                        <div class="timeline-title" style="font-size: 0.85rem;">QR ID <?= $activeQrToken
                            ? "activated"
                            : "locked until profile completion" ?></div>
                        <div class="timeline-date" style="font-size: 0.75rem;"><?= esc(
                            $formatDate($profile["qr_generated_at"] ?? null),
                        ) ?></div>
                    </div>
                    <div class="timeline-item pb-0 border-0 mb-0">
                        <div class="timeline-title" style="font-size: 0.85rem;">Latest donation</div>
                        <div class="timeline-date" style="font-size: 0.75rem;"><?= esc(
                            $formatDate($profile["last_donation_at"] ?? null),
                        ) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view("components/book_appointment_modal", [
    "profileComplete" => $profileComplete,
    "events" => $events,
    "bookingQuestionnaires" => $bookingQuestionnaires ?? [],
    "hasIdentityDocument" => $hasIdentityDocument ?? false,
]) ?>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(
    base_url("assets/js/plugins/multistep-form.js"),
    "attr",
) ?>"></script>
<script src="<?= esc(
    base_url("assets/js/donor-booking.js"),
    "attr",
) ?>"></script>
<?= $this->endSection() ?>
