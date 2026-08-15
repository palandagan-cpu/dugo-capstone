<?php
declare(strict_types=1);

$layout = (string) ($layout ?? "layouts/Admin");
$basePath = (string) ($basePath ?? "/admin/appointment-reviews");
$currentPage = (int) ($currentPage ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$appointmentPage = (int) ($appointmentPage ?? 1);
$appointmentTotalPages = (int) ($appointmentTotalPages ?? 1);

$pageUrl = static function (string $basePath, array $query): string {
    $queryString = http_build_query($query);
    $path = trim($basePath, "/");

    return base_url($path . ($queryString === "" ? "" : "?" . $queryString));
};



$statusClass = static function (?string $status): string {
    return match ($status) {
        "approved", "booked" => "badge-soft badge-soft-success",
        "pending_review", "submitted" => "badge-soft badge-soft-warning",
        "rejected", "cancelled", "missed" => "badge-soft badge-soft-danger",
        default => "badge-soft badge-soft-secondary",
    };
};

$statusLabel = static function (?string $status): string {
    return strtoupper(format_label((string) ($status ?? "pending")));
};

$statusOptions = [
    "booked" => "Booked",
    "cancelled" => "Cancelled",
    "missed" => "Missed",
    "rejected" => "Rejected",
];
?>
<?= $this->extend($layout) ?>

<?= $this->section("content") ?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Appointment reviews</h2>
    <p class="text-secondary mb-0">Review first-time donor documents, screening answers, selected event, and appointment slot.</p>
</div>

<div class="row g-3 mb-4">
    <!-- Card 1 -->
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Pending reviews</span>
                <span class="stat-value"><?= esc(
                    (string) ($totalPending ?? 0),
                ) ?></span>
            </div>
        </div>
    </div>
    <!-- Card 2 -->
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon stat-icon-secondary">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Review rule</span>
                <span class="stat-value">First-time docs</span>
                <span class="text-secondary small fw-medium mt-1">Regular donors skip document review</span>
            </div>
        </div>
    </div>
    <!-- Card 3 -->
    <div class="col-12 col-md-4">
        <div class="card-stat">
            <div class="stat-icon">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
            <div class="stat-content">
                <span class="stat-label">Managed appointments</span>
                <span class="stat-value"><?= esc(
                    (string) ($totalManagedAppointments ?? 0),
                ) ?></span>
                <span class="text-secondary small fw-medium mt-1">Regular and approved first-time bookings</span>
            </div>
        </div>
    </div>
</div>

<?php if (($pendingReviews ?? []) === []): ?>
<div class="card border border-light-subtle shadow-sm rounded-4 bg-white mb-4">
    <div class="card-body p-5 text-center">
        <div class="icon-shape icon-lg bg-gradient-light shadow-sm text-secondary mb-3 rounded-circle mx-auto">
            <i class="fa-regular fa-circle-check fs-3"></i>
        </div>
        <h5 class="fw-bold text-dark">No appointments waiting for review</h5>
        <p class="text-secondary mb-0">First-time donor bookings will appear here after document upload.</p>
    </div>
</div>
<?php endif; ?>



<div class="row g-4 align-items-start mb-4">
    <!-- Master List of Pending Reviews & Recently Reviewed Feed -->
    <div class="col-xl-4 col-lg-5">
        <div class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white mb-4">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h5 class="fw-bold text-dark mb-0">Pending Queue</h5>
            </div>
            <div class="list-group list-group-flush review-queue-list" id="review-master-list" role="tablist">
                <?php foreach ($pendingReviews ?? [] as $index => $review): ?>
                    <?php
                    $donorName = trim(
                        (string) ($review["first_name"] ?? "") .
                            " " .
                            (string) ($review["last_name"] ?? ""),
                    );
                    if ($donorName === "") {
                        $donorName = "Donor profile";
                    }
                    ?>
                    <button type="button"
                            class="list-group-item list-group-item-action border-0 px-4 py-3 text-start review-list-item <?= $index ===
                            0
                                ? "active"
                                : "" ?>"
                            id="list-item-<?= esc((string) $review["id"]) ?>"
                            data-bs-toggle="tab"
                            data-bs-target="#detail-pane-<?= esc(
                                (string) $review["id"],
                            ) ?>"
                            role="tab"
                            aria-controls="detail-pane-<?= esc(
                                (string) $review["id"],
                            ) ?>"
                            aria-selected="<?= $index === 0
                                ? "true"
                                : "false" ?>">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark text-truncate review-donor-name"><?= esc(
                                $donorName,
                            ) ?></span>
                            <span class="badge bg-light text-secondary border border-light-subtle small fw-semibold"><?= esc(
                                (string) ($review["blood_type"] ?? "Unknown"),
                            ) ?></span>
                        </div>
                        <div class="text-secondary small mb-1"><?= esc(
                            (string) ($review["appointment_code"] ??
                                "No appointment code"),
                        ) ?></div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="<?= esc(
                                $statusClass(
                                    (string) ($review["status"] ??
                                        "pending_review"),
                                ),
                                "attr",
                            ) ?> px-2 py-0.5 text-xxs">
                                <?= esc(
                                    $statusLabel(
                                        (string) ($review["status"] ??
                                            "pending_review"),
                                    ),
                                ) ?>
                            </span>

                            <?php
                            $hasMismatch = false;
                            foreach (
                                $review["screening_answers"] ?? []
                                as $ans
                            ) {
                                if (
                                    isset($ans["expected_answer"]) &&
                                    $ans["answer"] !== $ans["expected_answer"]
                                ) {
                                    $hasMismatch = true;
                                    break;
                                }
                            }
                            ?>
                            <?php if ($hasMismatch): ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle fw-semibold px-2 py-0.5 text-xxs">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i> Mismatch
                                </span>
                            <?php endif; ?>
                        </div>
                    </button>
                <?php endforeach; ?>
                <?php if (($pendingReviews ?? []) === []): ?>
                    <div class="text-center text-secondary py-5 small">No pending reviews.</div>
                <?php endif; ?>
            </div>
            <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-light bg-opacity-50 border-top d-flex align-items-center justify-content-between position-relative" style="padding: 0.75rem 1.5rem !important;">
                <div class="d-flex align-items-center" style="width: 70px;">
                    <a href="<?= $currentPage > 1
                        ? esc(
                            $pageUrl($basePath, [
                                "page" => $currentPage - 1,
                                "appointment_page" => $appointmentPage,
                                "search" => $search ?? "",
                                "status" => $statusFilter ?? "",
                                "donation_type" => $donationTypeFilter ?? "",
                                "sort_by" => $sortBy ?? "scheduled_at_asc",
                            ]),
                            "attr",
                        )
                        : "#" ?>" class="btn btn-sm btn-link text-decoration-none fw-semibold p-0 <?= $currentPage <=
