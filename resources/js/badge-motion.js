/*
 * status-badge-updated: after Mark as paid / unpaid the server marks the badge with .is-updated
 * (flash value badge_updated). The CSS plays the animation once, and the class is removed after it
 * so the animation cannot repeat.
 */

document.querySelectorAll('.status-badge.is-updated').forEach((badge) => {
    badge.addEventListener('animationend', () => badge.classList.remove('is-updated'), { once: true });
});
