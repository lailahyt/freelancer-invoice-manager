<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    /**
     * @return array<string, array{int, string}>
     */
    public static function formatCases(): array
    {
        return [
            'thousands' => [125000, '$1,250.00'],
            'zero' => [0, '$0.00'],
            'five cents' => [5, '$0.05'],
            'ninety nine cents' => [99, '$0.99'],
            'one dollar' => [100, '$1.00'],
            'just below 1,000' => [99999, '$999.99'],
            'exactly 1,000' => [100000, '$1,000.00'],
            'millions' => [123456789, '$1,234,567.89'],
            'negative' => [-1250, '-$12.50'],
        ];
    }

    #[DataProvider('formatCases')]
    public function test_it_formats_cents_as_dollars(int $cents, string $expected): void
    {
        $this->assertSame($expected, Money::format($cents));
    }

    /**
     * @return array<string, array{string, int}>
     */
    public static function validParseCases(): array
    {
        return [
            'two decimals' => ['1250.50', 125050],
            'no decimals' => ['1250', 125000],
            'one decimal' => ['12.5', 1250],
            'less than a dollar' => ['0.5', 50],
            'five cents' => ['0.05', 5],
            'zero' => ['0', 0],
            'zero with decimals' => ['0.00', 0],
            'surrounding spaces' => [' 40.00 ', 4000],
            'dollar sign and commas' => ['$1,250.00', 125000],
            'commas only' => ['1,250', 125000],
            'leading zeros' => ['007', 700],
        ];
    }

    #[DataProvider('validParseCases')]
    public function test_it_parses_dollar_text_into_cents(string $input, int $expected): void
    {
        $this->assertSame($expected, Money::parse($input));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidParseCases(): array
    {
        return [
            'empty' => [''],
            'only spaces' => ['   '],
            'letters' => ['abc'],
            'negative' => ['-5'],
            'plus sign' => ['+5'],
            'three decimals' => ['1.234'],
            'bad comma group' => ['1,25'],
            'comma group too long' => ['1,2500.00'],
            'double dot' => ['12..5'],
            'no digits before the dot' => ['.5'],
            'dot without decimals' => ['5.'],
            'scientific notation' => ['1e3'],
            'space inside' => ['1 250'],
            'dollar sign only' => ['$'],
            'two dots' => ['12.3.4'],
            'two dollar signs' => ['$$5'],
            'dollar sign at the end' => ['5$'],
            'too large' => ['9999999999999'],
        ];
    }

    #[DataProvider('invalidParseCases')]
    public function test_it_rejects_invalid_dollar_text(string $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::parse($input);
    }

    public function test_parse_and_format_work_together(): void
    {
        $this->assertSame('$1,250.50', Money::format(Money::parse('1250.50')));
    }
}
