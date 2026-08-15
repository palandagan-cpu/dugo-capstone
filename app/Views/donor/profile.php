<?php
declare(strict_types=1);

$errors = session()->getFlashdata("errors") ?? [];
$bloodType = old("blood_type", $profile["blood_type"] ?? "Unknown");
$qrReady =
    $profileComplete && is_string($activeQrToken) && $activeQrToken !== "";
$donorDocuments = $donorDocuments ?? [];
$documentLabel = static fn(string $type): string => match ($type) {
    "medical_document" => "Medical document",
    default => "Valid ID",
};
$documentIcon = static fn(string $type): string => match ($type) {
    "medical_document" => "fa-file-medical",
    default => "fa-id-card",
};
?>
<?= $this->extend("layouts/Donors") ?>

<?= $this->section("content") ?>

<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Donor profile</h2>
    <p class="text-secondary mb-0">Complete your basic donor information to activate your digital ID.</p>
</div>



<?php if ($errors !== []): ?>
<div class="alert alert-danger mb-4" role="alert">
    <strong>Please review your profile details.</strong>
    <ul class="mb-0 mt-2">
        <?php foreach ($errors as $error): ?>
            <li><?= esc($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-8">
        <form action="<?= esc(base_url(
            "profile",
        ), 'attr') ?>" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrf_field() ?>

            <div class="row settings-section">
                <div class="col-12 col-md-4 section-title-col">
                    <h6 class="section-title">Identity</h6>
                    <p class="section-desc">Your legal name, sex, birthdate, and known blood type.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label small fw-medium text-dark">First name<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?= esc(
                                old("first_name", $profile["first_name"] ?? ""),
                            ) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label small fw-medium text-dark">Last name<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?= esc(
                                old("last_name", $profile["last_name"] ?? ""),
                            ) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="sex" class="form-label small fw-medium text-dark">Sex<span class="text-danger ms-1">*</span></label>
                            <select class="form-select" id="sex" name="sex" required>
                                <option value="" <?= old(
                                    "sex",
                                    $profile["sex"] ?? "",
                                ) === ""
                                    ? "selected"
                                    : "" ?> disabled>Select sex</option>
                                <?php foreach (
                                    [
                                        "male" => "Male",
                                        "female" => "Female",
                                        "other" => "Other",
                                        "prefer_not_to_say" =>
                                            "Prefer not to say",
                                    ]
                                    as $value => $label
                                ): ?>
                                    <option value="<?= esc($value) ?>" <?= old(
    "sex",
    $profile["sex"] ?? "",
) === $value
    ? "selected"
    : "" ?>><?= esc($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="birthdate" class="form-label small fw-medium text-dark">Date of birth<span class="text-danger ms-1">*</span></label>
                            <input type="date" class="form-control" id="birthdate" name="birthdate" value="<?= esc(
                                old("birthdate", $profile["birthdate"] ?? ""),
                            ) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="blood_type" class="form-label small fw-medium text-dark">Blood type<span class="text-danger ms-1">*</span></label>
                            <select class="form-select" id="blood_type" name="blood_type" required>
                                <?php foreach (
                                    blood_types_with_unknown()
                                    as $type
                                ): ?>
                                    <option value="<?= esc(
                                        $type,
                                    ) ?>" <?= $bloodType === $type
    ? "selected"
    : "" ?>><?= esc($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="donor_code" class="form-label small fw-medium text-muted">Donor ID <i class="fa-solid fa-lock ms-1"></i></label>
                            <input type="text" class="form-control bg-light text-muted border-light-subtle" id="donor_code" value="<?= esc(
                                $profile["donor_code"] ?? "",
                            ) ?>" readonly style="cursor: not-allowed;">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row settings-section">
                <div class="col-12 col-md-4 section-title-col">
                    <h6 class="section-title">Contact Details</h6>
                    <p class="section-desc">Where should we reach you for blood drives and appointment reminders?</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label small fw-medium text-dark">Phone number<span class="text-danger ms-1">*</span></label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" value="<?= esc(
                                old(
                                    "contact_number",
                                    $profile["contact_number"] ?? "",
                                ),
                            ) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label small fw-medium text-muted">Email address <i class="fa-solid fa-lock ms-1"></i></label>
                            <input type="email" class="form-control bg-light text-muted border-light-subtle" id="email" value="<?= esc(
                                $userEmail ?? "",
                            ) ?>" readonly style="cursor: not-allowed;">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label small fw-medium text-dark">Primary address<span class="text-danger ms-1">*</span></label>
                            <input type="text" class="form-control" id="address" name="address" value="<?= esc(
                                old("address", $profile["address"] ?? ""),
                            ) ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row settings-section">
                <div class="col-12 col-md-4 section-title-col">
                    <h6 class="section-title">Health Basics</h6>
                    <p class="section-desc">Only basic profile details are collected here. Screening starts when appointment booking is built.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="weight_kg" class="form-label small fw-medium text-dark">Weight (kg)<span class="text-danger ms-1">*</span></label>
                            <input type="number" step="0.01" min="1" max="300" class="form-control" id="weight_kg" name="weight_kg" value="<?= esc(
                                old("weight_kg", $profile["weight_kg"] ?? ""),
                            ) ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row settings-section">
                <div class="col-12 col-md-4 section-title-col">
                    <h6 class="section-title">Emergency Contact</h6>
                    <p class="section-desc">Optional, but helpful if we need to reach someone during a donation visit.</p>
                </div>
                <div class="col-12 col-md-8">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="emergency_contact_name" class="form-label small fw-medium text-dark">Contact name</label>
                            <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name" value="<?= esc(
                                old(
                                    "emergency_contact_name",
                                    $profile["emergency_contact_name"] ?? "",
                                ),
                            ) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="emergency_contact_number" class="form-label small fw-medium text-dark">Contact number</label>
                            <input type="tel" class="form-control" id="emergency_contact_number" name="emergency_contact_number" value="<?= esc(
                                old(
                                    "emergency_contact_number",
                                    $profile["emergency_contact_number"] ?? "",
                                ),
                            ) ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section: Identity Documents -->
            <div class="row settings-section border-0 mb-0 pb-0 mt-4 pt-4 border-top">
                <div class="col-12 col-md-4 section-title-col">
                    <h6 class="section-title">Identity Documents</h6>
                    <p class="section-desc">Manage your uploaded government IDs and medical clearances. Required for your first donation.</p>
                </div>
                <div class="col-12 col-md-8">
                    <!-- Upload Dropzones -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-sm-6">
                            <div class="card-dashed rounded-4 p-4 text-center bg-light bg-opacity-25 h-100 d-flex flex-column justify-content-center" data-document-upload-card>
                                <i class="fa-solid fa-id-card text-primary fs-3 mb-2"></i>
                                <div class="fw-bold text-dark mb-1 small">Valid Government ID</div>
                                <div class="text-muted mb-3 flex-grow-1 text-xs" data-document-file-label>PhilID, Driver's License, Passport</div>
                                <div>
                                    <label class="btn btn-light bg-white border-light-subtle btn-sm fw-semibold px-3 py-1.5 shadow-sm mb-0">
                                        <span data-document-button-label>Choose file</span>
                                        <input type="file" name="government_id" class="d-none" accept=".pdf,.jpg,.jpeg,.png" data-document-file-input>
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="card-dashed rounded-4 p-4 text-center bg-light bg-opacity-25 h-100 d-flex flex-column justify-content-center" data-document-upload-card>
                                <i class="fa-solid fa-file-medical text-danger fs-3 mb-2"></i>
                                <div class="fw-bold text-dark mb-1 small">Medical Documents</div>
                                <div class="text-muted mb-3 flex-grow-1 text-xs" data-document-file-label>Medical clearance or recent labs (Optional)</div>
                                <div>
                                    <label class="btn btn-light bg-white border-light-subtle btn-sm fw-semibold px-3 py-1.5 shadow-sm mb-0">
                                        <span data-document-button-label>Choose file</span>
                                        <input type="file" name="medical_document" class="d-none" accept=".pdf,.jpg,.jpeg,.png" data-document-file-input>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php foreach ($donorDocuments as $document): ?>
                    <?php $documentType =
                        (string) ($document["document_type"] ?? "valid_id"); ?>
                     <div class="card-document mb-2">
                         <div class="d-flex align-items-center min-width-0 flex-grow-1">
                             <div class="document-icon-wrapper">
                                 <i class="fa-solid <?= esc(
                                     $documentIcon($documentType),
                                     "attr",
                                 ) ?>"></i>
                             </div>
                             <div class="document-info">
                                 <h6 class="document-name"><?= esc(
                                     $document["original_filename"] ??
                                         "Uploaded document",
                                 ) ?></h6>
                                 <div class="document-meta">
                                     <span class="text-secondary text-xs">
                                         <?= esc(
                                             number_format(
                                                 ((int) ($document[
                                                     "file_size"
                                                 ] ?? 0)) /
                                                     1024 /
                                                     1024,
                                                 2,
                                             ),
                                         ) ?> MB &bull;
                                         <?= esc(
                                             $documentLabel($documentType),
                                         ) ?>
                                     </span>
                                     <span class="badge-soft <?= in_array(
                                         (string) ($document["status"] ?? ""),
                                         ["submitted", "approved"],
                                         true,
                                     )
                                         ? "badge-soft-success"
                                         : "badge-soft-danger" ?>">
                                         <?= esc(
                                             ucfirst(
                                                 (string) ($document[
                                                     "status"
                                                 ] ?? "submitted"),
                                             ),
                                         ) ?>
                                     </span>
                                 </div>
                             </div>
                         </div>
                         <a href="<?= esc(
                             base_url("profile/documents/" . $document["id"]),
                             "attr",
                         ) ?>" class="document-action document-view-trigger" title="View File" aria-label="View uploaded document" data-document-url="<?= esc(
    base_url("profile/documents/" . $document["id"]),
    "attr",
) ?>" data-document-name="<?= esc(
    $document["original_filename"] ?? "Uploaded document",
    "attr",
) ?>" data-document-mime="<?= esc($document["mime_type"] ?? "", "attr") ?>">
                             <i class="fa-regular fa-eye"></i>
                         </a>
                     </div>
                    <?php endforeach; ?>

                    <?php if ($donorDocuments === []): ?>
                    <div class="p-3 border border-light-subtle rounded-3 bg-white text-muted small">
                        No identity documents have been uploaded yet.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex justify-content-end align-items-center pt-3 mt-4 border-top">
                <a href="<?= esc(base_url(
                    "dashboard",
                ), 'attr') ?>" class="btn btn-link text-muted text-decoration-none small fw-semibold me-3">Back to dashboard</a>
                <button type="submit" class="btn btn-danger fw-bold shadow-sm border-0 px-4 py-2">Save profile</button>
            </div>
        </form>
    </div>

    <div class="col-xl-4">
        <div class="sticky-sidebar-top">
            <div class="card card-digital-id">
                <div class="card-body p-4">
                    <h6 class="digital-id-title">Digital ID</h6>
                    <p class="digital-id-subtitle"><?= $qrReady
                        ? "Scan at donor check-in"
                        : "Available after profile completion" ?></p>

                    <div class="d-flex justify-content-center">
                        <?php if ($qrReady): ?>
                            <canvas
                                id="donorQrCanvas"
                                class="qr-code-img img-fluid"
                                width="180"
                                height="180"
                                data-qr-token="<?= esc(
                                    $activeQrToken,
                                    "attr",
                                ) ?>"
                                data-download-name="<?= esc(
                                    ($profile["donor_code"] ?? "donor") .
                                        "-qr.png",
                                    "attr",
                                ) ?>"
                                aria-label="Donor QR Code"
                                role="img"></canvas>
                        <?php else: ?>
                            <div class="qr-code-img d-flex align-items-center justify-content-center bg-light rounded-4 text-muted" style="width: 180px; height: 180px;">
                                <i class="fa-solid fa-lock fs-1"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <span class="status-badge <?= $qrReady
                            ? "status-ok"
                            : "status-low" ?> px-3">
                            <i class="fa-solid <?= $qrReady
                                ? "fa-circle-check"
                                : "fa-circle-exclamation" ?> me-1"></i>
                            <?= $qrReady ? "Active" : "Profile incomplete" ?>
                        </span>
                    </div>

                    <div class="digital-id-details">
                        <div class="detail-row">
                            <span class="detail-label">Profile</span>
                            <span class="detail-value"><?= esc(
                                ucfirst(
                                    (string) ($profile["profile_status"] ??
                                        "incomplete"),
                                ),
                            ) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Blood Type</span>
                            <span class="detail-value blood-type"><?= esc(
                                $profile["blood_type"] ?? "Unknown",
                            ) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Donor ID</span>
                            <span class="detail-value"><?= esc(
                                $profile["donor_code"] ?? "",
                            ) ?></span>
                        </div>
                        <div class="detail-row">
                            <span class="detail-label">Last Donation</span>
                            <span class="detail-value"><?= esc(
                                format_date($profile["last_donation_at"] ?? null, "M d, Y", "—"),
                            ) ?></span>
                        </div>
                    </div>

                    <button type="button" id="downloadDonorQr" class="btn btn-outline-danger btn-sm w-100 fw-semibold py-2" <?= $qrReady
                        ? ""
                        : "disabled" ?>>
                        <i class="fa-solid fa-download me-1"></i> Save to phone
                    </button>
                </div>
            </div>

            <div class="card border border-light-subtle rounded-4 bg-white shadow-sm mt-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-dark mb-1">Change password</h6>
                    <p class="text-muted small mb-3">Use your current password to protect account changes.</p>
                    <form action="<?= esc(base_url('profile/password'), 'attr') ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="password" class="form-control mb-2" name="current_password" placeholder="Current password" required>
                        <input type="password" class="form-control mb-2" name="password" placeholder="New password" required>
                        <input type="password" class="form-control mb-3" name="password_confirm" placeholder="Confirm new password" required>
                        <button class="btn btn-outline-danger btn-sm fw-semibold w-100">Update password</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?= view("partials/document_viewer_modal") ?>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(
    base_url("assets/js/donor-profile.js"),
    "attr",
) ?>"></script>
<?= $this->endSection() ?>
