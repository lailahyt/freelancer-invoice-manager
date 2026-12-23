/*
 * button-loading (docs/MOTION.md): a button that is busy shows a spinner and cannot be used again.
 *
 * - The width is locked first, so the button does not change size.
 * - The text ("Saving…") stays in the button for screen readers. With "reduce motion" it is
 *   shown instead of the spinner (see motion.css).
 * - Save buttons are restored by the page reload (or the validation error page).
 *   A "Download PDF" link does not leave the page, so it is restored after 2 seconds or on pageshow.
 */

import { cssDuration } from './css-duration';

const originals = new WeakMap();

export function startLoading(element) {
    if (originals.has(element)) {
        return;
    }

    // Read the size first, then write, so the layout is calculated only once.
    const width = element.getBoundingClientRect().width;
    const label = element.dataset.loadingLabel ?? 'Saving…';

    originals.set(element, element.innerHTML);

    element.style.minWidth = `${width}px`;
    element.classList.add('is-loading');
    element.setAttribute('aria-busy', 'true');
    element.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span><span class="btn-loading-label"></span>';
    element.querySelector('.btn-loading-label').textContent = label;
}

export function stopLoading(element) {
    if (!originals.has(element)) {
        return;
    }

    element.innerHTML = originals.get(element);
    originals.delete(element);

    element.style.minWidth = '';
    element.classList.remove('is-loading');
    element.removeAttribute('aria-busy');
    element.removeAttribute('aria-disabled');
}

// Download PDF: the link starts the download and the page stays, so the button has to come back by itself.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-loading-link]');

    if (!link) {
        return;
    }

    // A second click while it is busy does nothing.
    if (link.classList.contains('is-loading')) {
        event.preventDefault();
        return;
    }

    startLoading(link);
    link.setAttribute('aria-disabled', 'true');

    window.setTimeout(() => stopLoading(link), cssDuration('--motion-download-reset') ?? 2000);
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('.is-loading[data-loading-label]').forEach(stopLoading);
});