1
    ? "text-muted disabled"
    : "text-danger" ?>" style="<?= $currentPage <= 1
    ? "pointer-events: none;"
    : "" ?>">
                        <i class="fa-solid fa-chevron-left me-1"></i> Prev
                    </a>
                </div>
                <div class="position-absolute start-50 translate-middle-x">
                    <span class="text-secondary text-xs font-weight-bold">
                        Page <?= esc((string) $currentPage) ?> of <?= esc(
     (string) $totalPages,
 ) ?>
                    </span>
                </div>
                <div class="d-flex align-items-center justify-content-end" style="width: 70px;">
                    <a href="<?= $currentPage < $totalPages
                        ? esc(
                            $pageUrl($basePath, [
                                "page" => $currentPage + 1,
                                "appointment_page" => $appointmentPage,
                                "search" => $search ?? "",
                                "status" => $statusFilter ?? "",
                                "donation_type" => $donationTypeFilter ?? "",
                                "sort_by" => $sortBy ?? "scheduled_at_asc",
                            ]),
                            "attr",
                        )
                        : "#" ?>" class="btn btn-sm btn-link text-decoration-none fw-semibold p-0 <?= $currentPage >=
$totalPages
    ? "text-muted disabled"
    : "text-danger" ?>" style="<?= $currentPage >= $totalPages
    ? "pointer-events: none;"
    : "" ?>">
                        Next <i class="fa-solid fa-chevron-right ms-1"></i>
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Recently Reviewed Compact Feed -->
        <div class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white">
            <div class="card-header bg-white border-bottom px-4 py-3">
                <h5 class="fw-bold text-dark mb-0">Recently Reviewed</h5>
            </div>
            <div class="list-group list-group-flush recent-reviews-list">
                <?php foreach ($recentReviews ?? [] as $review): ?>
                    <div class="list-group-item px-4 py-3 border-0 border-bottom review-list-item bg-transparent">
                        <div class="d-flex w-100 justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-dark text-truncate small"><?= esc(
                                trim(
                                    (string) ($review["first_name"] ?? "") .
                                        " " .
                                        (string) ($review["last_name"] ?? ""),
                                ),
                            ) ?></span>
                            <span class="badge bg-light text-secondary border border-light-subtle small fw-semibold text-xxs"><?= esc(
                                (string) ($review["blood_type"] ?? "Unknown"),
                            ) ?></span>
                        </div>
                        <div class="text-secondary small mb-1 text-xs"><?= esc(
                            (string) ($review["event_title"] ?? "Blood drive"),
                        ) ?></div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="<?= esc(
                                $statusClass(
                                    (string) ($review["status"] ?? ""),
                                ),
                                "attr",
                            ) ?> px-2 py-0.5 text-xxs">
                                <?= esc(
                                    $statusLabel(
                                        (string) ($review["status"] ?? ""),
                                    ),
                                ) ?>
                            </span>
                            <span class="text-muted small text-xs"><?= esc(
                                format_date(
                                    $review["scheduled_at"] ?? null,
                                    "M d, Y",
                                ),
                            ) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if (($recentReviews ?? []) === []): ?>
                    <div class="text-center text-secondary py-4 small">No recently reviewed items.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detail Pane for Selected Review -->
    <div class="col-xl-8 col-lg-7">
        <div class="tab-content" id="review-tab-content">
            <?php foreach ($pendingReviews ?? [] as $index => $review): ?>
                <?php
                $donorName = trim(
                    (string) ($review["first_name"] ?? "") .
                        " " .
                        (string) ($review["last_name"] ?? ""),
                );
                if ($donorName === "") {
                    $donorName = "Donor profile";
                }
                $answers = is_array($review["screening_answers"] ?? null)
                    ? $review["screening_answers"]
                    : [];
                $hasMismatch = false;
                foreach ($answers as $ans) {
                    if (
                        isset($ans["expected_answer"]) &&
                        $ans["answer"] !== $ans["expected_answer"]
                    ) {
                        $hasMismatch = true;
                        break;
                    }
                }
                ?>
                <div class="tab-pane fade <?= $index === 0
                    ? "show active"
                    : "" ?>"
                     id="detail-pane-<?= esc((string) $review["id"]) ?>"
                     role="tabpanel"
                     aria-labelledby="list-item-<?= esc(
                         (string) $review["id"],
                     ) ?>">

                     <section class="card border border-light-subtle shadow-sm rounded-4 bg-white overflow-hidden" aria-labelledby="review-<?= esc(
                         (string) $review["id"],
                         "attr",
                     ) ?>">
                         <div class="card-header bg-white border-bottom px-4 py-3">
                             <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
                                 <div>
                                     <h3 class="h5 fw-bold text-dark mb-1" id="review-<?= esc(
                                         (string) $review["id"],
                                         "attr",
                                     ) ?>">
                                         <?= esc($donorName) ?>
                                     </h3>
                                     <p class="text-secondary small mb-0">
                                         <?= esc(
                                             (string) ($review["donor_code"] ??
                                                 "No donor code"),
                                         ) ?> &bull;
                                         <?= esc(
                                             (string) ($review[
                                                 "appointment_code"
                                             ] ?? "No appointment code"),
                                         ) ?>
                                     </p>
                                 </div>
                                 <span class="<?= esc(
                                     $statusClass(
                                         (string) ($review["status"] ??
                                             "pending_review"),
                                     ),
                                     "attr",
                                 ) ?> text-xxs">
                                     <?= esc(
                                         $statusLabel(
                                             (string) ($review["status"] ??
                                                 "pending_review"),
                                         ),
                                     ) ?>
                                 </span>
                             </div>
                         </div>
                         <div class="card-body p-4">
                             <div class="row g-4 mb-4">
                                 <!-- Donor Profile Column -->
                                 <div class="col-md-6 border-end border-light">
                                     <div class="d-flex align-items-center gap-2 mb-3">
                                         <i class="fa-solid fa-id-card text-primary fs-5"></i>
                                         <h6 class="fw-bold text-dark mb-0">Donor profile</h6>
                                     </div>
                                     <div class="d-flex flex-column gap-1 small">
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Blood type</span>
                                             <span class="fw-bold text-dark"><?= esc(
                                                 (string) ($review[
                                                     "blood_type"
                                                 ] ?? "Unknown"),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Sex</span>
                                             <span class="text-dark"><?= esc(
                                                 ucfirst(
                                                     (string) ($review["sex"] ??
                                                         "Not set"),
                                                 ),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Birthdate</span>
                                             <span class="text-dark"><?= esc(
                                                 format_date(
                                                     $review["birthdate"] ??
                                                         null,
                                                     "M d, Y",
                                                 ),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Weight</span>
                                             <span class="text-dark"><?= esc(
                                                 (string) ($review[
                                                     "weight_kg"
                                                 ] ?? "Not set"),
                                             ) ?> kg</span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Contact</span>
                                             <span class="text-dark"><?= esc(
                                                 (string) ($review[
                                                     "contact_number"
                                                 ] ?? "Not set"),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Address</span>
                                             <span class="text-dark text-truncate text-end ms-2" style="max-width: 180px;" title="<?= esc(
                                                 (string) ($review["address"] ??
                                                     "Not set"),
                                             ) ?>"><?= esc(
    (string) ($review["address"] ?? "Not set"),
) ?></span>
                                         </div>
                                     </div>
                                 </div>

                                 <!-- Event and Slot Column -->
                                 <div class="col-md-6">
                                     <div class="d-flex align-items-center gap-2 mb-3">
                                         <i class="fa-solid fa-calendar-check text-success fs-5"></i>
                                         <h6 class="fw-bold text-dark mb-0">Event and slot</h6>
                                     </div>
                                     <div class="d-flex flex-column gap-1 small">
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Event</span>
                                             <span class="fw-bold text-dark text-truncate text-end ms-2" style="max-width: 180px;"><?= esc(
                                                 (string) ($review[
                                                     "event_title"
                                                 ] ?? "Blood drive"),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Location</span>
                                             <span class="text-dark text-truncate text-end ms-2" style="max-width: 180px;"><?= esc(
                                                 (string) ($review[
                                                     "event_location"
                                                 ] ?? "Location pending"),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Event date</span>
                                             <span class="text-dark"><?= esc(
                                                 format_date(
                                                     $review["event_date"] ??
                                                         null,
                                                     "M d, Y",
                                                 ),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Selected slot</span>
                                             <span class="text-dark"><?= esc(
                                                 format_date(
                                                     $review["scheduled_at"] ??
                                                         null,
                                                 ),
                                             ) ?></span>
                                         </div>
                                         <div class="d-flex justify-content-between py-1.5 border-bottom border-light-subtle">
                                             <span class="text-secondary">Drive hours</span>
                                             <span class="text-dark"><?= esc(
                                                 (string) ($review[
                                                     "start_time"
                                                 ] ?? ""),
                                             ) ?> - <?= esc(
     (string) ($review["end_time"] ?? ""),
 ) ?></span>
                                         </div>
                                     </div>

                                     <div class="pt-3">
                                         <h6 class="fw-bold text-dark mb-2 small">Uploaded Document</h6>
                                         <?php if (
                                             !empty($review["document_id"])
                                         ): ?>
                                           <div class="card-document">
                                               <div class="d-flex align-items-center min-width-0 flex-grow-1">
                                                   <div class="document-icon-wrapper">
                                                       <i class="fa-regular fa-image"></i>
                                                   </div>
                                                   <div class="document-info">
                                                       <h6 class="document-name"><?= esc(
                                                           (string) ($review[
                                                               "original_filename"
                                                           ] ??
                                                               "Uploaded document"),
                                                       ) ?></h6>
                                                       <div class="document-meta">
                                                           <span class="<?= esc(
                                                               $statusClass(
                                                                   (string) ($review[
                                                                       "document_status"
                                                                   ] ??
                                                                       "submitted"),
                                                               ),
                                                               "attr",
                                                           ) ?>">
                                                               <?= esc(
                                                                   $statusLabel(
                                                                       (string) ($review[
                                                                           "document_status"
                                                                       ] ??
                                                                           "submitted"),
                                                                   ),
                                                               ) ?>
                                                           </span>
                                                       </div>
                                                   </div>
                                               </div>
                                                <a class="document-action document-view-trigger" href="<?= esc(
                                                    base_url(
                                                        trim($basePath, "/") .
                                                            "/documents/" .
                                                            $review[
                                                                "document_id"
                                                            ],
                                                    ),
                                                    "attr",
                                                ) ?>" title="View Document" data-document-url="<?= esc(
    base_url(trim($basePath, "/") . "/documents/" . $review["document_id"]),
    "attr",
) ?>" data-document-name="<?= esc(
    $review["original_filename"] ?? "Uploaded document",
    "attr",
) ?>" data-document-mime="<?= esc($review["mime_type"] ?? "", "attr") ?>">
                                                    <i class="fa-regular fa-eye"></i>
                                                </a>
                                           </div>
                                         <?php else: ?>
                                         <div class="alert alert-warning py-2 px-3 small mb-0 border-0 rounded-3 mt-1">No appointment document attached.</div>
                                         <?php endif; ?>
                                     </div>
                                 </div>
                             </div>

                             <!-- Screening Answers Table (Collapsible) -->
                              <div class="mb-4">
                                  <button type="button"
                                          class="btn p-0 border-0 bg-transparent text-start w-100 d-flex align-items-center justify-content-between text-dark shadow-none"
                                          data-bs-toggle="collapse"
                                          data-bs-target="#screening-collapse-<?= esc(
                                              (string) $review["id"],
                                          ) ?>"
                                          aria-expanded="<?= $hasMismatch
                                              ? "true"
                                              : "false" ?>"
                                          aria-controls="screening-collapse-<?= esc(
                                              (string) $review["id"],
                                          ) ?>">
                                      <div class="d-flex align-items-center gap-2">
                                          <i class="fa-solid fa-list-check text-secondary fs-5"></i>
                                          <h6 class="fw-bold text-dark mb-0">Screening Answers</h6>
                                          <?php if ($hasMismatch): ?>
                                              <span class="badge-soft badge-soft-danger fw-semibold text-xxs">
                                                  <i class="fa-solid fa-triangle-exclamation me-1"></i> Mismatch Alert
                                              </span>
                                          <?php else: ?>
                                              <span class="badge-soft badge-soft-success fw-semibold text-xxs">
                                                  <i class="fa-solid fa-circle-check me-1"></i> Passed
                                              </span>
                                          <?php endif; ?>
                                      </div>
                                      <i class="fa-solid fa-chevron-down text-secondary collapse-chevron transition-all" style="transition: transform 0.2s ease;"></i>
                                  </button>

                                  <div class="collapse <?= $hasMismatch
                                      ? "show"
                                      : "" ?> mt-3" id="screening-collapse-<?= esc(
     (string) $review["id"],
 ) ?>">
                                      <div class="border border-light-subtle rounded-3 overflow-hidden">
                                          <div class="table-responsive">
                                              <table class="table align-middle mb-0 small">
                                                  <thead>
                                                      <tr class="border-bottom border-light-subtle bg-light text-muted small text-uppercase">
                                                          <th class="fw-semibold ps-3 py-2">Question</th>
                                                          <th class="fw-semibold text-center py-2" style="width: 100px;">Answer</th>
                                                          <th class="fw-semibold text-center py-2" style="width: 100px;">Expected</th>
                                                          <th class="fw-semibold text-center pe-3 py-2" style="width: 100px;">Status</th>
                                                      </tr>
                                                  </thead>
                                                  <tbody>
                                                      <?php foreach (
                                                          $answers
                                                          as $answer
                                                      ): ?>
                                                      <?php $mismatch =
                                                          isset(
                                                              $answer[
                                                                  "expected_answer"
                                                              ],
                                                          ) &&
                                                          $answer["answer"] !==
                                                              $answer[
                                                                  "expected_answer"
                                                              ]; ?>
                                                      <tr class="border-bottom border-light-subtle">
                                                          <td class="ps-3 py-2.5 fw-medium text-dark"><?= esc(
                                                              (string) ($answer[
                                                                  "question_text"
                                                              ] ??
                                                                  "Screening question"),
                                                          ) ?></td>
                                                          <td class="text-center py-2.5">
                                                              <span class="fw-bold <?= $mismatch
                                                                  ? "text-danger"
                                                                  : "text-success" ?>">
                                                                  <?= esc(
                                                                      ucfirst(
                                                                          (string) ($answer[
                                                                              "answer"
                                                                          ] ??
                                                                              ""),
                                                                      ),
                                                                  ) ?>
                                                              </span>
                                                          </td>
                                                          <td class="text-center text-secondary py-2.5">
                                                              <?= esc(
                                                                  ucfirst(
                                                                      (string) ($answer[
                                                                          "expected_answer"
                                                                      ] ?? "-"),
                                                                  ),
                                                              ) ?>
                                                          </td>
                                                          <td class="pe-3 text-center py-2.5">
                                                              <?php if (
                                                                  $mismatch
                                                              ): ?>
                                                                  <span class="badge-soft badge-soft-danger text-xxs">
                                                                      <i class="fa-solid fa-triangle-exclamation me-1"></i> Alert
                                                                  </span>
                                                              <?php else: ?>
                                                                  <span class="badge-soft badge-soft-success text-xxs">
                                                                      <i class="fa-solid fa-circle-check me-1"></i> Pass
                                                                  </span>
                                                              <?php endif; ?>
                                                          </td>
                                                      </tr>
                                                      <?php endforeach; ?>

                                                      <?php if (
                                                          $answers === []
                                                      ): ?>
                                                      <tr>
                                                          <td colspan="4" class="text-center text-secondary py-4">No screening answers found for this appointment.</td>
                                                      </tr>
                                                      <?php endif; ?>
                                                  </tbody>
                                              </table>
                                          </div>
                                      </div>
                                  </div>
                              </div>

                             <!-- Action Row -->
                             <div class="border-top border-light-subtle ">
                                 <form action="<?= esc(
                                     base_url(
                                         trim($basePath, "/") .
                                             "/" .
                                             $review["id"] .
                                             "/approve",
                                     ),
                                     "attr",
                                 ) ?>" method="post">
                                     <?= csrf_field() ?>
                                     <label class="form-label fw-semibold text-dark small" for="remarks-<?= esc(
                                         (string) $review["id"],
                                         "attr",
                                     ) ?>">Review remarks</label>
                                     <textarea id="remarks-<?= esc(
                                         (string) $review["id"],
                                         "attr",
                                     ) ?>" class="form-control mb-3 rounded-3" rows="2" name="remarks" placeholder="Optional note for this review"></textarea>
                                      <div class="d-flex flex-wrap gap-2">
                                          <button type="button" data-action="<?= esc(
                                              base_url(
                                                  trim($basePath, "/") .
                                                      "/" .
                                                      $review["id"] .
                                                      "/approve",
                                              ),
                                              "attr",
                                          ) ?>" class="btn btn-success px-4 fw-bold btn-approve-appointment">
                                              <i class="fa-solid fa-check me-2"></i>Approve appointment
                                          </button>
                                          <button type="button" data-action="<?= esc(
                                              base_url(
                                                  trim($basePath, "/") .
                                                      "/" .
                                                      $review["id"] .
                                                      "/reject",
                                              ),
                                              "attr",
                                          ) ?>" class="btn btn-outline-danger px-4 fw-semibold btn-reject-appointment">
                                              <i class="fa-solid fa-xmark me-2"></i>Reject appointment
                                          </button>
                                      </div>
                                 </form>
                             </div>
                         </div>
                     </section>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<section id="managed-appointments" class="card border border-light-subtle shadow-sm rounded-4 overflow-hidden bg-white mb-4" aria-labelledby="managed-appointments-title">
    <div class="card-header bg-white border-bottom px-4 py-3">
        <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
            <div>
                <h5 class="fw-bold text-dark mb-1" id="managed-appointments-title">Booked appointment management</h5>
                <p class="text-secondary small mb-0">Regular bookings appear here immediately. Approved first-time donors appear here after document review.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border border-light-subtle fw-semibold">
                    <?= esc((string) ($totalManagedAppointments ?? 0)) ?> total
                </span>
                <form method="post" action="<?= esc(base_url('admin/appointment-reviews/sync')) ?>" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Mark past booked appointments as missed">
                        <i class="fa-solid fa-rotate me-1"></i>Sync statuses
                    </button>
                </form>
            </div>
        </div>
    </div>
    <form method="get" action="<?= esc(
        current_url(),
    ) ?>" class="px-4 py-3 border-bottom bg-light bg-opacity-10">
        <div class="row g-2 align-items-center">
            <input type="hidden" name="page" value="<?= esc(
                (string) $currentPage,
            ) ?>">
            <input type="hidden" name="appointment_page" value="1">

            <div class="col-12 col-md-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-secondary"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search name or code..." value="<?= esc(
                        $search ?? "",
                    ) ?>">
                </div>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm select-filter" aria-label="Filter by Status">
                    <option value="">All statuses</option>
                    <option value="booked" <?= ($statusFilter ?? "booked") ===
                    "booked"
                        ? "selected"
                        : "" ?>>Booked</option>
                    <option value="completed" <?= ($statusFilter ?? "") ===
                    "completed"
                        ? "selected"
                        : "" ?>>Completed</option>
                    <option value="cancelled" <?= ($statusFilter ?? "") ===
                    "cancelled"
                        ? "selected"
                        : "" ?>>Cancelled</option>
                    <option value="missed" <?= ($statusFilter ?? "") ===
                    "missed"
                        ? "selected"
                        : "" ?>>Missed</option>
                    <option value="rejected" <?= ($statusFilter ?? "") ===
                    "rejected"
                        ? "selected"
                        : "" ?>>Rejected</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="donation_type" class="form-select form-select-sm select-filter" aria-label="Filter by Donation Type">
                    <option value="">All types</option>
                    <option value="regular" <?= ($donationTypeFilter ?? "") ===
                    "regular"
                        ? "selected"
                        : "" ?>>Regular</option>
                    <option value="first_time" <?= ($donationTypeFilter ??
                        "") ===
                    "first_time"
                        ? "selected"
                        : "" ?>>First time</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="sort_by" class="form-select form-select-sm select-filter" aria-label="Sort by">
                    <option value="scheduled_at_asc" <?= ($sortBy ??
                        "scheduled_at_asc") ===
                    "scheduled_at_asc"
                        ? "selected"
                        : "" ?>>Slot (Oldest first)</option>
                    <option value="scheduled_at_desc" <?= ($sortBy ?? "") ===
                    "scheduled_at_desc"
                        ? "selected"
                        : "" ?>>Slot (Newest first)</option>
                    <option value="donor_name_asc" <?= ($sortBy ?? "") ===
                    "donor_name_asc"
                        ? "selected"
                        : "" ?>>Donor Name (A-Z)</option>
                    <option value="donor_name_desc" <?= ($sortBy ?? "") ===
                    "donor_name_desc"
                        ? "selected"
                        : "" ?>>Donor Name (Z-A)</option>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-danger w-100 fw-semibold rounded-3 px-3">Filter</button>
                <?php if (
                    ($search ?? "") !== "" ||
                    ($statusFilter ?? "") !== "" ||
                    ($donationTypeFilter ?? "") !== "" ||
                    ($sortBy ?? "scheduled_at_asc") !== "scheduled_at_asc"
                ): ?>
                    <a href="<?= esc(
                        current_url() .
                            ($currentPage > 1 ? "?page=" . $currentPage : ""),
                    ) ?>" class="btn btn-sm btn-outline-secondary rounded-3 px-2" title="Reset Filters"><i class="fa-solid fa-arrows-rotate"></i></a>
                <?php endif; ?>
            </div>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="min-width: 960px;">
            <thead>
                <tr class="border-bottom border-light-subtle bg-light text-muted small text-uppercase">
                    <th class="fw-semibold ps-4 py-3">Donor</th>
                    <th class="fw-semibold py-3">Type</th>
                    <th class="fw-semibold py-3">Event</th>
                    <th class="fw-semibold py-3">Slot</th>
                    <th class="fw-semibold py-3">Current status</th>
                    <th class="fw-semibold pe-4 py-3">Change status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($managedAppointments ?? [] as $appointment): ?>
                <?php
                $donorName = trim(
                    (string) ($appointment["first_name"] ?? "") .
                        " " .
                        (string) ($appointment["last_name"] ?? ""),
                );
                if ($donorName === "") {
                    $donorName = "Donor profile";
                }
                $currentStatus = (string) ($appointment["status"] ?? "booked");
                ?>
                <tr class="border-bottom border-light-subtle">
                    <td class="ps-4 py-3">
                        <div class="fw-bold text-dark small"><?= esc(
                            $donorName,
                        ) ?></div>
                        <div class="text-muted small">
                            <?= esc(
                                (string) ($appointment["donor_code"] ?? ""),
                            ) ?>
                            <?php if (!empty($appointment["blood_type"])): ?>
                                &bull; <?= esc(
                                    (string) $appointment["blood_type"],
                                ) ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="text-secondary small"><?= esc(format_label((string) ($appointment["donation_type"] ?? "regular"))) ?></td>
                    <td class="text-secondary small">
                        <div class="fw-semibold text-dark"><?= esc(
                            (string) ($appointment["event_title"] ??
                                "Blood drive"),
                        ) ?></div>
                        <div class="text-muted"><?= esc(
                            (string) ($appointment["event_location"] ??
                                "Location pending"),
                        ) ?></div>
                    </td>
                    <td class="text-secondary small"><?= esc(
                        format_date($appointment["scheduled_at"] ?? null),
                    ) ?></td>
                    <td>
                        <span class="<?= esc(
                            $statusClass($currentStatus),
                            "attr",
                        ) ?>">
                            <?= esc($statusLabel($currentStatus)) ?>
                        </span>
                    </td>
                    <td class="pe-4">
                        <form action="<?= esc(
                            base_url(
                                trim($basePath, "/") .
                                    "/" .
                                    $appointment["id"] .
                                    "/status",
                            ),
                            "attr",
                        ) ?>" method="post" class="d-flex align-items-center gap-2">
                            <?= csrf_field() ?>
                            <select name="status" class="form-select form-select-sm" aria-label="Change appointment status for <?= esc(
                                $donorName,
                                "attr",
                            ) ?>">
                                <?php foreach (
                                    $statusOptions
                                    as $value => $label
                                ): ?>
                                <option value="<?= esc(
                                    $value,
                                    "attr",
                                ) ?>" <?= $currentStatus === $value
    ? "selected"
    : "" ?>>
                                    <?= esc($label) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-danger px-3 fw-semibold">
                                Update
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (($managedAppointments ?? []) === []): ?>
                <tr>
                    <td colspan="6" class="text-center text-secondary py-5">No regular or approved first-time appointments yet.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($appointmentTotalPages > 1): ?>
    <div class="card-footer bg-light bg-opacity-50 border-top d-flex align-items-center justify-content-end gap-3" style="padding: 0.75rem 1.5rem !important;">
        <a href="<?= $appointmentPage > 1
            ? esc(
                $pageUrl($basePath, [
                    "page" => $currentPage,
                    "appointment_page" => $appointmentPage - 1,
                    "search" => $search ?? "",
                    "status" => $statusFilter ?? "",
                    "donation_type" => $donationTypeFilter ?? "",
                    "sort_by" => $sortBy ?? "scheduled_at_asc",
                ]),
                "attr",
            )
            : "#" ?>" class="btn btn-sm text-decoration-none fw-semibold text-xs <?= $appointmentPage <=
