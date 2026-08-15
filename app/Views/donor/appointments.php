<?php
declare(strict_types=1);

$formatDate = static fn(?string $value, string $format = 'M d'): string => format_date(
    $value,
    $format,
    'Pending',
);

$appointmentStatusClass = static function (?string $status): string {
    return match ($status) {
        'booked', 'checked_in', 'completed' => 'status-ok',
        'pending_review' => 'status-low',
        'rejected', 'cancelled', 'missed' => 'status-critical',
        default => 'status-low',
    };
};

$appointmentStatusLabel = static function (?string $status): string {
    return match ($status) {
        'pending_review' => 'Pending document review',
        'booked' => 'Booked',
        'checked_in' => 'Checked in',
        'completed' => 'Completed',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
        'missed' => 'Missed',
        default => format_label((string) ($status ?? 'Pending')),
    };
};
?>
<?= $this->extend('layouts/Donors') ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= esc(base_url('assets/js/plugins/calendar.css'), 'attr') ?>">
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Schedule appointment</h2>
    <p class="text-secondary mb-0">Use the calendar to find an approved blood drive, then complete screening and choose your time.</p>
</div>

<?php if (! $profileComplete): ?>
<div class="alert alert-warning mb-4" role="alert">
    Complete your donor profile before booking an appointment.
    <a href="<?= esc(base_url('profile'), 'attr') ?>" class="alert-link">Update profile</a>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-8">
        <section class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white mb-4" aria-labelledby="appointments-calendar-title">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <div>
                    <h3 class="h5 fw-bold text-dark mb-1" id="appointments-calendar-title">Donation calendar</h3>
                    <p class="text-secondary small mb-0">Interact with the calendar to book or view appointments.</p>
                    <div class="d-flex flex-wrap gap-3 mt-2" aria-hidden="true">
                        <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                            <span class="calendar-legend-dot dot-active"></span>
                            <span>Bookable Blood Drive</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                            <span class="calendar-legend-dot dot-pending"></span>
                            <span>Appointment Pending</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                            <span class="calendar-legend-dot dot-completed"></span>
                            <span>Confirmed Appointment</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 text-xs text-secondary">
                            <span class="calendar-legend-dot dot-cancelled"></span>
                            <span>Cancelled / Rejected</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div
                    id="appointments-calendar"
                    data-add-event-label="Book Appointment"
                    data-modal-target="bookAppointmentModal"
                    data-edit-modal-target="appointmentDetailsModal"
                    data-calendar-events="<?= esc($calendarEventsJson ?? '[]', 'attr') ?>"
                    data-initial-date="<?= esc(date('Y-m-d'), 'attr') ?>"
                    data-content-height="560"
                ></div>
            </div>
        </section>
    </div>

    <div class="col-xl-4">
        <div class="sticky-sidebar-top">
            <h6 class="dashboard-section-title">Your appointments</h6>

            <div class="donor-appointments-list">
                <?php foreach ($appointments as $appointment): ?>
                <?php $month = $formatDate($appointment['scheduled_at'] ?? null, 'M'); ?>
                <?php $day = $formatDate($appointment['scheduled_at'] ?? null, 'd'); ?>
                 <div class="card card-appointment mb-3">
                    <div class="card-body p-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-3">
                                <div class="appointment-date-badge">
                                    <span class="badge-month"><?= esc(strtoupper($month)) ?></span>
                                    <span class="badge-day"><?= esc($day) ?></span>
                                </div>
    
                                <div>
                                    <h6 class="appointment-title"><?= esc($appointment['title'] ?? 'Blood drive appointment') ?></h6>
                                    <p class="appointment-meta">
                                        <i class="fa-regular fa-clock"></i>
                                        <?= esc($formatDate($appointment['scheduled_at'] ?? null, 'h:i A')) ?> &bull; <?= esc($appointment['location'] ?? 'Location pending') ?>
                                    </p>
                                </div>
                            </div>
    
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="status-badge <?= esc($appointmentStatusClass((string) ($appointment['status'] ?? '')), 'attr') ?>">
                                        <?= esc($appointmentStatusLabel((string) ($appointment['status'] ?? ''))) ?>
                                    </span>
                                    <?php if (in_array((string) ($appointment['status'] ?? ''), ['pending_review', 'booked'], true)): ?>
                                    <form action="<?= esc(base_url('appointments/' . (string) $appointment['id'] . '/cancel'), 'attr') ?>" method="post" class="d-inline mb-0" data-confirm="true" data-confirm-title="Cancel appointment?" data-confirm-text="Are you sure you want to cancel this appointment?" data-confirm-button="Yes, cancel">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2.5 mb-0 fw-semibold text-xxs d-inline-flex align-items-center gap-1">
                                            <i class="fa-solid fa-xmark"></i> Cancel
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
    
                        <?php if (! empty($appointment['document_remarks'])): ?>
                        <div class="border-top border-light-subtle mt-2 pt-2 text-secondary" style="font-size: 0.75rem;">
                            <span class="fw-bold text-dark"><i class="fa-solid fa-comment-dots text-danger me-1"></i> Reviewer note:</span>
                            <?= esc($appointment['document_remarks']) ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if ($appointments === []): ?>
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-muted">
                You do not have appointment records yet.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('components/book_appointment_modal', [
    'profileComplete' => $profileComplete,
    'events' => $events ?? [],
    'bookingQuestionnaires' => $bookingQuestionnaires ?? [],
    'hasIdentityDocument' => $hasIdentityDocument ?? false,
    'showDonorTypeStep' => empty($profile['last_donation_at'] ?? null),
]) ?>

