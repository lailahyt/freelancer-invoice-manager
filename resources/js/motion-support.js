/**
 * True when the user asked the system for less motion
 * (Windows: Settings > Accessibility > Visual effects > Animation effects).
 */
export function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}
