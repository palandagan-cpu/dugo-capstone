<?php declare(strict_types=1);

$labels = [
    "first_time" => "First-time donor questions",
    "regular" => "Regular donor questions",
];
$descriptions = [
    "first_time" =>
        "Used when a donor chooses first-time donation during booking.",
    "regular" => "Used when a donor chooses regular donation during booking.",
];
?>
<?= $this->extend("layouts/Admin") ?>

<?= $this->section("content") ?>
<div class="mb-4">
    <h2 class="fw-bold text-dark mb-1">Questionnaire management</h2>
    <p class="text-secondary mb-0">Manage the first-time and regular donor screening sets used during appointment booking.</p>
</div>

<?php if (($errors = session()->getFlashdata("errors")) !== null): ?>
<div class="alert alert-danger mb-4" role="alert">
    <strong>Please review the questionnaire details.</strong>
    <ul class="mb-0 mt-2">
        <?php foreach ($errors as $error): ?>
            <li><?= esc($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($sets as $donationType => $set): ?>
    <div class="col-12 col-lg-6">
        <div class="card border border-light-subtle rounded-4 bg-white shadow-sm p-4 h-100">
            <div class="d-flex justify-content-between align-items-start gap-3 mb-3 pb-2 border-bottom border-light-subtle">
                <div>
                    <h5 class="fw-bold text-dark mb-1"><?= esc(
                        $labels[$donationType],
                    ) ?></h5>
                    <p class="text-secondary small mb-0"><?= esc(
                        $descriptions[$donationType],
                    ) ?></p>
                </div>
                <span class="status-badge status-critical"><?= esc(
                    (string) count($set["questions"]),
                ) ?> questions</span>
            </div>

            <form action="<?= esc(
                base_url("admin/questionnaires/questions"),
                "attr",
            ) ?>" method="post" class="border border-light-subtle rounded-4 p-3 mb-3 bg-light bg-opacity-25">
                <?= csrf_field() ?>
                <input type="hidden" name="donation_type" value="<?= esc(
                    $donationType,
                    "attr",
                ) ?>">
                <label class="form-label small fw-medium text-dark">Add question</label>
                <textarea name="question_text" class="form-control mb-2" minlength="5" maxlength="" rows="2" placeholder="Add <?= esc(
                    format_label($donationType),
                ) ?> question..." required></textarea>
                <div class="row g-2">
                    <div class="col-sm-5">
                        <select name="expected_answer" class="form-select form-select-sm" aria-label="Expected answer" required>
                            <option value="yes">Expected: Yes</option>
                            <option value="no">Expected: No</option>
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <select name="failure_result" class="form-select form-select-sm" aria-label="Failure result" required>
                            <option value="deferred">Failure: Deferred</option>
                            <option value="needs_review">Failure: Needs review</option>
                        </select>
                    </div>
                    <div class="col-sm-2">
                        <button class="btn btn-danger w-100 fw-semibold" title="Add question">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>
            </form>

            <div class="questions-list mb-3 questions-list-scrollable">
                <?php foreach ($set["questions"] as $question): ?>
                <div class="border border-light-subtle rounded-4 p-3 mb-2 bg-white">
                    <form action="<?= esc(
                        base_url(
                            "admin/questionnaires/questions/" . $question["id"],
                        ),
                        "attr",
                    ) ?>" method="post" class="row g-2 align-items-end">
                        <?= csrf_field() ?>
                        <div class="col-12">
                            <label class="form-label small fw-medium text-dark">Question text</label>
                            <textarea name="question_text" class="form-control form-control-sm" rows="2" required><?= esc(
                                $question["question_text"],
                            ) ?></textarea>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small fw-medium text-dark">Expected</label>
                            <select name="expected_answer" class="form-select form-select-sm" required>
                                <option value="yes" <?= $question[
                                    "expected_answer"
                                ] === "yes"
                                    ? "selected"
                                    : "" ?>>Yes</option>
                                <option value="no" <?= $question[
                                    "expected_answer"
                                ] === "no"
                                    ? "selected"
                                    : "" ?>>No</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small fw-medium text-dark">Failure</label>
                            <select name="failure_result" class="form-select form-select-sm" required>
                                <option value="deferred" <?= $question[
                                    "failure_result"
                                ] === "deferred"
                                    ? "selected"
                                    : "" ?>>Deferred</option>
                                <option value="needs_review" <?= $question[
                                    "failure_result"
                                ] === "needs_review"
                                    ? "selected"
                                    : "" ?>>Needs review</option>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small fw-medium text-dark">Sort</label>
                            <input type="number" name="sort_order" min="0" max="999" class="form-control form-control-sm" value="<?= esc(
                                (string) $question["sort_order"],
                            ) ?>" required>
                        </div>
                        <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                            <div class="form-check form-switch mb-0">
                                <input type="checkbox" class="form-check-input" name="is_required" value="1" id="required-<?= esc(
                                    (string) $question["id"],
                                ) ?>" <?= (int) $question["is_required"] === 1
    ? "checked"
    : "" ?>>
                                <label class="form-check-label small" for="required-<?= esc(
                                    (string) $question["id"],
                                ) ?>">Required</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input type="checkbox" class="form-check-input" name="is_active" value="1" id="active-<?= esc(
                                    (string) $question["id"],
                                ) ?>" <?= (int) $question["is_active"] === 1
    ? "checked"
    : "" ?>>
                                <label class="form-check-label small" for="active-<?= esc(
                                    (string) $question["id"],
                                ) ?>">Active</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold ms-sm-auto px-4">Save</button>
                        </div>
                    </form>
                    <form action="<?= esc(
                        base_url(
                            "admin/questionnaires/questions/" .
                                $question["id"] .
                                "/delete",
                        ),
                        "attr",
                    ) ?>" method="post" class="mt-2">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-light text-danger fw-semibold px-4">Delete</button>
                    </form>
                </div>
                <?php endforeach; ?>

                <?php if ($set["questions"] === []): ?>
                <div class="text-muted small border border-light-subtle rounded-4 p-3 bg-white">No questions yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?= $this->endSection() ?>
