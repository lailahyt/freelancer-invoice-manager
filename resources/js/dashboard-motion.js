/*
 * stat-count-up (docs/MOTION.md): the three amounts on the dashboard count up from 0, once per browser session.
 *
 * The script in dashboard.blade.php decides whether this is the first visit and sets
 * the class "dashboard-first" on <html>. The page always contains the final amounts as text,
 * so without this script, or with "reduce motion", the final amounts are simply there.
 *
 * The numbers are cents (data-value). One requestAnimationFrame loop moves all three.
 */

import { cssDuration } from './css-duration';
import { formatMoney } from './invoice-form';
import { prefersReducedMotion } from './motion-support';

/** Reads cubic-bezier(x1, y1, x2, y2) from a token. Returns a function t -> eased t. */
function easingFromToken(name) {
    const raw = getComputedStyle(document.documentElement).getPropertyValue(name);
    const match = /cubic-bezier\(\s*([\d.-]+)\s*,\s*([\d.-]+)\s*,\s*([\d.-]+)\s*,\s*([\d.-]+)\s*\)/.exec(raw);

    if (match === null) {
        return (t) => 1 - (1 - t) ** 3;
    }

    const [x1, y1, x2, y2] = match.slice(1).map(Number);
    const axis = (a, b, t) => 3 * a * (1 - t) ** 2 * t + 3 * b * (1 - t) * t ** 2 + t ** 3;

    return (progress) => {
        // Find the curve position whose x equals the progress, then read its y.
        let low = 0;
        let high = 1;

        for (let i = 0; i < 20; i += 1) {
            const mid = (low + high) / 2;

            if (axis(x1, x2, mid) < progress) {
                low = mid;
            } else {
                high = mid;
            }
        }

        return axis(y1, y2, (low + high) / 2);
    };
}

function countUp() {
    if (!document.documentElement.classList.contains('dashboard-first') || prefersReducedMotion()) {
        return;
    }

    const duration = cssDuration('--motion-count-up');
    const targets = [...document.querySelectorAll('.stat-value[data-value]')]
        .map((element) => ({
            element,
            finalText: element.textContent,
            cents: Number.parseInt(element.dataset.value, 10),
        }))
        .filter((target) => Number.isSafeInteger(target.cents) && target.cents > 0);

    if (duration === null || targets.length === 0) {
        return;
    }

    const ease = easingFromToken('--ease-enter');

    // The final value stays available for assistive technology while the digits change.
    targets.forEach((target) => target.element.setAttribute('aria-label', target.finalText));

    const startedAt = performance.now();

    const frame = (now) => {
        const progress = Math.min((now - startedAt) / duration, 1);

        if (progress >= 1) {
            targets.forEach((target) => {
                target.element.textContent = target.finalText;
            });
            return;
        }

        const eased = ease(progress);

        targets.forEach((target) => {
            target.element.textContent = formatMoney(BigInt(Math.round(target.cents * eased)));
        });

        window.requestAnimationFrame(frame);
    };

    // Start from 0 right away, so the final amount does not flash before the count begins.
    targets.forEach((target) => {
        target.element.textContent = formatMoney(0n);
    });

    window.requestAnimationFrame(frame);
}

if (document.querySelector('.dashboard-stats')) {
    countUp();
}
