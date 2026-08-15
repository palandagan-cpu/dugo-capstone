<?php declare(strict_types=1) ?>
<div class="dropdown notification-center me-3"
    data-notifications="true"
    data-list-url="<?= esc(base_url("notifications"), "attr") ?>"
    data-poll-url="<?= esc(base_url("notifications/poll"), "attr") ?>"
    data-mark-all-url="<?= esc(
        base_url("notifications/mark-all-read"),
        "attr",
    ) ?>"
    data-mark-read-url-template="<?= esc(
        base_url("notifications/mark-read/__ID__"),
        "attr",
    ) ?>"
    data-csrf-name="<?= esc(csrf_token(), "attr") ?>"
    data-csrf-hash="<?= esc(csrf_hash(), "attr") ?>">
    <button class="btn btn-light btn-action-circle position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
        <i class="fa-regular fa-bell"></i>
        <span class="position-absolute badge bg-primary rounded-pill notification-badge d-none" data-notification-count>0</span>
    </button>
    <div class="dropdown-menu dropdown-menu-end shadow notification-menu mt-2" aria-labelledby="notificationDropdown">
        <div class="d-flex align-items-center justify-content-between gap-3 px-3 py-2">
            <div>
                <div class="fw-bold small">Notifications</div>
                <div class="text-muted small" data-notification-summary>No unread alerts</div>
            </div>
            <button type="button" class="btn btn-link btn-sm text-decoration-none px-0" data-notification-mark-all>Mark all read</button>
        </div>
        <div class="dropdown-divider my-0"></div>
        <div class="notification-list" data-notification-list>
            <div class="px-3 py-4 text-center text-muted small" data-notification-empty>No notifications yet.</div>
        </div>
        <div class="notification-load-more">
            <button type="button" class="btn btn-link btn-sm w-100 text-decoration-none d-none" data-notification-load-more>Load more</button>
        </div>
    </div>
</div>
<div class="toast-container position-fixed top-0 end-0 p-3 notification-toast-container" data-notification-toasts></div>
