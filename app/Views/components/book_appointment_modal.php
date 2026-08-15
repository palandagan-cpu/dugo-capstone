<?php
declare(strict_types=1);

$profileComplete = (bool) ($profileComplete ?? false);
$events = $events ?? [];
$bookingQuestionnaires = $bookingQuestionnaires ?? [];
$hasIdentityDocument = (bool) ($hasIdentityDocument ?? false);
$showDonorTypeStep = (bool) ($showDonorTypeStep ?? true);

$formatDate = static fn(
    ?string $value,
    string $format = "D, M d, Y",
): string => format_date($value, $format, "Date pending");

$formatTime = static fn(?string $value): string => format_date(
    $value,
    "g:i A",
    "Time pending",
);
?>
<div class="modal fade" id="bookAppointmentModal" tabindex="-1" aria-labelledby="bookAppointmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="text-uppercase small fw-bold text-danger mb-1">Appointment wizard</p>
                    <h5 class="modal-title fw-bold text-dark" id="bookAppointmentModalLabel">Book a Donation</h5>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <?php if (!$profileComplete): ?>
                    <div class="text-center py-4">
                        <div class="icon-shape text-bg-warning rounded-circle mx-auto mb-3">
                            <i class="fa-solid fa-user-check"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">Complete your profile first</h5>
                        <p class="text-secondary mb-4">
                            Appointment booking is blocked until your required donor profile details are complete.
                        </p>
                        <a href="<?= esc(base_url(
                            "profile",
                        ), 'attr') ?>" class="btn btn-danger fw-semibold px-4">Complete profile</a>
                    </div>
                <?php elseif ($events === []): ?>
                    <div class="text-center py-4">
                        <div class="icon-shape text-bg-light rounded-circle mx-auto mb-3 text-danger">
                            <i class="fa-regular fa-calendar-xmark"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2">No bookable drives yet</h5>
                        <p class="text-secondary mb-4">
                            Approved blood drives with open slots will appear here once admin publishes them.
                        </p>
                        <button type="button" class="btn btn-outline-secondary fw-semibold px-4" data-bs-dismiss="modal">Close</button>
                    </div>
                <?php else: ?>
                    <form action="<?= esc(base_url(
                        "appointments/book",
                    ), 'attr') ?>" method="post" enctype="multipart/form-data" class="needs-validation multisteps-form-wrapper" data-booking-wizard data-has-identity-document="<?= $hasIdentityDocument
    ? "true"
    : "false" ?>" novalidate>
                        <?= csrf_field() ?>

                        <!-- Premium Styled Multi-step Progress Bar -->
                        <div class="multisteps-form__progress mb-5" aria-label="Booking steps">
                            <?php foreach (
                                [
                                    "Event",
                                    "Donor type",
                                    "Questions",
                                    "Document",
                                    "Time",
                                    "Confirm",
                                ]
                                as $index => $step
                            ): ?>
                                <?php $stepNumber = $index + 1; ?>
                                <button class="multisteps-form__progress-btn <?= $index ===
                                0
                                    ? "js-active"
                                    : "" ?> <?= $stepNumber === 2 && ! $showDonorTypeStep
    ? "d-none"
    : "" ?>" type="button" title="<?= esc(
    $step,
) ?>" <?= $stepNumber === 2 && ! $showDonorTypeStep
    ? 'data-skip-step="true"'
    : "" ?>>
                                    <span><?= esc($step) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <!-- Step 1 Pane -->
                        <div class="step-pane" id="step-pane-1" data-booking-step>
                            <h6 class="fw-bold text-dark mb-3">Step 1: Select a blood drive event</h6>
                            <div class="row g-3">
                                <?php foreach ($events as $event): ?>
                                    <div class="col-md-6">
                                        <label class="border rounded-4 p-3 bg-light bg-opacity-50 h-100 w-100">
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input"
                                                    type="radio"
                                                    name="event_id"
                                                    value="<?= esc(
                                                        (string) $event["id"],
                                                        "attr",
                                                    ) ?>"
                                                    data-event-option
                                                    data-start-time="<?= esc(
                                                        substr(
                                                            (string) ($event[
                                                                "start_time"
                                                            ] ?? ""),
                                                            0,
                                                            5,
                                                        ),
                                                        "attr",
                                                    ) ?>"
                                                    data-end-time="<?= esc(
                                                        substr(
                                                            (string) ($event[
                                                                "end_time"
                                                            ] ?? ""),
                                                            0,
                                                            5,
                                                        ),
                                                        "attr",
                                                    ) ?>"
                                                    required
                                                >
                                                <span class="form-check-label">
                                                    <span class="fw-bold text-dark d-block"><?= esc(
                                                        $event["title"],
                                                    ) ?></span>
                                                    <span class="small text-secondary d-block"><?= esc(
                                                        $formatDate(
                                                            $event[
                                                                "event_date"
                                                            ] ?? null,
                                                        ),
                                                    ) ?> &bull; <?= esc(
     $formatTime($event["start_time"] ?? null),
 ) ?> - <?= esc($formatTime($event["end_time"] ?? null)) ?></span>
                                                    <span class="small text-secondary d-block"><i class="fa-solid fa-location-dot me-1"></i><?= esc(
                                                        $event["location"],
                                                    ) ?></span>
                                                    <span class="small text-danger fw-semibold"><?= esc(
                                                        (string) $event[
                                                            "available_slots"
                                                        ],
                                                    ) ?> slots available</span>
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback d-block mt-2" data-booking-error></div>
                        </div>

                        <!-- Step 2 Pane -->
                        <div class="step-pane d-none" id="step-pane-2" data-booking-step <?= ! $showDonorTypeStep
    ? 'data-skip-step="true"'
    : "" ?>>
                            <h6 class="fw-bold text-dark mb-3">Step 2: Choose donation type</h6>
                            <div class="row g-3">
                                <?php foreach (
                                    [
                                        "first_time" => "First-time donor",
                                        "regular" => "Regular donor",
                                    ]
                                    as $type => $label
                                ): ?>
                                    <?php $questionnaire =
                                        $bookingQuestionnaires[$type][
                                            "questionnaire"
                                        ] ?? null; ?>
                                    <?php $questions =
                                        $bookingQuestionnaires[$type][
                                            "questions"
                                        ] ?? []; ?>
                                    <div class="col-md-6">
                                        <label class="border rounded-4 p-3 bg-light bg-opacity-50 h-100 w-100">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="donation_type" value="<?= esc(
                                                    $type,
                                                    "attr",
                                                ) ?>" data-donation-type required <?= ! $showDonorTypeStep && $type === "regular"
    ? "checked"
    : "" ?>>
                                                <span class="form-check-label">
                                                    <span class="fw-bold text-dark d-block"><?= esc(
                                                        $label,
                                                    ) ?></span>
                                                    <span class="small text-secondary d-block"><?= esc(
                                                        $questionnaire[
                                                            "title"
                                                        ] ??
                                                            "No active questionnaire yet",
                                                    ) ?></span>
                                                    <span class="small text-danger fw-semibold"><?= esc(
                                                        (string) count(
                                                            $questions,
                                                        ),
                                                    ) ?> active questions</span>
                                                </span>
                                            </div>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback d-block mt-2" data-booking-error></div>
                        </div>

                        <!-- Step 3 Pane -->
                        <div class="step-pane d-none" id="step-pane-3" data-booking-step>
                            <h6 class="fw-bold text-dark mb-3">Step 3: Answer the matching questionnaire</h6>
                            <?php foreach (
                                [
                                    "first_time" => "First-time donor",
                                    "regular" => "Regular donor",
                                ]
                                as $type => $label
                            ): ?>
                                <?php $questions =
                                    $bookingQuestionnaires[$type][
                                        "questions"
                                    ] ?? []; ?>
                                <div class="booking-question-set d-none" data-question-set="<?= esc(
                                    $type,
                                    "attr",
                                ) ?>">
                                    <p class="text-secondary small mb-3"><?= esc(
                                        $label,
                                    ) ?> screening</p>
                                    <?php foreach ($questions as $question): ?>
                                        <div class="border rounded-4 p-3 mb-3">
                                            <p class="fw-semibold text-dark mb-3"><?= esc(
                                                $question["question_text"],
                                            ) ?></p>
                                            <div class="d-flex gap-3">
                                                <label class="form-check mb-0">
                                                    <input class="form-check-input" type="radio" name="answers[<?= esc(
                                                        (string) $question[
                                                            "id"
                                                        ],
                                                        "attr",
                                                    ) ?>]" value="yes">
                                                    <span class="form-check-label">Yes</span>
                                                </label>
                                                <label class="form-check mb-0">
                                                    <input class="form-check-input" type="radio" name="answers[<?= esc(
                                                        (string) $question[
                                                            "id"
                                                        ],
                                                        "attr",
                                                    ) ?>]" value="no">
                                                    <span class="form-check-label">No</span>
                                                </label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if ($questions === []): ?>
                                        <div class="alert alert-warning">Admin must add active questions before this donor type can be booked.</div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                            <div class="invalid-feedback d-block mt-2" data-booking-error></div>
                        </div>

                        <!-- Step 4 Pane -->
                        <div class="step-pane d-none" id="step-pane-4" data-booking-step>
                            <h6 class="fw-bold text-dark mb-3">Step 4: Upload document if required</h6>
                            <?php if ($hasIdentityDocument): ?>
                                <div class="alert alert-success">
                                    You already have an identity document on file. You may upload a newer one, or continue with the existing document.
                                </div>
                            <?php endif; ?>
                            <div class="alert alert-info d-none" data-regular-document-note>
                                Regular donor selected. We will use the identity document already saved on your profile.
                            </div>
                            <div data-first-time-document>
                                <p class="text-secondary small">First-time donor bookings require a valid ID or supporting document for staff review.</p>
                                <input type="file" name="document_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png" data-document-input>
                                <div class="form-text">Accepted: PDF, JPG, PNG. Maximum 4 MB.</div>
                            </div>
                            <div class="invalid-feedback d-block mt-2" data-booking-error></div>
                        </div>

                        <!-- Step 5 Pane -->
                        <div class="step-pane d-none" id="step-pane-5" data-booking-step>
                            <h6 class="fw-bold text-dark mb-3">Step 5: Select time slot</h6>
                            <select name="scheduled_time" class="form-select" data-time-slot-select required>
                                <option value="">Choose an event first</option>
                            </select>
                            <div class="invalid-feedback d-block mt-2" data-booking-error></div>
                        </div>

                        <!-- Step 6 Pane -->
                        <div class="step-pane d-none" id="step-pane-6" data-booking-step>
                            <h6 class="fw-bold text-dark mb-3">Step 6: Confirm booking</h6>
                            <div class="border rounded-4 p-3 bg-light bg-opacity-50 mb-3">
                                <div class="small text-secondary">Selected event</div>
                                <div class="fw-bold text-dark" data-summary-event>Not selected</div>
                                <hr>
                                <div class="small text-secondary">Donation type</div>
                                <div class="fw-bold text-dark" data-summary-type>Not selected</div>
                                <hr>
                                <div class="small text-secondary">Time slot</div>
                                <div class="fw-bold text-dark" data-summary-time>Not selected</div>
                            </div>
                            <p class="text-secondary small mb-0">
                                First-time donor appointments are saved as pending review. Regular donor appointments are booked immediately.
                            </p>
                        </div>

                        <!-- Wizard Footer Buttons -->
                        <div class="d-flex justify-content-between gap-3 mt-4">
                            <button type="button" class="btn btn-outline-secondary fw-semibold px-4 js-btn-prev">Back</button>
                            <button type="button" class="btn btn-danger fw-semibold px-4 js-btn-next">Next</button>
                            <button type="submit" class="btn btn-danger fw-semibold px-4 d-none" data-booking-submit>Submit booking</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
