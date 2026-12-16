<?php

namespace Tests\Unit;

use App\Services\InvoiceCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceCalculatorTest extends TestCase
{
    private InvoiceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->calculator = new InvoiceCalculator();
    }

    /**
     * @return array<string, array{int|string, int, int}>
     */
    public static function lineTotalCases(): array
    {
        return [
            '1.5 x $40.00' => ['1.5', 4000, 6000],
            '0.33 x $10.00' => ['0.33', 1000, 330],
            '2.5 x $19.99 rounds half up' => ['2.5', 1999, 4998],
            'two decimals in quantity' => ['1.50', 4000, 6000],
            'integer quantity' => [3, 500, 1500],
            'half a cent rounds up' => ['0.5', 1, 1],
            'under half a cent rounds down' => ['0.01', 1, 0],
            'zero price' => ['2', 0, 0],
        ];
    }

    #[DataProvider('lineTotalCases')]
    public function test_it_calculates_a_line_total(int|string $quantity, int $unitPrice, int $expected): void
    {
        $this->assertSame($expected, $this->calculator->lineTotal($quantity, $unitPrice));
    }

    public function test_it_applies_discount_then_tax_on_the_discounted_value(): void
    {
        $result = $this->calculator->calculate(
            [['quantity' => '1', 'unit_price' => 10000]],
            '10',
            '8.25',
        );

        $this->assertSame(10000, $result['subtotal']);
        $this->assertSame(1000, $result['discount_amount']);
        $this->assertSame(743, $result['tax_amount']);
        $this->assertSame(9743, $result['total']);
    }

    /**
     * @return array<string, array{mixed, mixed}>
     */
    public static function emptyPercentCases(): array
    {
        return [
            'null' => [null, null],
            'empty strings' => ['', ''],
            'zero' => ['0', '0'],
            'zero with decimals' => ['0.00', '0.00'],
        ];
    }

    #[DataProvider('emptyPercentCases')]
    public function test_empty_discount_and_tax_leave_the_total_equal_to_the_subtotal(mixed $discount, mixed $tax): void
    {
        $result = $this->calculator->calculate(
            [['quantity' => '2', 'unit_price' => 2500]],
            $discount,
            $tax,
        );

        $this->assertSame(5000, $result['subtotal']);
        $this->assertSame(0, $result['discount_amount']);
        $this->assertSame(0, $result['tax_amount']);
        $this->assertSame(5000, $result['total']);
    }

    public function test_discount_and_tax_can_be_left_out(): void
    {
        $result = $this->calculator->calculate([['quantity' => '2', 'unit_price' => 2500]]);

        $this->assertSame(5000, $result['total']);
    }

    public function test_each_line_is_rounded_before_it_is_added_to_the_subtotal(): void
    {
        $result = $this->calculator->calculate([
            ['description' => 'Design', 'quantity' => '2.5', 'unit_price' => 1999],
            ['description' => 'Review', 'quantity' => '0.33', 'unit_price' => 1000],
        ]);

        $this->assertSame(4998, $result['items'][0]['line_total']);
        $this->assertSame(330, $result['items'][1]['line_total']);
        $this->assertSame(5328, $result['subtotal']);
    }

    public function test_items_keep_their_own_fields_and_get_a_line_total(): void
    {
        $result = $this->calculator->calculate([
            ['description' => 'Design', 'quantity' => '1', 'unit_price' => 1000],
        ]);

        $this->assertSame('Design', $result['items'][0]['description']);
        $this->assertSame(1000, $result['items'][0]['line_total']);
    }

    public function test_discount_and_tax_round_half_up(): void
    {
        // Discount: 10% of 1005 = 100.5 -> 101. After discount: 904.
        // Tax: 8.25% of 904 = 74.58 -> 75. Total: 979.
        $result = $this->calculator->calculate(
            [['quantity' => '1', 'unit_price' => 1005]],
            '10',
            '8.25',
        );

        $this->assertSame(101, $result['discount_amount']);
        $this->assertSame(75, $result['tax_amount']);
        $this->assertSame(979, $result['total']);
    }

    public function test_a_full_discount_gives_a_zero_total_and_zero_tax(): void
    {
        $result = $this->calculator->calculate(
            [['quantity' => '1', 'unit_price' => 12345]],
            '100',
            '8.25',
        );

        $this->assertSame(12345, $result['discount_amount']);
        $this->assertSame(0, $result['tax_amount']);
        $this->assertSame(0, $result['total']);
    }

    public function test_it_rejects_an_empty_item_list(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate([]);
    }

    /**
     * @return array<string, array{mixed, mixed}>
     */
    public static function invalidLineCases(): array
    {
        return [
            'zero quantity' => ['0', 1000],
            'negative quantity' => ['-1', 1000],
            'text quantity' => ['abc', 1000],
            'empty quantity' => ['', 1000],
            'three decimals in quantity' => ['1.234', 1000],
            'float quantity' => [1.5, 1000],
            'null quantity' => [null, 1000],
            'quantity too large' => ['1000000', 1000],
            'negative price' => ['1', -1],
            'price as text' => ['1', '10.00'],
            'price as float' => ['1', 10.5],
            'amount too large' => ['2', PHP_INT_MAX],
        ];
    }

    #[DataProvider('invalidLineCases')]
    public function test_it_rejects_an_invalid_line(mixed $quantity, mixed $unitPrice): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->lineTotal($quantity, $unitPrice);
    }

    /**
     * @return array<string, array{mixed, mixed}>
     */
    public static function invalidPercentCases(): array
    {
        return [
            'discount over 100' => ['100.01', null],
            'negative discount' => ['-1', null],
            'text discount' => ['abc', null],
            'three decimals in discount' => ['10.123', null],
            'float discount' => [10.5, null],
            'negative tax' => [null, '-5'],
            'text tax' => [null, 'abc'],
            'tax with three decimals' => [null, '8.255'],
            'tax too large' => [null, '1000'],
            'float tax' => [null, 8.25],
        ];
    }

    #[DataProvider('invalidPercentCases')]
    public function test_it_rejects_an_invalid_discount_or_tax(mixed $discount, mixed $tax): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculate(
            [['quantity' => '1', 'unit_price' => 100]],
            $discount,
            $tax,
        );
    }
}
