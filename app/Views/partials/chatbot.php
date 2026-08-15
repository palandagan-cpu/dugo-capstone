<?php declare(strict_types=1);

$csrfName = csrf_token();
$csrfHash = csrf_hash();
$config   = config('ChatbotConfig');
?>
<div class="chatbot-container">
    <!-- Toggle Button -->
    <button id="chatbotToggle" class="chatbot-toggle btn btn-primary rounded-circle border-0 shadow" aria-label="Open support chat">
        <i class="fa-solid fa-message"></i>
    </button>

    <!-- Chat Window Panel -->
    <div id="chatbotWindow" class="chatbot-window"
         data-csrf-name="<?= esc($csrfName, 'attr') ?>"
         data-csrf-hash="<?= esc($csrfHash, 'attr') ?>"
         data-chat-url="<?= esc(base_url('chatbot/ask'), 'attr') ?>">

        <!-- Header -->
        <div class="d-flex align-items-center gap-3 p-3 border-bottom">
            <div class="rounded-circle bg-danger text-white d-flex align-items-center justify-content-center fw-bold shadow-sm" style="width: 40px; height: 40px;">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div class="flex-grow-1">
                <h6 class="fw-bold text-dark mb-0 small">
                    DUGO Assist <i class="fa-solid fa-sparkles text-danger ms-1 small"></i>
                </h6>
                <div class="d-flex align-items-center" style="font-size: 0.72rem;">
                    <span class="chatbot-status-dot bg-success"></span>
                    <span class="text-secondary fw-medium">Online &bull; AI Assistant</span>
                </div>
            </div>
            <button id="chatbotClose" class="btn-close ms-auto shadow-none border-0 bg-transparent p-1" style="font-size: 0.8rem;" aria-label="Close chat"></button>
        </div>

        <!-- Chat Body -->
        <div id="chatbotBody" class="chatbot-body d-flex flex-column flex-grow-1 gap-3 p-3 overflow-auto">
            <!-- Welcome message -->
            <div class="chatbot-msg-bubble bot rounded-3 p-3 align-self-start">
                Hi! I'm DUGO Assist &mdash; your blood donation guide. How can I help today?
            </div>

            <!-- Quick Suggestions -->
            <div class="mt-auto pt-2" id="chatbotSuggestionsWrap">
                <div id="chatbotSuggestions" class="chatbot-suggestions d-flex flex-wrap gap-2">
                    <?php foreach ($config->suggestions as $suggestion): ?>
                        <button class="btn btn-sm btn-outline-secondary rounded-pill chatbot-suggest-pill"
                                data-question="<?= esc($suggestion['question'], 'attr') ?>">
                            <?= esc($suggestion['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <button type="button" id="chatbotSuggestToggle" class="chatbot-suggest-toggle d-none" aria-label="Show suggestions">
                <i class="fa-solid fa-wand-magic-sparkles me-1"></i>Suggestions
            </button>
        </div>

        <!-- Footer Form -->
        <div class="p-3 border-top">
            <form id="chatbotForm" class="m-0">
                <div class="d-flex align-items-center gap-2 bg-light rounded-pill border p-1">
                    <textarea id="chatbotInput" class="chatbot-input border-0 bg-transparent flex-grow-1 p-2 small"
                              placeholder="Ask about donation, eligibility..." autocomplete="off"
                              maxlength="500" rows="1"></textarea>
                    <button type="button"
                            class="chatbot-send-btn btn btn-danger rounded-circle border-0 shadow-sm d-flex align-items-center justify-content-center flex-shrink-0"
                            style="width: 36px; height: 36px;" aria-label="Send message">
                        <i class="fa-solid fa-paper-plane small" style="transform: rotate(45deg);"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
