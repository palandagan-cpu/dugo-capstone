import flatpickr from 'flatpickr';

/**
 * Initializes Flatpickr date and time pickers across the application
 */
export function initDatePickers() {
    // 1. Initialize Date Pickers
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        // Skip if flatpickr is already initialized
        if (input.classList.contains('flatpickr-input')) return;

        flatpickr(input, {
            disableMobile: true, // Force the custom themed popup on mobile devices as well
            dateFormat: "Y-m-d",
            altInput: true,
            altInputClass: "form-control flatpickr-date-input",
            altFormat: "F j, Y",
            allowInput: false
        });
    });

    // 2. Initialize Time Pickers
    const timeInputs = document.querySelectorAll('input[type="time"]');
    timeInputs.forEach(input => {
        if (input.classList.contains('flatpickr-input')) return;

        flatpickr(input, {
            enableTime: true,
            noCalendar: true,
            dateFormat: "H:i",
            altInput: true,
            altInputClass: "form-control flatpickr-time-input",
            altFormat: "h:i K",
            allowInput: false
        });
    });
}
