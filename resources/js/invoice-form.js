/*
 * Invoice form: add and remove service rows, and a live preview of the totals.
 *
 * The preview is only a convenience. The server calculates every amount again when
 * the invoice is saved and ignores anything the browser calculated.
 *
 * Money uses BigInt hundredths (cents), never floats, with the same rounding as
 * App\Services\InvoiceCalculator: half up on every line, on the discount and on the tax.
 */

const DECIMAL_PATTERN = /^(\d+)(?:\.(\d{1,2}))?$/;
const MAX_INTEGER_DIGITS = 12;

/**
 * "12.5" -> 1250n (hundredths). Returns null when the text is not a number with
 * at most 2 decimals.
 */
export function parseHundredths(text) {
    const match = DECIMAL_PATTERN.exec(String(text ?? '').trim());

    if (match === null || match[1].replace(/^0+/, '').length > MAX_INTEGER_DIGITS) {
        return null;
    }

    return BigInt(match[1]) * 100n + BigInt((match[2] ?? '').padEnd(2, '0') || '0');
}

export function divideRoundHalfUp(numerator, denominator) {
    const quotient = numerator / denominator;
    const remainder = numerator % denominator;

    return remainder * 2n >= denominator ? quotient + 1n : quotient;
}

/**
 * @param {Array<{quantity: string, unitPrice: string}>} items unit price in dollars, as typed
 * @param {string} discountText percent, empty means 0
 * @param {string} taxText percent, empty means 0
 * @returns {{lines: Array<bigint|null>, subtotal: bigint, discount: bigint, tax: bigint, total: bigint}} cents
 */
export function calculate(items, discountText, taxText) {
    const lines = items.map((item) => {
        const quantity = parseHundredths(item.quantity);
        const unitPrice = parseHundredths(item.unitPrice);

        // A row that is empty or not valid yet counts as nothing in the preview.
        if (quantity === null || unitPrice === null || quantity === 0n) {
            return null;
        }

        // Dollars in hundredths are cents.
        return divideRoundHalfUp(quantity * unitPrice, 100n);
    });

    const subtotal = lines.reduce((sum, line) => sum + (line ?? 0n), 0n);

    const discountPoints = percentToBasisPoints(discountText, 10000n);
    const taxPoints = percentToBasisPoints(taxText, 10000n);

    const discount = divideRoundHalfUp(subtotal * discountPoints, 10000n);
    const afterDiscount = subtotal - discount;
    const tax = divideRoundHalfUp(afterDiscount * taxPoints, 10000n);

    return { lines, subtotal, discount, tax, total: afterDiscount + tax };
}

/**
 * Empty or invalid text counts as 0. A value above the maximum is capped.
 */
function percentToBasisPoints(text, max) {
    const points = String(text ?? '').trim() === '' ? 0n : parseHundredths(text);

    if (points === null) {
        return 0n;
    }

    return points > max ? max : points;
}

/**
 * 125050n -> "$1,250.50"
 */
export function formatMoney(cents) {
    const dollars = (cents / 100n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    const rest = (cents % 100n).toString().padStart(2, '0');

    return `$${dollars}.${rest}`;
}

/* ---------- Page wiring ---------- */

function initInvoiceForm(form) {
    const list = form.querySelector('[data-items-list]');
    const template = form.querySelector('[data-item-template]');
    const addButton = form.querySelector('[data-add-item]');

    if (!list || !template || !addButton) {
        return;
    }

    const maxItems = Number.parseInt(form.dataset.maxItems ?? '50', 10);
    const discountInput = form.elements.namedItem('discount_percent');
    const taxInput = form.elements.namedItem('tax_percent');

    // The next free row number. Rows already on the page use 0..n-1.
    let nextIndex = list.querySelectorAll('[data-item-row]').length;

    // Rows that are not on their way out.
    const activeRows = () => [...list.querySelectorAll('[data-item-row]:not(.is-leaving)')];

    const setText = (name, text) => {
        form.querySelectorAll(`[data-summary="${name}"]`).forEach((element) => {
            element.textContent = text;
        });
    };

    const percentText = (input) => {
        const value = input ? input.value.trim() : '';
        return value === '' ? '0' : value;
    };

    function refresh() {
        const rows = activeRows();

        const result = calculate(
            rows.map((row) => ({
                quantity: row.querySelector('[data-item-quantity]').value,
                unitPrice: row.querySelector('[data-item-unit-price]').value,
            })),
            discountInput ? discountInput.value : '',
            taxInput ? taxInput.value : '',
        );

        rows.forEach((row, position) => {
            const line = result.lines[position];
            row.querySelector('[data-item-total]').textContent = formatMoney(line ?? 0n);
        });

        setText('subtotal', formatMoney(result.subtotal));
        setText('discount', formatMoney(result.discount));
        setText('tax', formatMoney(result.tax));
        setText('total', formatMoney(result.total));
        setText('discount-percent', percentText(discountInput));
        setText('tax-percent', percentText(taxInput));

        // At least one row stays. Adding stops at the maximum.
        const removable = rows.length > 1;
        rows.forEach((row) => {
            row.querySelector('[data-remove-item]').disabled = !removable;
        });
        addButton.disabled = rows.length >= maxItems;
    }

    // Read how long the animation lasts from the motion token, so CSS stays the only place for it.
    const durationOf = (name) => {
        const value = Number.parseFloat(getComputedStyle(document.documentElement).getPropertyValue(name));
        return Number.isNaN(value) ? 0 : value;
    };

    function addRow() {
        if (activeRows().length >= maxItems) {
            return;
        }

        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
        nextIndex += 1;

        const holder = document.createElement('div');
        holder.innerHTML = html.trim();
        const row = holder.firstElementChild;

        row.classList.add('is-entering');
        list.append(row);

        // Read the layout once so the closed state is painted, then open the row.
        row.getBoundingClientRect();
        row.classList.remove('is-entering');

        refresh();
        row.querySelector('input').focus();
    }

    function removeRow(row) {
        const rows = activeRows();

        if (rows.length <= 1 || row.classList.contains('is-leaving')) {
            return;
        }

        // Focus moves to the next row, or the one before when the last row is removed.
        const position = rows.indexOf(row);
        const neighbour = rows[position + 1] ?? rows[position - 1];

        row.classList.add('is-leaving');
        // Ignore more clicks on this row while it closes.
        row.querySelectorAll('button').forEach((button) => {
            button.disabled = true;
        });

        let done = false;
        const finish = () => {
            if (done) {
                return;
            }
            done = true;
            row.remove();
            refresh();
        };

        row.addEventListener('transitionend', (event) => {
            if (event.target === row) {
                finish();
            }
        });
        // Safety net in case no transition runs (for example reduced motion).
        window.setTimeout(finish, durationOf('--motion-fast') + 100);

        refresh();
        neighbour?.querySelector('input')?.focus();
    }

    addButton.addEventListener('click', addRow);

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-item]');

        if (button && !button.disabled) {
            removeRow(button.closest('[data-item-row]'));
        }
    });

    form.addEventListener('input', refresh);

    // The browser can restore typed values when the page is shown again.
    window.addEventListener('pageshow', refresh);

    refresh();
}

// The guard lets the calculation functions above be imported outside a browser (tests).
if (typeof document !== 'undefined') {
    document.querySelectorAll('form[data-invoice-form]').forEach(initInvoiceForm);
}