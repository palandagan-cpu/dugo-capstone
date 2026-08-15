<?php

declare(strict_types=1) ?>
<!-- Global Custom Toasts -->
<div class="toast-container position-fixed top-0 end-0 p-4">
    <?php if (session()->getFlashdata("message")): ?>
        <div class="toast toast-success" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="4000">
            <div class="toast-header">
                <i class="fa-solid fa-circle-check me-2"></i>
                <strong class="me-auto">Success</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                <?= esc(session()->getFlashdata("message")) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata("error")): ?>
        <div class="toast toast-danger" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6000">
            <div class="toast-header">
                <i class="fa-solid fa-circle-exclamation me-2"></i>
                <strong class="me-auto">Error</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                <?= esc(session()->getFlashdata("error")) ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata("errors")): ?>
        <div class="toast toast-danger" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="7000">
            <div class="toast-header">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong class="me-auto">Please review the form</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                <?php foreach ((array) session()->getFlashdata("errors") as $error): ?>
                    <div><?= esc((string) $error) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
