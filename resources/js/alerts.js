/*
 * alert-toast (docs/MOTION.md). The toast slides in with CSS (motion.css). This file:
 * - keeps one toast on the screen (the newest),
 * - closes a success toast after --motion-toast-visible (4s); an error toast stays,
 * - pauses the timer while the pointer or the keyboard focus is on the toast,
 * - fades the toast out before it is removed.
 */

import { cssDuration } from './css-duration';

function dismiss(alert) {
    if (alert.classList.contains('is-leaving')) {
        return;
    }

    alert.classList.add('is-leaving');

    let removed = false;
    const remove = () => {
        if (!removed) {
            removed = true;
            alert.remove();
        }
    };

    alert.addEventListener('animationend', remove);
    // Safety net in case no animation runs.
    window.setTimeout(remove, (cssDuration('--motion-fast') ?? 150) + 100);
}

// Only one toast at a time: the newest one stays.
const alerts = [...document.querySelectorAll('[data-alert]')];
alerts.slice(0, -1).forEach((alert) => alert.remove());

document.querySelectorAll('[data-alert-auto-dismiss]').forEach((alert) => {
    const visibleFor = cssDuration('--motion-toast-visible');

    if (visibleFor === null) {
        return;
    }

    let timer = null;

    const start = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => dismiss(alert), visibleFor);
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
        dismiss(closeButton.closest('[data-alert]'));
    }
});
