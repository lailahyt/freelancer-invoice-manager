<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Helpers for money stored as integer cents (USD 12.50 = 1250).
 * No floats are used anywhere, so there are no rounding surprises.
 */
final class Money
{
    /** Largest accepted number of dollar digits (keeps cents safely inside a 64-bit integer). */
    private const MAX_DOLLAR_DIGITS = 12;

    /**
     * Format cents as a dollar string, e.g. 125000 => "$1,250.00".
     */
    public static function format(int $cents): string
    {
        $negative = $cents < 0;
        $digits = str_pad(ltrim((string) $cents, '-'), 3, '0', STR_PAD_LEFT);

        $dollars = substr($digits, 0, -2);
        $remainder = substr($digits, -2);
        $dollars = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $dollars);

        return ($negative ? '-' : '') . '$' . $dollars . '.' . $remainder;
    }

    /**
     * Cents as plain decimal text for form fields, e.g. 125050 => "1250.50" (no symbol, no commas).
     */
    public static function toDecimalString(int $cents): string
    {
        if ($cents < 0) {
            throw new InvalidArgumentException('Negative amounts are not supported.');
        }

        return intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Parse dollar text into cents, e.g. "1250.50" => 125050.
     *
     * Accepted: "1250", "1250.5", "1250.50", "$1,250.00", "1,250".
     * Rejected (InvalidArgumentException): empty text, negatives, letters,
     * more than 2 decimals, badly placed commas, or absurdly large values.
     */
    public static function parse(string $input): int
    {
        $value = trim($input);

        if (! preg_match('/^\$?(\d{1,3}(?:,\d{3})+|\d+)(?:\.(\d{1,2}))?$/D', $value, $matches)) {
            throw new InvalidArgumentException('Invalid money amount.');
        }

        $dollars = ltrim(str_replace(',', '', $matches[1]), '0');

        if (strlen($dollars) > self::MAX_DOLLAR_DIGITS) {
            throw new InvalidArgumentException('Money amount is too large.');
        }

        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return ((int) $dollars) * 100 + (int) $fraction;
    }
}
