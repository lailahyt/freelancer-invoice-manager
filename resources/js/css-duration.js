/**
 * Reads a motion token (for example --motion-toast-visible) and returns it in milliseconds,
 * or null when the token is missing or not a time.
 *
 * The browser returns the token as it is written in the built CSS, and the build tool
 * shortens times: 4000ms becomes "4s" and 150ms becomes "0.15s". So the unit must be read,
 * not just the number.
 */
export function cssDuration(name) {
    const raw = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
    const match = /^(\d*\.?\d+)(ms|s)$/.exec(raw);

    if (match === null) {
        return null;
    }

    const value = Number.parseFloat(match[1]);

    return Math.round(match[2] === 's' ? value * 1000 : value);
}