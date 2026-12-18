// Bootstrap's modal script. Importing it switches on the data-bs-toggle="modal" buttons.
import 'bootstrap/js/dist/modal';

// Service rows and live total preview of the invoice form.
import './invoice-form';

// Disable the submit buttons of a form once it is sent, so a double click cannot
// submit it twice. Opt in with the data-prevent-double-submit attribute on the form.
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-prevent-double-submit')) {
        return;
    }

    // Another handler cancelled the submit, so the form is not being sent.
    if (event.defaultPrevented) {
        return;
    }

    form.querySelectorAll('button[type="submit"]').forEach((button) => {
        button.disabled = true;
    });
});

// Coming back with the browser's back button can show the page from cache with
// disabled buttons. Enable them again.
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) {
        return;
    }

    document
        .querySelectorAll('form[data-prevent-double-submit] button[type="submit"]')
        .forEach((button) => {
            button.disabled = false;
        });
});

// Flash alerts. A success alert (data-alert-auto-dismiss) disappears by itself after
// the time set in --motion-toast-visible. The timer pauses while the pointer or the
// keyboard focus is on the alert. An error alert stays until the user closes it.
document.querySelectorAll('[data-alert-auto-dismiss]').forEach((alert) => {
    const visibleFor = parseFloat(
        getComputedStyle(document.documentElement).getPropertyValue('--motion-toast-visible'),
    );

    if (Number.isNaN(visibleFor)) {
        return;
    }

    let timer = null;

    const start = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => alert.remove(), visibleFor);
    };

    const pause = () => window.clearTimeout(timer);

    alert.addEventListener('mouseenter', pause);
    alert.addEventListener('focusin', pause);
    alert.addEventListener('mouseleave', start);
    alert.addEventListener('focusout', start);

    start();
});

document.addEventListener('click', (event) => {
    const closeButton = event.target.closest('[data-alert-close]');

    if (closeButton) {
        closeButton.closest('[data-alert]')?.remove();
    }
});