<?php declare(strict_types=1);

$formatDate = static fn(?string $value): string => format_date(
    $value,
    "F d, Y",
    "Date pending",
);
$eventValue = static function (string $input, string $field, string $fallback = '') use ($event): string {
    $value = is_array($event) ? ($event[$field] ?? $fallback) : $fallback;

    if (in_array($field, ['start_time', 'end_time'], true) && $value !== '') {
        $value = substr((string) $value, 0, 5);
    }

    return (string) old($input, $value);
};
$formAction = $isEditing
    ? base_url('organization/request-drive/' . (string) ($event['id'] ?? 0))
    : base_url('organization/request-drive');
?>
<?= $this->extend("layouts/Organization") ?>

<?= $this->section("content") ?>

<!-- Header -->
    <div class="mb-4 pb-2">
        <h2 class="fw-bold text-dark mb-1"><?= $isEditing ? 'Edit blood drive request' : 'Request a blood drive' ?></h2>
        <p class="text-secondary mb-0"><?= $isEditing ? 'Update your pending proposal before Red Cross review begins.' : 'Submit a proposal to coordinate a community blood donation event with the Red Cross.' ?></p>
    </div>

    <div class="row g-4">
        <!-- LEFT COLUMN: Settings Form styled like donor/profile.php -->
        <div class="col-xl-8">
            <form
                action="<?= esc($formAction, "attr") ?>"
                method="POST"
                class="needs-validation"
                novalidate
                data-confirm="true"
                data-confirm-title="<?= esc($isEditing ? 'Save pending request changes?' : 'Submit this blood drive request?', 'attr') ?>"
                data-confirm-text="<?= esc($isEditing ? 'Your organization can keep editing this request only while it remains pending.' : 'This will send your proposal to Red Cross admins for review.', 'attr') ?>"
                data-confirm-icon="question"
                data-confirm-button="<?= esc($isEditing ? 'Save changes' : 'Submit proposal', 'attr') ?>"
            >
                <?= csrf_field() ?>

                <!-- Section: Event Identity -->
                <div class="row mb-4 pb-4 border-bottom border-light">
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <h6 class="fw-bold text-dark mb-1">Identity & Location</h6>
                        <p class="text-muted small pe-md-4 mb-0">Identify the official name and target venue location for the proposed bloodletting drive.</p>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="eventName" class="form-label small fw-medium text-dark">Event name</label>
                                <input type="text" class="form-control" id="eventName" name="event_name" value="<?= esc($eventValue("event_name", "title")) ?>" placeholder="e.g. Rotary Bayanihan Bloodletting 2026" required>
                                <div class="invalid-feedback small">Please provide an event name.</div>
                            </div>
                            <div class="col-12">
                                <label for="location" class="form-label small fw-medium text-dark">Preferred location</label>
                                <input type="text" class="form-control" id="location" name="location" value="<?= esc($eventValue("location", "location")) ?>" placeholder="e.g. SM City Naga Activity Center" required>
                                <div class="invalid-feedback small">Please provide the preferred location.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Capacity & Time -->
                <div class="row mb-4 pb-4 border-bottom border-light">
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <h6 class="fw-bold text-dark mb-1">Capacity & Time</h6>
                        <p class="text-muted small pe-md-4 mb-0">Estimate target capacity for slots allocation and select the operating schedule hours.</p>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="expectedSlots" class="form-label small fw-medium text-dark">Expected Slots (Target Donors)</label>
                                <input type="number" class="form-control" id="expectedSlots" name="expected_slots" value="<?= esc($eventValue("expected_slots", "expected_slots")) ?>" placeholder="e.g. 50" min="1" required>
                                <div class="invalid-feedback small">Please enter expected slots (minimum 1).</div>
                            </div>
                            <div class="col-md-4">
                                <label for="startTime" class="form-label small fw-medium text-dark">Start time</label>
                                <input type="time" class="form-control" id="startTime" name="start_time" value="<?= esc($eventValue("start_time", "start_time")) ?>" required>
                                <div class="invalid-feedback small">Please specify the preferred starting time.</div>
                            </div>
                            <div class="col-md-4">
                                <label for="endTime" class="form-label small fw-medium text-dark">End time</label>
                                <input type="time" class="form-control" id="endTime" name="end_time" value="<?= esc($eventValue("end_time", "end_time")) ?>" required>
                                <div class="invalid-feedback small">Please specify the preferred ending time.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Schedule Preference -->
                <div class="row mb-4 pb-4 border-bottom border-light">
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <h6 class="fw-bold text-dark mb-1">Schedule Preference</h6>
                        <p class="text-muted small pe-md-4 mb-0">Specify the preferred calendar date. You can reference active chapter bookings on the right panel.</p>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="eventDate" class="form-label small fw-medium text-dark">Preferred Date</label>
                                <input type="date" class="form-control" id="eventDate" name="event_date" value="<?= esc($eventValue("event_date", "event_date", date("Y-m-d"))) ?>" required>
                                <div class="invalid-feedback small">Please select a preferred date.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Details & Goals -->
                <div class="row mb-4 pb-4 border-bottom border-light">
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <h6 class="fw-bold text-dark mb-1">Proposal Goals</h6>
                        <p class="text-muted small pe-md-4 mb-0">Detail target demographics, logistics requests, or marketing support needed from the Red Cross team.</p>
                    </div>
                    <div class="col-12 col-md-8">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="details" class="form-label small fw-medium text-dark">Event Details &amp; Objectives</label>
                                <textarea class="form-control" id="details" name="details" rows="5" placeholder="Provide background on the event, logistics support requested from Red Cross, etc..." required><?= esc($eventValue("details", "description")) ?></textarea>
                                <div class="invalid-feedback small">Please provide additional details or proposal goals.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Bar -->
                <div class="d-flex justify-content-end align-items-center pt-3 mt-4">
                    <a href="<?= esc($isEditing ? base_url("organization/dashboard") : current_url(), "attr") ?>" class="btn btn-link text-muted text-decoration-none small fw-medium me-3">Discard details</a>
                    <button type="submit" class="btn btn-danger fw-bold shadow-sm border-0 px-4 py-2"><?= $isEditing ? 'Save pending request' : 'Submit proposal' ?></button>
                </div>
            </form>
        </div>

        <!-- RIGHT COLUMN: Event Availability List -->
        <div class="col-xl-4">
            <div class="position-sticky" style="top: 2rem;">
                <div class="card border shadow-sm rounded-4 bg-white">
                    <div class="card-body p-4">
                        <div class="border-bottom border-light pb-3 mb-4">
                            <h6 class="fw-bold text-dark mb-1">Chapter Schedule</h6>
                            <p class="text-muted small mb-0">Check booked dates to avoid operational schedule conflicts.</p>
                        </div>

                        <div class="chapter-schedule-list pe-2 ms-1 mb-4">
                            <div class="timeline">
                                <?php foreach ($scheduledEvents as $index => $event): ?>
                                    <div class="timeline-item <?= $index === count($scheduledEvents) - 1 ? 'pb-0 border-0 mb-0' : '' ?>">
                                        <div class="timeline-title text-sm text-bold"><?= esc((string) $event['title']) ?></div>
                                        <div class="timeline-date text-xs text-secondary mb-1"><?= esc($formatDate($event['event_date'] ?? null)) ?></div>
                                        <span class="text-secondary small d-block" style="font-size: 0.75rem;"><i class="fa-solid fa-location-dot me-1 text-muted"></i> <?= esc((string) $event['location']) ?></span>
                                    </div>
                                <?php endforeach; ?>

                                <?php if ($scheduledEvents === []): ?>
                                    <div class="text-secondary small">No upcoming approved drives are on the chapter schedule yet.</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-auto pt-3 border-top border-light">
                            <div class="d-flex align-items-center gap-2 mb-2" style="font-size: 0.85rem;">
                                <i class="fa-solid fa-triangle-exclamation text-warning"></i>
                                <span class="fw-bold text-dark">Resource Allocation Policy</span>
                            </div>
                            <p class="text-secondary small mb-0 lh-base" style="font-size: 0.75rem;">
                                PRC Camarines Sur allows a maximum of 1 large community drive per day to guarantee sufficient staff, medical supplies, and transport resources. Please check these dates before finalizing your proposal date.
                            </p>
                        </div>
                    </div>
                </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
