import { playNotificationSound } from './sound';

const bootstrap = window.bootstrap || {};

export function createNotificationAlerts({ toastContainer, markReadAndOpen }) {
    const showToast = item => {
        if (! toastContainer) {
            return;
        }

        const toast = document.createElement('div');
        toast.className = 'toast toast-info';
        toast.setAttribute('role', 'status');
        toast.setAttribute('aria-live', 'polite');

        const header = document.createElement('div');
        header.className = 'toast-header';
        const bell = document.createElement('i');
        bell.className = 'fa-regular fa-bell me-2';
        const title = document.createElement('strong');
        title.className = 'me-auto';
        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'btn-close';
        closeBtn.setAttribute('data-bs-dismiss', 'toast');
        closeBtn.setAttribute('aria-label', 'Close');
        header.append(bell, title, closeBtn);

        const body = document.createElement('div');
        body.className = 'toast-body';

        toast.append(header, body);
        title.textContent = item.title || 'New notification';
        body.textContent = item.message || '';
        toastContainer.appendChild(toast);

        const instance = new bootstrap.Toast(toast, { delay: 6000 });
        toast.addEventListener('hidden.bs.toast', () => toast.remove());
        instance.show();
    };

    const showSweetAlertNotification = item => {
        const fire = () => {
            if (typeof Swal === 'undefined') {
                showToast(item);
                return;
            }

            Swal.fire({
                title: item.title || 'New notification',
                text: item.message || '',
                icon: 'info',
                toast: true,
                position: 'top-end',
                width: '22rem',
                timer: 6000,
                timerProgressBar: true,
                showConfirmButton: Boolean(item.url && item.url !== '#'),
                showCloseButton: true,
                confirmButtonText: 'Open',
                customClass: {
                    popup: 'swal-notification-toast',
                    confirmButton: 'btn btn-primary btn-sm px-3 fw-bold',
                },
                buttonsStyling: false,
            }).then(result => {
                if (result.isConfirmed) {
                    markReadAndOpen(item);
                }
            });
        };

        if (typeof Swal !== 'undefined') {
            fire();
            return;
        }

        window.setTimeout(fire, 250);
    };

    const showBrowserNotification = item => {
        if (! ('Notification' in window) || ! window.isSecureContext) {
            showSweetAlertNotification(item);
            return;
        }

        if (Notification.permission === 'granted') {
            const notification = new Notification(item.title || 'New notification', {
                body: item.message || '',
                tag: `app-notification-${item.id || Date.now()}`,
            });

            notification.onclick = () => {
                window.focus();
                markReadAndOpen(item);
                notification.close();
            };

            return;
        }

        if (Notification.permission === 'default') {
            Notification.requestPermission().then(permission => {
                if (permission === 'granted') {
                    showBrowserNotification(item);
                    return;
                }

                showSweetAlertNotification(item);
            }).catch(() => {
                showSweetAlertNotification(item);
            });

            return;
        }

        showSweetAlertNotification(item);
    };

    const showRealtimeNotification = item => {
        playNotificationSound();
        showBrowserNotification(item);
    };

    return {
        showRealtimeNotification,
    };
}

export function requestBrowserNotificationPermission() {
    if (! ('Notification' in window) || ! window.isSecureContext || Notification.permission !== 'default') {
        return;
    }

    Notification.requestPermission().catch(() => {});
}
