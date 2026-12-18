<?php

namespace Tests\Unit;

use App\Support\DecimalText;
use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyDecimalStringTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: string}>
     */
    public static function amounts(): array
    {
        return [
            'zero' => [0, '0.00'],
            'five cents' => [5, '0.05'],
            'ten cents' => [10, '0.10'],
            'one dollar' => [100, '1.00'],
            'with cents' => [125050, '1250.50'],
            'maximum price' => [100000000, '1000000.00'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_cents_become_a_plain_decimal_string(int $cents, string $expected): void
    {
        $this->assertSame($expected, Money::toDecimalString($cents));
    }

    /**
     * Same amounts, only the cents (the test does not need the text).
     *
     * @return array<string, array{0: int}>
     */
    public static function cents(): array
    {
        return array_map(fn(array $row): array => [$row[0]], self::amounts());
    }

    #[DataProvider('cents')]
    public function test_the_string_can_be_parsed_back_to_the_same_cents(int $cents): void
    {
        $this->assertSame($cents, Money::parse(Money::toDecimalString($cents)));
    }

    public function test_negative_cents_are_not_supported(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::toDecimalString(-1);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function decimals(): array
    {
        return [
            'two zeros' => ['10.00', '10'],
            'one trailing zero' => ['2.50', '2.5'],
            'keeps real decimals' => ['8.25', '8.25'],
            'zero' => ['0.00', '0'],
            'hundred' => ['100.00', '100'],
            'no decimals' => ['100', '100'],
            'already trimmed' => ['7.5', '7.5'],
        ];
    }

    #[DataProvider('decimals')]
    public function test_decimal_text_drops_useless_zeros(string $input, string $expected): void
    {
        $this->assertSame($expected, DecimalText::trim($input));
    }
}
