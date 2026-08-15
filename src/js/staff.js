import { Html5Qrcode } from 'html5-qrcode';

function setButtonIcon(button, iconClass, text) {
    const span = document.createElement('span');
    const icon = document.createElement('i');
    icon.className = iconClass;
    span.appendChild(icon);
    span.appendChild(document.createTextNode(' ' + text));
    button.replaceChildren(span);
}

/**
 * Staff Portal QR check-in flow.
 */
document.addEventListener('DOMContentLoaded', () => {
    const scannerRoot = document.querySelector('[data-qr-scanner]');

    if (!scannerRoot) {
        return;
    }

    const lookupUrl = scannerRoot.getAttribute('data-lookup-url') || '';
    const checkInUrl = scannerRoot.getAttribute('data-check-in-url') || '';
    const readerElementId = 'qrReader';
    const manualForm = scannerRoot.querySelector('[data-manual-qr-form]');
    const manualInput = document.getElementById('manualQrToken');
    const resetButton = document.getElementById('btnResetScanner');
    const checkInButton = document.getElementById('btnCheckIn');
    const panelAwaiting = document.getElementById('panelAwaiting');
    const panelVerified = document.getElementById('panelVerified');
    const successAlert = document.getElementById('checkInSuccessAlert');
    const scannerAlert = document.getElementById('scannerAlert');
    const verifyTime = document.getElementById('verifyTime');
    let activeToken = '';
    let activeAppointmentId = '';
    let lookupInProgress = false;

    const csrf = {
        name: scannerRoot.getAttribute('data-csrf-name') || '',
        hash: scannerRoot.getAttribute('data-csrf-hash') || '',
    };

    const html5QrCode = new Html5Qrcode(readerElementId);

    startScanner();

    manualForm?.addEventListener('submit', event => {
        event.preventDefault();
        event.stopPropagation();
        lookupToken(manualInput?.value.trim() || '');
    });

    resetButton?.addEventListener('click', () => {
        activeToken = '';
        activeAppointmentId = '';
        hideAlert();
        successAlert?.classList.add('d-none');
        panelAwaiting?.classList.remove('d-none');
        panelVerified?.classList.add('d-none');

        if (checkInButton) {
            checkInButton.disabled = true;
            setButtonIcon(checkInButton, 'fa-solid fa-circle-check', 'Check In Donor');
        }

        if (manualInput) {
            manualInput.value = '';
        }
    });

    checkInButton?.addEventListener('click', () => {
        if (!activeToken || !activeAppointmentId) {
            showAlert('Please scan a donor QR code before checking in.');
            return;
        }

        checkIn(activeToken, activeAppointmentId);
    });

    async function startScanner() {
        try {
            await html5QrCode.start(
                { facingMode: 'environment' },
                {
                    fps: 10,
                    qrbox: { width: 250, height: 250 },
                },
                decodedText => {
                    lookupToken(decodedText.trim());
                },
            );
        } catch (error) {
            showAlert('Camera scanner is unavailable. You can still enter the QR token manually.');
        }
    }

    async function lookupToken(token) {
        if (!token || lookupInProgress || token === activeToken) {
            return;
        }

        lookupInProgress = true;
        hideAlert();

        try {
            const payload = await postForm(lookupUrl, {
                qr_token: token,
            });

            if (!payload.ok) {
                throw new Error(payload.message || 'QR lookup failed.');
            }

            activeToken = token;
            activeAppointmentId = String(payload.appointment.id || '');
            renderVerification(payload);
        } catch (error) {
            activeToken = '';
            activeAppointmentId = '';
            panelAwaiting?.classList.remove('d-none');
            panelVerified?.classList.add('d-none');
            showAlert(error.message || 'QR lookup failed.');
        } finally {
            lookupInProgress = false;
        }
    }

    async function checkIn(token, appointmentId) {
        if (!checkInButton) {
            return;
        }

        checkInButton.disabled = true;
        setButtonIcon(checkInButton, 'fa-solid fa-spinner fa-spin', 'Checking in...');
        hideAlert();

        try {
            const payload = await postForm(checkInUrl, {
                qr_token: token,
                appointment_id: appointmentId,
            });

            if (!payload.ok) {
                throw new Error(payload.message || 'Check-in failed.');
            }

            scannerRoot.querySelector('[data-success-message]').textContent = payload.message || 'The donor has been checked in and queued for bloodletting.';
            successAlert?.classList.remove('d-none');
            setButtonIcon(checkInButton, 'fa-solid fa-circle-check', 'Queued for Donation');
        } catch (error) {
            checkInButton.disabled = false;
            setButtonIcon(checkInButton, 'fa-solid fa-circle-check', 'Check In Donor');
            showAlert(error.message || 'Check-in failed.');
        }
    }

    async function postForm(url, fields) {
        const formData = new FormData();

        Object.entries(fields).forEach(([key, value]) => {
            formData.append(key, value);
        });

        if (csrf.name && csrf.hash) {
            formData.append(csrf.name, csrf.hash);
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: csrf.hash ? { 'X-CSRF-TOKEN': csrf.hash } : {},
            credentials: 'same-origin',
        });
        const payload = await response.json();

        if (payload.csrf) {
            csrf.name = payload.csrf.name;
            csrf.hash = payload.csrf.hash;
            scannerRoot.setAttribute('data-csrf-name', csrf.name);
            scannerRoot.setAttribute('data-csrf-hash', csrf.hash);
        }

        if (!response.ok) {
            throw new Error(payload.message || 'Request failed.');
        }

        return payload;
    }

    function renderVerification(payload) {
        const donor = payload.donor || {};
        const appointment = payload.appointment || {};
        const scannedAt = new Intl.DateTimeFormat('en-PH', {
            hour: 'numeric',
            minute: '2-digit',
        }).format(new Date());

        setText('[data-donor-blood-type]', donor.blood_type || '--');
        setText('[data-donor-name]', donor.name || 'Unknown donor');
        setText('[data-donor-code]', donor.donor_code || '');
        setText('[data-appointment-code]', appointment.appointment_code || '');
        setText('[data-event-title]', appointment.event_title || 'Blood drive');
        setText('[data-screening-result]', titleCase(appointment.screening_result || 'eligible'));
        setText('[data-donation-type]', titleCase((appointment.donation_type || '').replace('_', ' ')));

        const lastDonation = donor.last_donation_at
            ? new Date(donor.last_donation_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
            : '—';
        setText('[data-last-donation]', lastDonation);

        if (verifyTime) {
            verifyTime.textContent = scannedAt;
        }

        if (manualInput) {
            manualInput.value = activeToken;
        }

        panelAwaiting?.classList.add('d-none');
        panelVerified?.classList.remove('d-none');
        successAlert?.classList.add('d-none');

        if (checkInButton) {
            checkInButton.disabled = false;
            setButtonIcon(checkInButton, 'fa-solid fa-circle-check', 'Check In Donor');
        }
    }

    function setText(selector, value) {
        const element = scannerRoot.querySelector(selector);

        if (element) {
            element.textContent = value;
        }
    }

    function showAlert(message) {
        if (!scannerAlert) {
            return;
        }

        scannerAlert.textContent = message;
        scannerAlert.classList.remove('d-none');
    }

    function hideAlert() {
        scannerAlert?.classList.add('d-none');
    }
});

function titleCase(value) {
    return value.replace(/\w\S*/g, word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase());
}
