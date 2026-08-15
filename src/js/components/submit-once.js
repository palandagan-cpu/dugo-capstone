export function initSubmitOnce() {
    document.addEventListener('submit', event => {
        const form = event.target;

        if (
            !(form instanceof HTMLFormElement)
            || form.dataset.submitLock === 'true'
        ) {
            return;
        }

        if (form.dataset.confirm === 'true' && form.dataset.confirmed !== 'true') {
            return;
        }

        if (! form.checkValidity()) {
            return;
        }

        const submitter = event.submitter instanceof HTMLButtonElement || event.submitter instanceof HTMLInputElement
            ? event.submitter
            : form.querySelector('button[type="submit"], input[type="submit"]');

        if (submitter === null) {
            return;
        }

        form.dataset.submitLock = 'true';
        submitter.disabled = true;

        if (submitter instanceof HTMLButtonElement && submitter.dataset.loadingText !== 'false') {
            const span = document.createElement('span');
            span.textContent = submitter.dataset.loadingText || 'Please wait...';

            const spinnerClass = submitter.dataset.loadingSpinner;
            if (spinnerClass) {
                const icon = document.createElement('i');
                icon.className = spinnerClass;
                span.appendChild(document.createTextNode(' '));
                span.appendChild(icon);
            }

            submitter.replaceChildren(span);
        }
    });
}
