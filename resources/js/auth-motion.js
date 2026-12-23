/*
 * Login and register pages: the pause button of the illustration, and pausing while the tab is hidden.
 * The motion itself is CSS (motion.css). This file only switches two classes on the panel:
 *   .is-paused      the user pressed the pause button
 *   .is-tab-hidden  the browser tab is not visible, so nothing needs to move
 */

const panel = document.querySelector('.auth-panel');
const button = panel?.querySelector('[data-ill-pause]');

if (panel && button) {
    button.addEventListener('click', () => {
        const paused = button.getAttribute('aria-pressed') !== 'true';

        button.setAttribute('aria-pressed', String(paused));
        panel.classList.toggle('is-paused', paused);
    });

    document.addEventListener('visibilitychange', () => {
        panel.classList.toggle('is-tab-hidden', document.hidden);
    });

    panel.classList.toggle('is-tab-hidden', document.hidden);
}
