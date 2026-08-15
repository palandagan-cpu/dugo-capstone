<?php declare(strict_types=1) ?>
<?= $this->extend("layouts/Landing") ?>

<?= $this->section("content") ?>

<!-- FAQ Hero -->
<section class="py-5 bg-light border-bottom border-light">
    <div class="container">
        <div class="text-center mb-4">
            <span class="badge-soft badge-soft-danger px-3 mb-3 d-inline-flex align-items-center">
                <i class="fa-solid fa-circle-question fa-sm me-2"></i> Help Center
            </span>
            <h1 class="h2 fw-bold text-dark mb-2">Frequently Asked Questions</h1>
            <p class="text-muted mb-0">Find answers to common questions about blood donation, appointments, and our services.</p>
        </div>

        <!-- Quick Help -->
        <div class="row justify-content-center mt-4">
            <div class="col-12 col-md-8">
                <div class="bg-white rounded-4 p-3 shadow-sm border border-light">
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                        <input type="text" id="faqSearch" class="form-control border-start-0 ps-0" placeholder="Search frequently asked questions...">
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Content -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8">

                <?php if ($groupedFaqs === []): ?>
                <div class="text-center py-5">
                    <div class="icon-shape icon-lg text-bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3">
                        <i class="fa-solid fa-circle-question text-muted fa-xl"></i>
                    </div>
                    <h5 class="fw-bold text-dark">No FAQs available yet</h5>
                    <p class="text-muted mb-0">Please check back later or contact PRC Camarines Sur directly.</p>
                </div>
                <?php else: ?>

                <?php
                $categoryOrder = [
                    'donation_process'       => 1,
                    'eligibility'            => 2,
                    'appointments'           => 3,
                    'blood_drive_events'     => 4,
                    'blood_requests'         => 5,
                    'organization_requests'  => 6,
                    'account_profile'        => 7,
                    'general'                => 8,
                    'registration'           => 9,
                    'requests'               => 10,
                ];
                uksort($groupedFaqs, static fn(string $a, string $b): int => ($categoryOrder[$a] ?? 99) <=> ($categoryOrder[$b] ?? 99));
                ?>

                <div class="accordion faq-accordion" id="faqAccordion">
                <?php foreach ($groupedFaqs as $category => $faqs): ?>
                    <?php
                    $categoryLabel  = $categoryLabels[$category] ?? ucwords(str_replace('_', ' ', $category));
                    $categoryId     = 'faq-' . preg_replace('/[^a-z0-9]+/', '-', strtolower($category));
                    ?>
                    <div class="mb-4 faq-category-group" data-category="<?= esc($categoryId, 'attr') ?>">
                        <h3 class="h6 fw-bold text-dark mb-3 text-uppercase" style="letter-spacing: 0.05em;">
                            <i class="fa-solid fa-folder-open text-primary me-2"></i><?= esc($categoryLabel) ?>
                        </h3>

                        <div class="accordion" id="accordion-<?= esc($categoryId, 'attr') ?>">
                        <?php foreach ($faqs as $index => $faq): ?>
                            <?php
                            $collapseId = esc($categoryId, 'attr') . '-q' . $index;
                            $headingId  = $collapseId . '-heading';
                            ?>
                            <div class="accordion-item border-0 shadow-sm rounded-3 mb-2 bg-white faq-item"
                                 data-question="<?= esc(strtolower((string) $faq['question']), 'attr') ?>"
                                 data-answer="<?= esc(strtolower((string) $faq['answer']), 'attr') ?>">
                                <h2 class="accordion-header" id="<?= $headingId ?>">
                                    <button class="accordion-button collapsed fw-semibold text-dark bg-white border-0 shadow-none rounded-3"
                                            type="button"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#<?= $collapseId ?>"
                                            aria-expanded="false"
                                            aria-controls="<?= $collapseId ?>">
                                        <span class="me-2"><i class="fa-solid fa-circle-question text-primary"></i></span>
                                        <?= esc((string) $faq['question']) ?>
                                    </button>
                                </h2>
                                <div id="<?= $collapseId ?>" class="accordion-collapse collapse" data-bs-parent="#accordion-<?= esc($categoryId, 'attr') ?>" aria-labelledby="<?= $headingId ?>">
                                    <div class="accordion-body text-muted pt-0 pb-2">
                                        <?= nl2br(esc((string) $faq['answer'])) ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>

                <?php endif; ?>

                <!-- Still have questions -->
                <div class="bg-light rounded-4 p-4 mt-4 text-center border border-light">
                    <h5 class="fw-bold text-dark mb-2">Still have questions?</h5>
                    <p class="text-muted mb-3">Try asking our AI assistant or contact PRC Camarines Sur directly.</p>
                    <div class="d-flex flex-column flex-sm-row gap-2 justify-content-center">
                        <button type="button" class="btn btn-primary" id="openChatbotFromFaq">
                            <i class="fa-solid fa-robot me-2"></i>Ask DUGO Assist
                        </button>
                        <a href="<?= esc(base_url('request-blood'), 'attr') ?>" class="btn btn-outline-dark">
                            <i class="fa-solid fa-phone me-2"></i>Contact PRC
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>

<?= $this->endSection("content") ?>

<?= $this->section("scripts") ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // FAQ search
    const searchInput = document.getElementById('faqSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim().toLowerCase();
            const items = document.querySelectorAll('.faq-item');

            items.forEach(item => {
                const question = item.getAttribute('data-question') || '';
                const answer = item.getAttribute('data-answer') || '';
                const match = query === '' || question.includes(query) || answer.includes(query);
                item.style.display = match ? '' : 'none';
            });

            // Show/hide category groups with no visible items
            document.querySelectorAll('.faq-category-group').forEach(group => {
                const visibleItems = group.querySelectorAll('.faq-item:not([style*="display: none"])');
                group.style.display = visibleItems.length === 0 ? 'none' : '';
            });
        });
    }

    // Open chatbot from FAQ page
    const openChatBtn = document.getElementById('openChatbotFromFaq');
    if (openChatBtn) {
        openChatBtn.addEventListener('click', function() {
            const toggle = document.getElementById('chatbotToggle');
            if (toggle) {
                toggle.click();
            }
        });
    }
});
</script>
<?= $this->endSection("scripts") ?>
