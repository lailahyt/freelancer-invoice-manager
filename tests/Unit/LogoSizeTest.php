<?php

namespace Tests\Unit;

use App\Support\LogoSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LogoSizeTest extends TestCase
{
    /**
     * @return array<string, array{0: int, 1: int, 2: array{0: int, 1: int}}>
     */
    public static function pictures(): array
    {
        return [
            'wide picture is limited by the width' => [1800, 200, [180, 20]],
            'tall picture is limited by the height' => [100, 1000, [7, 72]],
            'both limits, the height wins' => [1200, 600, [144, 72]],
            'both limits, the width wins' => [600, 100, [180, 30]],
            'already fits' => [60, 30, [60, 30]],
            'exactly the box' => [180, 72, [180, 72]],
            'very thin picture keeps at least one pixel' => [10000, 1, [180, 1]],
        ];
    }

    /**
     * @param  array{0: int, 1: int}  $expected
     */
    #[DataProvider('pictures')]
    public function test_a_picture_is_scaled_down_to_fit_the_box(int $width, int $height, array $expected): void
    {
        $this->assertSame($expected, LogoSize::fit($width, $height, 180, 72));
    }

    public function test_a_picture_without_a_size_gives_one_by_one(): void
    {
        $this->assertSame([1, 1], LogoSize::fit(0, 0, 180, 72));
    }
}
