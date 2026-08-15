<?php declare(strict_types=1) ?>
<?= $this->extend("layouts/Landing") ?>

<?= $this->section("content") ?>
<?php
$errors = session("errors") ?? [];
$fieldClass = static fn(string $field): string => isset($errors[$field])
    ? " is-invalid"
    : ""; // Calculate which step to show initially (UX polish for server-side validation errors)
$initialStep = 1;
if ($errors !== []) {
    if (
        isset($errors["requester_name"]) ||
        isset($errors["requester_age"]) ||
        isset($errors["requester_phone"]) ||
        isset($errors["requester_email"]) ||
        isset($errors["requester_address"]) ||
        isset($errors["release_method"])
    ) {
        $initialStep = 1;
    } elseif (isset($errors["hospital_request_form"])) {
        $initialStep = 3;
    } else {
        $initialStep = 2;
    }
}
?>

<div class="py-5" style="background-color: #fcfbfc; min-height: calc(100vh - 200px);">
    <div class="container">
        <div id="blood-request-form-container" data-initial-step="<?= esc((string) $initialStep, 'attr') ?>" class="mx-auto multisteps-form-wrapper" style="max-width: 600px;">
            <!-- Header details -->
            <div class="mb-4 text-center">
                <span class="text-primary small fw-bold text-uppercase d-block mb-1.5" style="letter-spacing: 0.08em;">Recipient request</span>
                <h1 class="h3 fw-extrabold text-dark mb-2">Hospital blood request</h1>
                <p class="text-muted mb-0 small">No account required. Complete these steps to submit your official request form.</p>
            </div>

            <?php if (session("message") !== null): ?>
                <div class="alert alert-success rounded-4 shadow-sm p-3 mb-4" role="alert">
                    <div class="d-flex gap-2">
                        <i class="fa-solid fa-circle-check text-white fs-5 mt-0.5"></i>
                        <div>
                            <h6 class="fw-bold mb-0.5 text-white">Request Submitted</h6>
                            <span class="small text-white"><?= esc(
                                session("message"),
                            ) ?></span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger rounded-4 shadow-sm p-3 mb-4" role="alert">
                    <div class="d-flex gap-2">
                        <i class="fa-solid fa-circle-exclamation text-white fs-5 mt-0.5"></i>
                        <div>
                            <h6 class="fw-bold mb-0.5 text-white">Please check the details</h6>
                            <span class="small text-white">Some required information in the steps is missing or invalid. Check the highlighted steps below.</span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Step-by-Step Navigation Indicators -->
            <div class="multisteps-form mb-4 mt-2">
                <div class="multisteps-form__progress">
                    <button class="multisteps-form__progress-btn" type="button" title="Requester" id="indicator-1">
                        <span>Requester</span>
                    </button>
                    <button class="multisteps-form__progress-btn" type="button" title="Patient" id="indicator-2">
                        <span>Patient</span>
                    </button>
                    <button class="multisteps-form__progress-btn" type="button" title="Document" id="indicator-3">
                        <span>Document</span>
                    </button>
                </div>
            </div>

            <form id="requestForm" action="<?= esc(base_url(
                "request-blood",
            ), 'attr') ?>" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>

                <!-- STEP 1: Requester Information -->
                <div class="step-pane" id="step-pane-1">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-muted text-uppercase fw-bold mb-0" style="letter-spacing: 0.08em;">Requester Information</h2>
                                <span class="badge text-bg-light border">Step 1 of 3</span>
                            </div>

                            <div class="mb-3">
                                <label for="requesterName" class="form-label text-muted small fw-medium mb-1">Full name</label>
                                <input type="text" class="form-control<?= esc($fieldClass(
                                    "requester_name",
                                ), 'attr') ?>" id="requesterName" name="requester_name" value="<?= esc(
    old("requester_name"),
    "attr",
) ?>" placeholder="Your name (the requester)" autocomplete="name" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["requester_name"] ??
                                        "Full name is required.",
                                ) ?></div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="requesterAge" class="form-label text-muted small fw-medium mb-1">Age</label>
                                    <input type="number" class="form-control<?= esc($fieldClass(
                                        "requester_age",
                                    ), 'attr') ?>" id="requesterAge" name="requester_age" value="<?= esc(
    old("requester_age"),
    "attr",
) ?>" placeholder="35" min="18" max="120" required>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["requester_age"] ??
                                            "Age is required.",
                                    ) ?></div>
                                </div>
                                <div class="col-md-8">
                                    <label for="requesterPhone" class="form-label text-muted small fw-medium mb-1">Phone number</label>
                                    <input type="tel" class="form-control<?= esc($fieldClass(
                                        "requester_phone",
                                    ), 'attr') ?>" id="requesterPhone" name="requester_phone" value="<?= esc(
    old("requester_phone"),
    "attr",
) ?>" placeholder="+63 9XX XXX XXXX" autocomplete="tel" required>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["requester_phone"] ??
                                            "Phone number is required.",
                                    ) ?></div>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label for="requesterEmail" class="form-label text-muted small fw-medium mb-1">Email address</label>
                                <input type="email" class="form-control<?= esc($fieldClass(
                                    "requester_email",
                                ), 'attr') ?>" id="requesterEmail" name="requester_email" value="<?= esc(
    old("requester_email"),
    "attr",
) ?>" placeholder="you@example.com" autocomplete="email" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["requester_email"] ??
                                        "A valid email address is required.",
                                ) ?></div>
                            </div>

                            <div class="mt-3">
                                <label for="requesterAddress" class="form-label text-muted small fw-medium mb-1">Address</label>
                                <input type="text" class="form-control<?= esc($fieldClass(
                                    "requester_address",
                                ), 'attr') ?>" id="requesterAddress" name="requester_address" value="<?= esc(
    old("requester_address"),
    "attr",
) ?>" placeholder="Street, barangay, city" autocomplete="street-address" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["requester_address"] ??
                                        "Address is required.",
                                ) ?></div>
                            </div>

                            <div class="mt-3">
                                <label for="releaseMethod" class="form-label text-muted small fw-medium mb-1">How should the blood be released?</label>
                                <select class="form-select<?= esc($fieldClass(
                                    "release_method",
                                ), 'attr') ?>" id="releaseMethod" name="release_method" required>
                                    <option value="pickup" <?= old(
    "release_method",
    "pickup",
) === "pickup"
    ? "selected"
    : "" ?>>Ready for pickup</option>
                                    <option value="delivery" <?= old(
    "release_method",
) === "delivery"
    ? "selected"
    : "" ?>>For delivery</option>
                                </select>
                                <div class="form-text small">Choose pickup if a representative will claim it. Choose delivery if transport should be coordinated.</div>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["release_method"] ??
                                        "Select how the blood should be released.",
                                ) ?></div>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-primary w-100 shadow-sm d-flex align-items-center justify-content-center gap-2 js-btn-next">
                        Continue to patient details <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                <!-- STEP 2: Patient & Blood Details -->
                <div class="step-pane d-none" id="step-pane-2">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-muted text-uppercase fw-bold mb-0" style="letter-spacing: 0.08em;">Patient &amp; Blood Details</h2>
                                <span class="badge text-bg-light border">Step 2 of 3</span>
                            </div>

                            <div class="mb-3">
                                <label for="patientName" class="form-label text-muted small fw-medium mb-1">Patient full name</label>
                                <input type="text" class="form-control<?= esc($fieldClass(
                                    "patient_name",
                                ), 'attr') ?>" id="patientName" name="patient_name" value="<?= esc(
    old("patient_name"),
    "attr",
) ?>" placeholder="Patient's full name" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["patient_name"] ??
                                        "Patient full name is required.",
                                ) ?></div>
                            </div>

                            <div class="row g-3">
                                <div class="col-6 col-md-4">
                                    <label for="patientAge" class="form-label text-muted small fw-medium mb-1">Age</label>
                                    <input type="number" class="form-control<?= esc($fieldClass(
                                        "patient_age",
                                    ), 'attr') ?>" id="patientAge" name="patient_age" value="<?= esc(
    old("patient_age"),
    "attr",
) ?>" placeholder="40" min="0" max="120" required>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["patient_age"] ??
                                            "Patient age is required.",
                                    ) ?></div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <label for="patientSex" class="form-label text-muted small fw-medium mb-1">Sex</label>
                                    <select class="form-select<?= esc($fieldClass(
                                        "patient_sex",
                                    ), 'attr') ?>" id="patientSex" name="patient_sex" required>
                                        <?php foreach (
                                            ["Female", "Male"]
                                            as $sex
                                        ): ?>
                                            <option value="<?= esc(
                                                $sex,
                                                "attr",
                                            ) ?>" <?= old(
    "patient_sex",
    "Female",
) === $sex
    ? "selected"
    : "" ?>><?= esc($sex) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["patient_sex"] ?? "Select sex.",
                                    ) ?></div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="patientStatus" class="form-label text-muted small fw-medium mb-1">Status</label>
                                    <select class="form-select<?= esc($fieldClass(
                                        "patient_status",
                                    ), 'attr') ?>" id="patientStatus" name="patient_status" required>
                                        <?php foreach (
                                            ["Stable", "Urgent", "Critical"]
                                            as $status
                                        ): ?>
                                            <option value="<?= esc(
                                                $status,
                                                "attr",
                                            ) ?>" <?= old(
    "patient_status",
    "Stable",
) === $status
    ? "selected"
    : "" ?>><?= esc($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["patient_status"] ??
                                            "Select status.",
                                    ) ?></div>
                                </div>
                            </div>

                            <div class="row g-3 mt-1">
                                <div class="col-6 col-md-4">
                                    <label for="bloodType" class="form-label text-muted small fw-medium mb-1">Blood type</label>
                                    <select class="form-select<?= esc($fieldClass(
                                        "blood_type",
                                    ), 'attr') ?>" id="bloodType" name="blood_type" required>
                                        <?php foreach (
                                            blood_types()
                                            as $bloodType
                                        ): ?>
                                            <option value="<?= esc(
                                                $bloodType,
                                                "attr",
                                            ) ?>" <?= old(
    "blood_type",
    "O+",
) === $bloodType
    ? "selected"
    : "" ?>><?= esc($bloodType) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["blood_type"] ??
                                            "Select blood type.",
                                    ) ?></div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="bloodComponent" class="form-label text-muted small fw-medium mb-1">Components</label>
                                    <select class="form-select<?= esc($fieldClass(
                                        "blood_component",
                                    ), 'attr') ?>" id="bloodComponent" name="blood_component" required>
                                        <?php foreach (
                                            [
                                                "Whole Blood",
                                                "Packed RBC",
                                                "Platelets",
                                                "Plasma",
                                            ]
                                            as $component
                                        ): ?>
                                            <option value="<?= esc(
                                                $component,
                                                "attr",
                                            ) ?>" <?= old(
    "blood_component",
    "Whole Blood",
) === $component
    ? "selected"
    : "" ?>><?= esc($component) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback"><?= esc(
                                        $errors["blood_component"] ??
                                            "Select component.",
                                    ) ?></div>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label for="unitsNeeded" class="form-label text-muted small fw-medium mb-1">Units needed</label>
                                <input type="number" class="form-control<?= esc($fieldClass(
                                    "units_needed",
                                ), 'attr') ?>" id="unitsNeeded" name="units_needed" value="<?= esc(
    old("units_needed", "2"),
    "attr",
) ?>" min="1" max="20" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["units_needed"] ??
                                        "Enter 1 to 20 units.",
                                ) ?></div>
                            </div>

                            <div class="mt-3">
                                <label for="diagnosis" class="form-label text-muted small fw-medium mb-1">Diagnosis / transfusion indication</label>
                                <textarea class="form-control<?= esc($fieldClass(
                                    "diagnosis",
                                ), 'attr') ?>" id="diagnosis" name="diagnosis" rows="3" placeholder="State patient's medical diagnosis or indication for blood transfusion" required><?= esc(
    old("diagnosis"),
) ?></textarea>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["diagnosis"] ??
                                        "Diagnosis or indication is required.",
                                ) ?></div>
                            </div>

                            <div class="mt-3">
                                <label for="physician" class="form-label text-muted small fw-medium mb-1">Attending physician (printed name &amp; signature)</label>
                                <input type="text" class="form-control<?= esc($fieldClass(
                                    "physician",
                                ), 'attr') ?>" id="physician" name="physician" value="<?= esc(
    old("physician"),
    "attr",
) ?>" placeholder="Dr. Juan Dela Cruz, MD" required>
                                <div class="invalid-feedback"><?= esc(
                                    $errors["physician"] ??
                                        "Attending physician is required.",
                                ) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-secondary w-100 js-btn-prev">
                                Back
                            </button>
                        </div>
                        <div class="col-8">
                            <button type="button" class="btn btn-primary w-100 shadow-sm d-flex align-items-center justify-content-center gap-2 js-btn-next">
                                Continue to upload <i class="fa-solid fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STEP 3: Upload Request Form & Submit -->
                <div class="step-pane d-none" id="step-pane-3">
                    <div class="card border-0 shadow-sm rounded-4 mb-4">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h2 class="h6 text-muted text-uppercase fw-bold mb-0" style="letter-spacing: 0.08em;">Official hospital form</h2>
                                <span class="badge text-bg-light border">Step 3 of 3</span>
                            </div>

                            <p class="text-muted small mb-3">Please upload the official hospital blood request form containing the attending physician's signature.</p>

                            <div class="card-dashed rounded-4 p-4 text-center bg-light bg-opacity-25" id="upload-dropzone">
                                <i class="fa-regular fa-file-pdf text-primary display-6 mb-2"></i>
                                <div class="fw-bold text-dark mb-1 small">Upload hospital request form</div>
                                <div class="text-muted mb-3" style="font-size: 0.75rem;">PDF, JPG, or PNG up to 10MB</div>

                                <label for="hospitalRequestForm" class="btn btn-light bg-white border-light-subtle btn-sm fw-semibold px-3 py-1.5 btn-hover-border">
                                    Choose file
                                </label>
                                <input class="form-control visually-hidden<?= esc($fieldClass(
                                    "hospital_request_form",
                                ), 'attr') ?>" type="file" id="hospitalRequestForm" name="hospital_request_form" accept=".pdf,.jpg,.jpeg,.png" required>
                                <div id="file-selected-name" class="text-success small fw-medium mt-2.5 d-none"></div>
                            </div>
                            <?php if (
                                isset($errors["hospital_request_form"])
                            ): ?>
                                <div class="text-danger small mt-2"><i class="fa-solid fa-triangle-exclamation me-1"></i><?= esc(
                                    $errors["hospital_request_form"],
                                ) ?></div>
                            <?php endif; ?>

                            <!-- Live Summary / Review Pane -->
                            <div class="mt-4 pt-4 border-top border-light-subtle">
                                <h6 class="fw-bold text-dark mb-3" style="font-size: 0.85rem; letter-spacing: 0.05em; text-transform: uppercase; color: #6c757d !important;">Review request details</h6>
                                <div class="row g-3 text-start">
                                    <div class="col-6">
                                        <div class="p-3 bg-light bg-opacity-50 border border-light-subtle rounded-3 h-100">
                                            <span class="text-muted d-block mb-1" style="font-size: 0.65rem; text-transform: uppercase;">REQUESTER</span>
                                            <strong id="review-requester-name" class="text-dark small">-</strong>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 bg-light bg-opacity-50 border border-light-subtle rounded-3 h-100">
                                            <span class="text-muted d-block mb-1" style="font-size: 0.65rem; text-transform: uppercase;">PATIENT</span>
                                            <strong id="review-patient-name" class="text-dark small">-</strong>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 bg-light bg-opacity-50 border border-light-subtle rounded-3 h-100">
                                            <span class="text-muted d-block mb-1" style="font-size: 0.65rem; text-transform: uppercase;">BLOOD DETAILS</span>
                                            <strong id="review-blood-details" class="text-dark small">-</strong>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 bg-light bg-opacity-50 border border-light-subtle rounded-3 h-100">
                                            <span class="text-muted d-block mb-1" style="font-size: 0.65rem; text-transform: uppercase;">PATIENT STATUS</span>
                                            <strong id="review-patient-status" class="text-dark small">-</strong>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="p-3 bg-light bg-opacity-50 border border-light-subtle rounded-3 h-100">
                                            <span class="text-muted d-block mb-1" style="font-size: 0.65rem; text-transform: uppercase;">RELEASE METHOD</span>
                                            <strong id="review-release-method" class="text-dark small">Ready for pickup</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Turnstile -->
                            <?= turnstile_render() ?>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-4">
                            <button type="button" class="btn btn-outline-secondary w-100 js-btn-prev">
                                Back
                            </button>
                        </div>
                        <div class="col-8">
                            <!-- Anti-spam -->
                            <div class="form-extra" aria-hidden="true">
                                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
                            </div>

                            <button type="submit" class="btn btn-primary w-100 shadow-sm d-flex align-items-center justify-content-center gap-2">
                                Submit request <i class="fa-solid fa-circle-check"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<script src="<?= esc(base_url("assets/js/plugins/multistep-form.js"), 'attr') ?>"></script>
<script src="<?= esc(base_url("assets/js/home.js"), 'attr') ?>"></script>
<?= $this->endSection() ?>