1
    ? "text-muted disabled"
    : "text-danger" ?>" style="<?= $appointmentPage <= 1
    ? "pointer-events: none;"
    : "" ?>">
            <i class="fa-solid fa-chevron-left me-1"></i> Prev
        </a>
        <span class="text-secondary text-xs font-weight-bold mx-2">
            Page <?= esc((string) $appointmentPage) ?> of <?= esc(
     (string) $appointmentTotalPages,
 ) ?>
        </span>
        <a href="<?= $appointmentPage < $appointmentTotalPages
            ? esc(
                $pageUrl($basePath, [
                    "page" => $currentPage,
                    "appointment_page" => $appointmentPage + 1,
                    "search" => $search ?? "",
                    "status" => $statusFilter ?? "",
                    "donation_type" => $donationTypeFilter ?? "",
                    "sort_by" => $sortBy ?? "scheduled_at_asc",
                ]),
                "attr",
            )
            : "#" ?>" class="btn btn-sm text-decoration-none fw-semibold text-xs <?= $appointmentPage >=
$appointmentTotalPages
    ? "text-muted disabled"
    : "text-danger" ?>" style="<?= $appointmentPage >= $appointmentTotalPages
    ? "pointer-events: none;"
    : "" ?>">
            Next <i class="fa-solid fa-chevron-right ms-1"></i>
        </a>
    </div>
    <?php endif; ?>
</section>

<?= view("partials/document_viewer_modal") ?>

<?= $this->endSection() ?>

<?= $this->section("scripts") ?>
<script src="<?= esc(
    base_url("assets/js/donor-profile.js"),
    "attr",
) ?>"></script>
<script src="<?= esc(
    base_url("assets/js/admin-reviews.js"),
    "attr",
) ?>"></script>
<?= $this->endSection() ?>
