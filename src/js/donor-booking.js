/**
 * Donor appointment booking wizard domain logic.
 * Integrates directly with the global multistep-form plugin.
 */
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('[data-booking-wizard]');
    if (!form) return;

    const nextButton = form.querySelector('.js-btn-next');
    const submitButton = form.querySelector('[data-booking-submit]');
    const timeSlotSelect = form.querySelector('[data-time-slot-select]');
    const documentInput = form.querySelector('[data-document-input]');
    const firstTimeDocument = form.querySelector('[data-first-time-document]');
    const regularDocumentNote = form.querySelector('[data-regular-document-note]');
    const summaryEvent = form.querySelector('[data-summary-event]');
    const summaryType = form.querySelector('[data-summary-type]');
    const summaryTime = form.querySelector('[data-summary-time]');
    const hasIdentityDocument = form.dataset.hasIdentityDocument === 'true';

    function selectedEventInput() {
        return form.querySelector('[data-event-option]:checked');
    }

    function selectedDonationType() {
        return form.querySelector('[data-donation-type]:checked')?.value || '';
    }

    function applyDonationType() {
        const donationType = selectedDonationType();

        // Show only matching questions
        form.querySelectorAll('[data-question-set]').forEach(set => {
            const isActiveSet = set.dataset.questionSet === donationType;
            set.classList.toggle('d-none', !isActiveSet);

            // Toggle required attribute on the set's radios so browser validation triggers natively
            set.querySelectorAll('input[type="radio"]').forEach(rad => {
                rad.required = isActiveSet;
            });
        });

        updateDocumentRequirement();
    }

    // Toggle questionnaire sets and file upload requirements natively based on chosen donor type
    form.querySelectorAll('[data-donation-type]').forEach(radio => {
        radio.addEventListener('change', applyDonationType);
    });

    function updateDocumentRequirement() {
        const donationType = selectedDonationType();
        const isFirstTime = donationType === 'first_time';

        if (firstTimeDocument) firstTimeDocument.classList.toggle('d-none', !isFirstTime);
        if (regularDocumentNote) {
            regularDocumentNote.classList.toggle('d-none', isFirstTime);
            regularDocumentNote.textContent = hasIdentityDocument
                ? 'Regular donor selected. We will use the identity document already saved on your profile.'
                : 'Regular donor booking requires an identity document on file. Upload one from your profile or choose first-time donor.';
            regularDocumentNote.classList.toggle('alert-info', hasIdentityDocument);
            regularDocumentNote.classList.toggle('alert-warning', !hasIdentityDocument);
        }

        if (!documentInput) {
            return;
        }

        documentInput.required = isFirstTime && !hasIdentityDocument;

        if (!isFirstTime) {
            documentInput.value = '';
        }

        if (!isFirstTime && !hasIdentityDocument && donationType === 'regular') {
            documentInput.setCustomValidity('Regular donor booking requires an identity document on file.');
        } else {
            documentInput.setCustomValidity('');
        }
    }

    // Update time slots when event selection changes
    form.querySelectorAll('[data-event-option]').forEach(radio => {
        radio.addEventListener('change', () => {
            if (!timeSlotSelect) return;

            const eventInput = selectedEventInput();
            const slots = eventInput ? buildTimeSlots(eventInput.dataset.startTime || '', eventInput.dataset.endTime || '') : [];
            timeSlotSelect.replaceChildren();

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = slots.length > 0 ? 'Choose a time slot' : 'No slots available';
            timeSlotSelect.appendChild(placeholder);

            slots.forEach(slot => {
                const option = document.createElement('option');
                option.value = slot;
                option.textContent = formatTime(slot);
                timeSlotSelect.appendChild(option);
            });

            // Refresh custom select widget styling if custom select plugin is present
            if (typeof timeSlotSelect.dugoRefreshCustomSelect === 'function') {
                timeSlotSelect.dugoRefreshCustomSelect();
            }
        });
    });

    // Listen to custom stepChanged event from multistep-form.js to update wizard buttons and summary details
    form.addEventListener('stepChanged', (e) => {
        const stepNum = e.detail.step;
        const totalSteps = form.querySelectorAll('.step-pane').length;

        // Toggle submit vs next buttons on the final step
        if (nextButton) nextButton.classList.toggle('d-none', stepNum === totalSteps);
        if (submitButton) submitButton.classList.toggle('d-none', stepNum !== totalSteps);

        // Update Confirmation Summary details
        if (stepNum === totalSteps) {
            const eventInput = selectedEventInput();
            const typeInput = form.querySelector('[data-donation-type]:checked');

            if (summaryEvent) {
                const eventLabel = eventInput?.closest('label')?.querySelector('.fw-bold')?.textContent?.trim();
                summaryEvent.textContent = eventLabel || 'Not selected';
            }

            if (summaryType) {
                const typeLabel = typeInput?.closest('label')?.querySelector('.fw-bold')?.textContent?.trim();
                summaryType.textContent = typeLabel || 'Not selected';
            }

            if (summaryTime) {
                summaryTime.textContent = timeSlotSelect?.selectedOptions[0]?.textContent || 'Not selected';
            }
        }
    });

    // Helper functions for time conversions
    function buildTimeSlots(startTime, endTime) {
        const startMinutes = minutesFromTime(startTime);
        const endMinutes = minutesFromTime(endTime);

        if (startMinutes === null || endMinutes === null || startMinutes > endMinutes) {
            return [];
        }

        const slots = [];
        for (let minutes = startMinutes; minutes <= endMinutes; minutes += 30) {
            slots.push(timeFromMinutes(minutes));
        }
        return slots;
    }

    function minutesFromTime(value) {
        const match = value.match(/^(\d{2}):(\d{2})/);
        return match ? (parseInt(match[1], 10) * 60) + parseInt(match[2], 10) : null;
    }

    function timeFromMinutes(value) {
        const hours = Math.floor(value / 60);
        const minutes = value % 60;
        return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
    }

    function formatTime(value) {
        const [hours, minutes] = value.split(':').map(part => parseInt(part, 10));
        const date = new Date();
        date.setHours(hours, minutes, 0, 0);
        return date.toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
    }

    applyDonationType();
});
