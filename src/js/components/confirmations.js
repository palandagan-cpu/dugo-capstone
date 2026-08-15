/**
 * SweetAlert confirmation dialogs for delete/action forms.
 */

function preserveSubmitter(form, submitter) {
    if (! submitter || ! submitter.name) {
        return;
    }

    let hidden = form.querySelector('input[data-preserved-submitter="' + submitter.name + '"]');

    if (! hidden) {
        hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.dataset.preservedSubmitter = submitter.name;
        form.appendChild(hidden);
    }

    hidden.value = submitter.value;
}

export function initConfirmations() {
    document.addEventListener('submit', event => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || form.dataset.confirm !== 'true' || form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();

        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const title = submitter?.dataset.confirmTitle || form.dataset.confirmTitle || 'Confirm action';
        const text = submitter?.dataset.confirmText || form.dataset.confirmText || 'This action will be applied immediately.';
        const icon = submitter?.dataset.confirmIcon || form.dataset.confirmIcon || 'question';
        const confirmButtonText = submitter?.dataset.confirmButton || form.dataset.confirmButton || 'Continue';

        if (typeof Swal === 'undefined') {
            form.dataset.confirmed = 'true';
            preserveSubmitter(form, submitter);

            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
                return;
            }

            form.submit();
            return;
        }

        Swal.fire({
            title,
            text,
            icon,
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancel',
            customClass: {
                popup: 'rounded-4 shadow-sm border',
                confirmButton: 'btn btn-danger px-4 fw-bold me-2',
                cancelButton: 'btn btn-outline-secondary px-4 fw-semibold',
            },
            buttonsStyling: false,
        }).then(result => {
            if (! result.isConfirmed) {
                return;
            }

            form.dataset.confirmed = 'true';
            preserveSubmitter(form, submitter);

            if (submitter && typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter);
                return;
            }

            form.submit();
        });
    });
}
