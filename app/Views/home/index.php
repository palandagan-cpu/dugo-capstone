<?php declare(strict_types=1) ?>
<?= $this->extend("layouts/Landing") ?>

<?= $this->section("content") ?>

<!-- Hero Section -->
<section class="hero-section pb-lg-6">
    <div class="container">
        <div class="row align-items-center position-relative">

            <div class="col-12 col-xl-6 pe-xl-5 mb-5 mb-xl-0 position-relative z-1">
                <span class="badge-soft badge-soft-danger px-3 mb-4 d-inline-flex align-items-center">
                    <i class="fa-solid fa-plus fa-sm me-2"></i> Philippine Red Cross &bull; Camarines Sur Chapter
                </span>

                <h2 class="display-4 fw-bold mb-4 text-dark" style="letter-spacing: -0.03em;">
                    Every drop saves a life. <span class="text-primary">DUGO</span> connects them.
                </h2>

                <p class="lead text-muted mb-5 pe-lg-4">
                    The Digital Unified Gateway for Blood Operations: a single, real-time platform for donors, hospitals, organizations, and Red Cross staff across Camarines Sur.
                </p>

                <div class="d-flex flex-column flex-sm-row gap-3 mb-5">
                    <a href="<?= esc(base_url(
                        "register",
                    ), 'attr') ?>" class="btn btn-primary">
                        Become a Donor <i class="fa-solid fa-hand-holding-droplet ms-2"></i>
                    </a>
                    <a href="<?= esc(base_url(
                        "request-blood",
                    ), 'attr') ?>" class="btn btn-outline-dark shadow-sm">
                        Request Blood
                    </a>
                </div>

                <div class="d-flex flex-wrap gap-4 gap-md-5">
                    <div>
                        <div class="fs-3 fw-bold text-dark lh-1 mb-1">12,480+</div>
                        <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.05em;">Lives saved</div>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-dark lh-1 mb-1">3,210</div>
                        <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.05em;">Active donors</div>
                    </div>
                    <div>
                        <div class="fs-3 fw-bold text-dark lh-1 mb-1">24/7</div>
                        <div class="text-muted small text-uppercase fw-semibold" style="letter-spacing: 0.05em;">Request intake</div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6 position-relative z-1">
                <!-- Request Support Widget -->
                <div class="inventory-widget" id="inventory">
                    <div class="p-4 border-bottom border-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.05em;">Request Support</span>
                            <i class="fa-solid fa-shield-heart text-primary"></i>
                        </div>
                        <div class="d-flex align-items-center">
                            <h3 class="h5 fw-bold mb-0 text-dark">Camarines Sur Chapter</h3>
                            <span class="ms-2 badge-soft badge-soft-success" style="font-size: 0.7rem;">
                                <i class="fa-solid fa-circle text-success me-1" style="font-size: 0.35rem; vertical-align: middle;"></i> Active
                            </span>
                        </div>
                    </div>

                    <div class="p-4 bg-light bg-opacity-50 border-bottom border-light">
                        <div class="d-flex align-items-start gap-3">
                            <div class="icon-shape icon-md text-bg-primary shadow-sm rounded-circle flex-shrink-0">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase d-block mb-1" style="letter-spacing: 0.05em;">Guided request review</span>
                                <h4 class="h5 fw-bold text-dark mb-2">Tell us what is needed. The chapter team will review it.</h4>
                                <p class="text-muted small mb-0">Submit the patient details and required documents. Red Cross staff will check the request and contact you with the next steps.</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-4">
                        <div class="row g-3">
                            <div class="col-12 col-sm-4">
                                <div class="bg-light rounded-4 p-3 h-100">
                                    <i class="fa-solid fa-file-medical text-primary mb-2"></i>
                                    <h4 class="h6 fw-bold text-dark mb-1">Submit request</h4>
                                    <p class="text-muted small mb-0">Send complete patient and document details.</p>
                                </div>
                            </div>
                            <div class="col-12 col-sm-4">
                                <div class="bg-light rounded-4 p-3 h-100">
                                    <i class="fa-solid fa-user-shield text-primary mb-2"></i>
                                    <h4 class="h6 fw-bold text-dark mb-1">Staff review</h4>
                                    <p class="text-muted small mb-0">Red Cross staff check the details and coordinate the response.</p>
                                </div>
                            </div>
                            <div class="col-12 col-sm-4">
                                <div class="bg-light rounded-4 p-3 h-100">
                                    <i class="fa-solid fa-phone-volume text-primary mb-2"></i>
                                    <h4 class="h6 fw-bold text-dark mb-1">Get contacted</h4>
                                    <p class="text-muted small mb-0">The chapter team follows up with next steps.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Upcoming Blood Drives -->
