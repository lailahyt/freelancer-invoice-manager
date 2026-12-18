<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A plain non-negative number with at most 2 decimals, checked with string math only:
 * "12", "12.5" and "12.50" are fine. "-1", "1e3", "1,000", "1.234" and " 5" are not.
 * Used for quantity, unit price (dollars) and percentages. Limits are in hundredths
 * (so 100000.00 is 10000000), which are cents for money.
 */
final class DecimalAmount implements ValidationRule
{
    public function __construct(
        private readonly int $minHundredths,
        private readonly int $maxHundredths,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            $fail('The :attribute must be a number.');

            return;
        }

        if (str_starts_with($value, '-')) {
            $fail('The :attribute cannot be negative.');

            return;
        }

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $value, $matches)) {
            $fail('The :attribute must be a number with at most 2 decimals.');

            return;
        }

        $integerPart = ltrim($matches[1], '0');

        // Far above any limit: stop before the digits could overflow an integer.
        $hundredths = strlen($integerPart) > 12
            ? PHP_INT_MAX
            : ((int) $integerPart) * 100 + (int) str_pad($matches[2] ?? '', 2, '0');

        if ($hundredths < $this->minHundredths) {
            $fail($this->minHundredths === 1
                ? 'The :attribute must be greater than 0.'
                : 'The :attribute must be at least ' . $this->label($this->minHundredths) . '.');

            return;
        }

        if ($hundredths > $this->maxHundredths) {
            $fail('The :attribute may not be greater than ' . $this->label($this->maxHundredths) . '.');
        }
    }

    /**
     * 100000000 => "1,000,000", 10050 => "100.50"
     */
    private function label(int $hundredths): string
    {
        $text = number_format(intdiv($hundredths, 100));

        return $hundredths % 100 === 0
            ? $text
            : $text . '.' . str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }
}
