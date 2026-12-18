<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Small helper for showing decimal values (quantity, percent) without useless zeros.
 */
final class DecimalText
{
    /**
     * "10.00" -> "10", "2.50" -> "2.5", "8.25" -> "8.25", "100" -> "100".
     * Text only: no float is involved.
     */
    public static function trim(string $value): string
    {
        if (! str_contains($value, '.')) {
            return $value;
        }

        $trimmed = rtrim(rtrim($value, '0'), '.');

        return $trimmed === '' ? '0' : $trimmed;
    }
}