<section class="py-5 bg-white border-top border-light scroll-reveal" id="events">
    <div class="container">
        <div class="mb-5">
            <h3 class="h3 fw-bold text-dark mb-2">Upcoming blood drives</h3>
            <p class="text-muted">Find the next drive near you across Camarines Sur.</p>
        </div>

        <div class="row g-4">
            <?php foreach ($upcomingEvents ?? [] as $event): ?>
            <?php
            $expectedSlots = max(1, (int) ($event["expected_slots"] ?? 0));
            $availableSlots = (int) ($event["available_slots"] ?? 0);
            $filledPercent = min(
                100,
                (int) round(
                    (($expectedSlots - $availableSlots) / $expectedSlots) * 100,
                ),
            );
            ?>
            <div class="col-12 col-md-4">
                <div class="card h-100 border-0 shadow-sm rounded-4 hover-card">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fa-regular fa-calendar text-primary me-2"></i>
                            <span class="text-primary fw-semibold small"><?= esc(
                                format_date(
                                    $event["event_date"] ?? null,
                                    "D, M d",
                                    "Date pending",
                                ),
                            ) ?></span>
                        </div>
                        <h4 class="h5 fw-bold text-dark mb-1 text-truncate"><?= esc(
                            $event["title"],
                        ) ?></h4>
                        <p class="text-muted small mb-3"><?= esc(
                            (string) ($event["start_time"] ?? ""),
                        ) ?> - <?= esc(
     (string) ($event["end_time"] ?? ""),
 ) ?></p>

                        <div class="d-flex align-items-start mb-2">
                            <i class="fa-solid fa-location-dot fa-fw text-muted mt-1 me-2"></i>
                            <span class="text-muted small"><?= esc(
                                $event["location"],
                            ) ?></span>
                        </div>
                        <div class="d-flex align-items-center mb-4">
                            <i class="fa-solid fa-user-group fa-fw text-muted me-2"></i>
                            <span class="text-muted small"><?= esc(
                                (string) $availableSlots,
                            ) ?> of <?= esc(
     (string) $expectedSlots,
 ) ?> slots open</span>
                        </div>

                        <div class="progress progress-dugo progress-sm mt-auto">
                            <div class="progress-bar progress-bar-dugo" role="progressbar" style="width: <?= esc(
                                (string) $filledPercent,
                            ) ?>%" aria-valuenow="<?= esc(
    (string) $filledPercent,
) ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>

            <?php if (($upcomingEvents ?? []) === []): ?>
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white text-muted">
                    No approved blood drives are scheduled yet. Please check back soon.
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- About DUGO -->
<section class="py-5 mt-5 scroll-reveal" id="about">
    <div class="container">
        <div class="mb-5 max-w-lg">
            <span class="text-primary small fw-bold text-uppercase d-block mb-2" style="letter-spacing: 0.05em;">ABOUT DUGO</span>
            <h3 class="h2 fw-bold text-dark mb-3">One unified gateway for every blood operation</h3>
            <p class="text-muted lead" style="max-width: 800px;">
                DUGO modernizes how the Philippine Red Cross Camarines Sur Chapter manages donations, requests, and drive coordination, replacing paper-based workflows with a connected, mobile-first system.
            </p>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-12 col-md-6">
                <div class="card shadow-sm p-4 h-100">
                    <div class="icon-shape icon-md text-bg-primary shadow-sm rounded-circle mb-3">
                        <i class="fa-solid fa-heart-circle-check"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Donor-first</h4>
                    <p class="text-muted small mb-0">Eligibility checks, QR ID, and event matching.</p>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card shadow-sm p-4 h-100">
                    <div class="icon-shape icon-md text-bg-primary shadow-sm rounded-circle mb-3">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Verified flow</h4>
                    <p class="text-muted small mb-0">Admin-approved donors and reviewed requests.</p>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card shadow-sm p-4 h-100">
                    <div class="icon-shape icon-md text-bg-primary shadow-sm rounded-circle mb-3">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Request coordination</h4>
                    <p class="text-muted small mb-0">Staff review requests and guide patients through the next steps.</p>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card shadow-sm p-4 h-100">
                    <div class="icon-shape icon-md text-bg-primary shadow-sm rounded-circle mb-3">
                        <i class="fa-solid fa-users-rectangle"></i>
                    </div>
                    <h4 class="h5 fw-bold text-dark mb-2">Org partners</h4>
                    <p class="text-muted small mb-0">Organize and host drives across the province.</p>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-4 text-center h-100">
                    <div class="fs-1 fw-bold text-primary lh-1 mb-2">Secure</div>
                    <div class="text-muted small">Request handling</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-4 text-center h-100">
                    <div class="fs-1 fw-bold text-primary lh-1 mb-2">24/7</div>
                    <div class="text-muted small">Emergency response</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-4 text-center h-100">
                    <div class="fs-1 fw-bold text-primary lh-1 mb-2">Reviewed</div>
                    <div class="text-muted small">Request checks</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card shadow-sm p-4 text-center h-100">
                    <div class="fs-1 fw-bold text-primary lh-1 mb-2">5</div>
                    <div class="text-muted small">Cities served</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="py-5 bg-white border-top border-light mt-5 scroll-reveal">
    <div class="container">
        <div class="text-center mb-5">
            <h3 class="h2 fw-bold text-dark">Voices from the community</h3>
        </div>

        <div class="row g-4">
            <!-- Quote 1 -->
            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm p-4">
                    <i class="fa-solid fa-quote-left text-primary opacity-25 fs-1 mb-3"></i>
                    <p class="text-dark mb-4">DUGO turned a 4-hour blood request into 20 minutes. Lives literally depend on this speed.</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar avatar-md text-bg-primary shadow-sm me-3">
                            <span class="fw-bold">DA</span>
                        </div>
                        <div>
                            <h4 class="h6 fw-bold mb-0 text-dark">Dr. Ana Velasco</h4>
                            <span class="text-muted small">Bicol Medical Center</span>
                            <div class="text-warning small mt-1">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quote 2 -->
            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm p-4">
                    <i class="fa-solid fa-quote-left text-primary opacity-25 fs-1 mb-3"></i>
                    <p class="text-dark mb-4">I can find upcoming drives and register without guessing where to start. Donating finally feels organized.</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar avatar-md text-bg-primary shadow-sm me-3">
                            <span class="fw-bold">MC</span>
                        </div>
                        <div>
                            <h4 class="h6 fw-bold mb-0 text-dark">Maria Clara Santos</h4>
                            <span class="text-muted small">Regular donor, 6x</span>
                            <div class="text-warning small mt-1">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quote 3 -->
            <div class="col-12 col-md-4">
                <div class="card h-100 shadow-sm p-4">
                    <i class="fa-solid fa-quote-left text-primary opacity-25 fs-1 mb-3"></i>
                    <p class="text-dark mb-4">Organizing drives is now a few clicks. Approvals, slots, reminders, all handled.</p>
                    <div class="d-flex align-items-center mt-auto">
                        <div class="avatar avatar-md text-bg-primary shadow-sm me-3">
                            <span class="fw-bold">AR</span>
                        </div>
                        <div>
                            <h4 class="h6 fw-bold mb-0 text-dark">Atty. Roberto Sison</h4>
                            <span class="text-muted small">Rotary Club of Naga</span>
                            <div class="text-warning small mt-1">
                                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="py-5 mt-5 scroll-reveal" id="faq">
    <div class="container">
        <div class="text-center mb-5">
            <h3 class="h2 fw-bold text-dark">Frequently asked questions</h3>
        </div>

        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">
                <div class="accordion accordion-flush bg-white rounded-4 shadow-sm p-2" id="faqAccordion">

                    <div class="accordion-item border-bottom border-light">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold text-dark py-4" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                Who can donate blood?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Most healthy adults between 18 and 65 years old weighing at least 50 kg can donate blood. You must pass a physical and health history screening prior to donation.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-bottom border-light">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold text-dark py-4" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                How do I become a verified donor?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Register an account, complete your donor questionnaire, and attend your first blood drive. Staff will verify your ID and eligibility on-site.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-bottom border-light">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold text-dark py-4" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                How does blood request work?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                Hospitals and verified patients can submit requests with proper medical documents. Red Cross staff will review the details and contact the requester with the next steps.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-bottom border-light">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold text-dark py-4" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                How often can I donate?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                You can safely donate whole blood every 56 days (8 weeks). The DUGO app will track this and notify you when you are eligible again.
                            </div>
                        </div>
                    </div>

                    <div class="accordion-item border-0">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed fw-semibold text-dark py-4" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                What happens after I submit a request?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body text-muted">
                                The chapter team reviews the submitted details and documents. If more information is needed, staff will contact the requester using the provided phone or email.
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <div class="text-center mt-4">
                <a href="<?= esc(base_url('faqs'), 'attr') ?>" class="btn btn-outline-primary">
                    View all FAQs <i class="fa-solid fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>
    </div>
</section>
<section class="py-5 mt-5 scroll-reveal">
    <div class="container">
        <div class="cta-section">
            <div class="row position-relative z-1">
                <div class="col-12 col-md-8 col-lg-6">
                    <h2 class="display-5 fw-bold mb-4 text-white" style="letter-spacing: -0.02em;">
                        A pint of your blood can save up to three lives.<br>Start today.
                    </h2>
                    <div class="d-flex flex-column flex-sm-row gap-3 mt-5">
                        <a href="<?= esc(base_url(
                            "register",
                        ), 'attr') ?>" class="btn btn-light text-primary shadow-sm">
                            Become a Donor
                        </a>
                        <a href="<?= esc(base_url(
                            "request-blood",
                        ), 'attr') ?>" class="btn btn-outline-light border-2">
                            Request Blood
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(base_url("assets/js/home.js"), "attr") ?>"></script>
<?= $this->endSection() ?>
