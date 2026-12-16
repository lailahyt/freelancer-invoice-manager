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