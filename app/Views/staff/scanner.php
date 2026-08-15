<?php declare(strict_types=1) ?>
<?= $this->extend("layouts/Staff") ?>

<?= $this->section("content") ?>
<div
    class="container-fluid py-4"
    data-qr-scanner
    data-lookup-url="<?= esc(base_url("staff/scanner/lookup"), "attr") ?>"
    data-check-in-url="<?= esc(base_url("staff/check-in"), "attr") ?>"
    data-csrf-name="<?= esc(csrf_token(), "attr") ?>"
    data-csrf-hash="<?= esc(csrf_hash(), "attr") ?>">
    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="mb-4">
                <h2 class="fw-bold text-dark mb-1">QR Scanner</h2>
                <p class="text-secondary mb-0">Scan a donor's digital QR ID to verify eligibility and process chapter check-in.</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4">
                <div class="scanner-viewport">
                    <div id="qrReader" class="qr-reader"></div>
                    <div class="scanner-overlay"></div>
                    <div class="scanner-bracket bracket-top-left"></div>
                    <div class="scanner-bracket bracket-top-right"></div>
                    <div class="scanner-bracket bracket-bottom-left"></div>
                    <div class="scanner-bracket bracket-bottom-right"></div>
                    <div class="scanner-laser"></div>
                </div>
            </div>

            <div class="card shadow-sm p-3 bg-light bg-opacity-50">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-1"><i class="fa-solid fa-keyboard text-primary me-2"></i>Manual fallback</h6>
                        <p class="text-muted small mb-0">Enter the opaque QR token if camera scanning is unavailable.</p>
                    </div>
                    <form class="d-flex gap-2 flex-grow-1 flex-sm-grow-0" data-manual-qr-form>
                        <label for="manualQrToken" class="visually-hidden">QR token</label>
                        <input id="manualQrToken" name="qr_token" type="text" class="form-control form-control-sm" placeholder="QR token">
                        <button class="btn btn-outline-danger btn-sm shadow-sm bg-white" type="submit">
                            Lookup
                        </button>
                        <button id="btnResetScanner" class="btn btn-light btn-sm shadow-sm" type="button">
                            Reset
                        </button>
                    </form>
                </div>
            </div>

            <div id="scannerAlert" class="alert alert-danger rounded-4 p-3 shadow-sm mt-4 d-none" role="alert"></div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="mb-4">
                <h2 class="fw-bold text-dark mb-1">Verification panel</h2>
                <p class="text-secondary mb-0">Donor details appear here after a successful scan.</p>
            </div>

            <div id="panelAwaiting" class="card card-dashed bg-white text-center py-5 d-flex flex-column align-items-center justify-content-center min-h-430">
                <div class="icon-shape icon-lg bg-gradient-light shadow-sm text-secondary mb-3 rounded-circle">
                    <i class="fa-solid fa-qrcode fs-3"></i>
                </div>
                <h5 class="fw-bold text-dark mb-2">Awaiting scan...</h5>
                <p class="text-muted small px-4 mb-0 max-w-280">Align a donor's QR code within the camera scanner to proceed.</p>
            </div>

            <div id="panelVerified" class="card shadow-sm p-4 d-none min-h-430">
                <div class="border-bottom border-light pb-3 mb-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="badge bg-gradient-success text-white px-3 py-1.5">
                            <i class="fa-solid fa-circle-check me-1"></i> VERIFIED DONOR
                        </span>
                        <span class="text-muted small fw-medium" id="verifyTime"></span>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="avatar avatar-lg bg-gradient-danger shadow">
                        <span class="fw-bold" data-donor-blood-type>--</span>
                    </div>
                    <div>
                        <h4 class="fw-bold text-dark mb-1 h5" data-donor-name></h4>
                        <span class="text-muted small fw-semibold" style="font-size: 0.75rem;"><i class="fa-solid fa-id-card me-1.5 text-muted"></i><span data-donor-code></span></span>
                    </div>
                </div>

                <div class="d-grid gap-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-2">
                        <div>
                            <span class="text-secondary small d-block">Appointment</span>
                            <strong class="text-dark small fw-bold" data-appointment-code></strong>
                        </div>
                        <i class="fa-regular fa-calendar-check text-muted fs-5"></i>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-2">
                        <div>
                            <span class="text-secondary small d-block">Blood Drive</span>
                            <strong class="text-dark small fw-semibold" data-event-title></strong>
                        </div>
                        <i class="fa-solid fa-location-dot text-muted fs-5"></i>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-2">
                        <div>
                            <span class="text-secondary small d-block">Eligibility Screening</span>
                            <strong class="text-success small fw-semibold" data-screening-result></strong>
                        </div>
                        <i class="fa-solid fa-list-check text-success fs-5"></i>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-2">
                        <div>
                            <span class="text-secondary small d-block">Donation Type</span>
                            <strong class="text-dark small fw-semibold" data-donation-type></strong>
                        </div>
                        <i class="fa-solid fa-droplet text-danger fs-5"></i>
                    </div>

                    <div class="d-flex justify-content-between align-items-center border-bottom border-light pb-2">
                        <div>
                            <span class="text-secondary small d-block">Last Donation</span>
                            <strong class="text-dark small fw-semibold" data-last-donation></strong>
                        </div>
                        <i class="fa-solid fa-clock-rotate-left text-muted fs-5"></i>
                    </div>
                </div>

                <div class="mt-auto">
                    <button id="btnCheckIn" class="btn bg-gradient-success text-white fw-bold py-2.5 px-4 shadow-sm w-100 border-0 d-flex align-items-center justify-content-center gap-2" type="button" disabled>
                        <i class="fa-solid fa-circle-check"></i> Check In Donor
                    </button>
                </div>
            </div>

            <div id="checkInSuccessAlert" class="alert alert-success d-flex align-items-center rounded-4 p-3 shadow-sm mt-4 d-none" role="alert">
                <i class="fa-solid fa-circle-check text-white me-3 fs-4"></i>
                <div>
                    <strong class="small d-block fw-bold text-white">Check-in Completed</strong>
                    <span class="text-white small" data-success-message>The donor has been checked in and queued for bloodletting.</span>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(base_url("assets/js/staff.js?v=" . filemtime(WRITEPATH . "../public/assets/js/staff.js")), "attr") ?>"></script>
<?= $this->endSection() ?>
