// Bootstrap's modal script. Importing it switches on the data-bs-toggle="modal" buttons.
import 'bootstrap/js/dist/modal';

// Service rows and live total preview of the invoice form.
import './invoice-form';

// Motion (docs/MOTION.md). Each file only does something on the pages that have its markup.
import './alerts';
import './auth-motion';
import './badge-motion';
import './dashboard-motion';
import { startLoading, stopLoading } from './button-loading';

// Disable the submit buttons of a form once it is sent, so a double click cannot
// submit it twice. Opt in with the data-prevent-double-submit attribute on the form.
// A button with data-loading-label also shows its loading state.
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
        // The width is read before the button is disabled.
        if (button.hasAttribute('data-loading-label')) {
            startLoading(button);
        }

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
            stopLoading(button);
            button.disabled = false;
        });
});
