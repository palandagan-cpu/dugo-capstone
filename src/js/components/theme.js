import * as bootstrap from 'bootstrap';
import { initCustomSelects } from './select';
import { initDatePickers } from './datepicker';
import { initChatbot } from './chatbot/index';
import { initConfirmations } from './confirmations';
import { initPasswordToggles } from './password-toggle';
import { initSubmitOnce } from './submit-once';

window.bootstrap = bootstrap;

export function initComponents() {
    initValidation();
    initPasswordToggles();
    initCustomSelects();
    initDatePickers();
    initChatbot();
    initToasts();
    initConfirmations();
    initSubmitOnce();
}

function initValidation() {
    const forms = document.querySelectorAll('.needs-validation');

    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }

            form.classList.add('was-validated');
        }, false);
    });
}

function initToasts() {
    const toastElList = document.querySelectorAll('.toast');
    const toastList = [...toastElList].map(toastEl => new bootstrap.Toast(toastEl));
    toastList.forEach(toast => toast.show());
}