<!-- Appointment Details Modal -->
<div class="modal fade" id="appointmentDetailsModal" tabindex="-1" aria-labelledby="appointmentDetailsModalLabel" aria-hidden="true" data-cancel-url-prefix="<?= esc(base_url('appointments'), 'attr') ?>">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 bg-white">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark" id="appointmentDetailsModalLabel">
                    <i class="fa-regular fa-calendar-check text-danger me-2"></i>
                    Appointment details
                </h5>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    <div>
                        <span class="text-secondary small d-block mb-1">Appointment Type</span>
                        <h6 class="fw-bold text-dark mb-0" id="detailTitle">Blood drive appointment</h6>
                    </div>
                    
                    <div class="border-top pt-2">
                        <span class="text-secondary small d-block mb-1">Date & Time</span>
                        <p class="fw-semibold text-dark mb-0" id="detailDate">Date pending</p>
                    </div>

                    <div class="border-top pt-2">
                        <span class="text-secondary small d-block mb-1">Location</span>
                        <p class="fw-semibold text-dark mb-0" id="detailLocation">Location pending</p>
                    </div>

                    <div class="border-top pt-2">
                        <span class="text-secondary small d-block mb-1">Status</span>
                        <span id="detailStatus" class="status-badge">Status pending</span>
                    </div>

                    <div id="detailRemarkContainer" class="border-top pt-2" style="display: none;">
                        <span class="text-secondary small d-block mb-1"><i class="fa-solid fa-comment-dots text-danger me-1"></i> Reviewer note</span>
                        <div class="p-3 bg-light rounded-3 text-secondary small" id="detailRemarks"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top-0 py-3 d-flex flex-column gap-2">
                <form id="cancelAppointmentForm" action="" method="post" class="w-100 mb-0" style="display: none;" data-confirm="true" data-confirm-title="Cancel appointment?" data-confirm-text="Are you sure you want to cancel this appointment?" data-confirm-button="Yes, cancel">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger fw-semibold px-4 w-100">Cancel Appointment</button>
                </form>
                <button type="button" class="btn btn-outline-secondary fw-semibold px-4 w-100" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= esc(base_url('assets/js/plugins/multistep-form.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/donor-booking.js'), 'attr') ?>"></script>
<script src="<?= esc(base_url('assets/js/plugins/calendar.js'), 'attr') ?>"></script>
<?= $this->endSection() ?>
