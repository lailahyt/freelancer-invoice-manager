<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/**
 * Calculates invoice amounts with integer math only (no floats).
 *
 * Order: line totals -> subtotal -> discount (%) -> tax (%) on the discounted value -> total.
 * Every line, the discount, and the tax are rounded half up to whole cents.
 *
 * Quantities and percentages may be given as int or numeric string with at
 * most 2 decimals (matching the decimal(8,2) / decimal(5,2) database columns).
 * Floats are rejected on purpose, because they cannot be trusted for money.
 */
final class InvoiceCalculator
{
    private const MAX_QUANTITY_INTEGER_DIGITS = 6;   // decimal(8,2)
    private const MAX_PERCENT_INTEGER_DIGITS = 3;    // decimal(5,2)
    private const MAX_DISCOUNT_BASIS_POINTS = 10000; // 100.00%

    /**
     * @param  array<int|string, array{quantity: int|string, unit_price: int}>  $items  unit_price is in cents
     * @param  int|string|null  $discountPercent  e.g. "10" or "7.5"; null or "" means 0
     * @param  int|string|null  $taxPercent  e.g. "8.25"; null or "" means 0
     * @return array{
     *     items: array<int|string, array<string, mixed>>,
     *     subtotal: int,
     *     discount_amount: int,
     *     tax_amount: int,
     *     total: int
     * } all amounts in cents; each item keeps its original keys plus line_total
     */
    public function calculate(array $items, mixed $discountPercent = null, mixed $taxPercent = null): array
    {
        if ($items === []) {
            throw new InvalidArgumentException('At least one item is required.');
        }

        $lines = [];
        $subtotal = 0;

        foreach ($items as $key => $item) {
            if (! is_array($item) || ! array_key_exists('quantity', $item) || ! array_key_exists('unit_price', $item)) {
                throw new InvalidArgumentException('Each item needs a quantity and a unit_price.');
            }

            $lineTotal = $this->lineTotal($item['quantity'], $item['unit_price']);
            $subtotal = $this->add($subtotal, $lineTotal);
            $lines[$key] = array_merge($item, ['line_total' => $lineTotal]);
        }

        $discountBasisPoints = $this->percentToBasisPoints($discountPercent, 'Discount percent');
        if ($discountBasisPoints > self::MAX_DISCOUNT_BASIS_POINTS) {
            throw new InvalidArgumentException('Discount percent cannot be more than 100.');
        }
        $taxBasisPoints = $this->percentToBasisPoints($taxPercent, 'Tax percent');

        $discountAmount = $this->percentOf($subtotal, $discountBasisPoints);
        $afterDiscount = $subtotal - $discountAmount;
        $taxAmount = $this->percentOf($afterDiscount, $taxBasisPoints);

        return [
            'items' => $lines,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total' => $this->add($afterDiscount, $taxAmount),
        ];
    }

    /**
     * Total of one line in cents: quantity x unit price, rounded half up.
     *
     * @param  int|string  $quantity  must be greater than 0
     * @param  int  $unitPrice  cents, 0 or more
     */
    public function lineTotal(mixed $quantity, mixed $unitPrice): int
    {
        $quantityHundredths = $this->toHundredths($quantity, 'Quantity', self::MAX_QUANTITY_INTEGER_DIGITS);

        if ($quantityHundredths <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than 0.');
        }

        if (! is_int($unitPrice) || $unitPrice < 0) {
            throw new InvalidArgumentException('Unit price must be a whole number of cents, 0 or more.');
        }

        if ($unitPrice > intdiv(PHP_INT_MAX, $quantityHundredths)) {
            throw new InvalidArgumentException('Line amount is too large.');
        }

        return $this->divideRoundHalfUp($quantityHundredths * $unitPrice, 100);
    }

    /**
     * Converts "8.25" to 825 (basis points). Null and "" count as 0.
     */
    private function percentToBasisPoints(mixed $percent, string $label): int
    {
        if ($percent === null || $percent === '') {
            return 0;
        }

        return $this->toHundredths($percent, $label, self::MAX_PERCENT_INTEGER_DIGITS);
    }

    /**
     * Converts a non-negative decimal (int or string, max 2 decimals) to hundredths: "1.5" => 150.
     */
    private function toHundredths(mixed $value, string $label, int $maxIntegerDigits): int
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("{$label} must be given as an integer or a numeric string.");
        }

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', trim($value), $matches)) {
            throw new InvalidArgumentException("{$label} must be a non-negative number with at most 2 decimals.");
        }

        if (strlen(ltrim($matches[1], '0')) > $maxIntegerDigits) {
            throw new InvalidArgumentException("{$label} is too large.");
        }

        return ((int) $matches[1]) * 100 + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    /**
     * Percentage of an amount, rounded half up. $basisPoints is hundredths of a percent (825 = 8.25%).
     */
    private function percentOf(int $amount, int $basisPoints): int
    {
        if ($amount === 0 || $basisPoints === 0) {
            return 0;
        }

        if ($amount > intdiv(PHP_INT_MAX, $basisPoints)) {
            throw new InvalidArgumentException('Amount is too large.');
        }

        return $this->divideRoundHalfUp($amount * $basisPoints, 10000);
    }

    private function divideRoundHalfUp(int $numerator, int $denominator): int
    {
        $quotient = intdiv($numerator, $denominator);
        $remainder = $numerator % $denominator;

        return $remainder * 2 >= $denominator ? $quotient + 1 : $quotient;
    }

    private function add(int $a, int $b): int
    {
        if ($a > PHP_INT_MAX - $b) {
            throw new InvalidArgumentException('Amount is too large.');
        }

        return $a + $b;
    }
}
