<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Size of the logo on the PDF. DomPDF does not apply max-height to images,
 * so the size is worked out here and written on the image.
 */
final class LogoSize
{
    /**
     * Scales a picture down to fit inside the box, keeping its shape.
     * A picture that already fits is not made bigger. The result is at least 1 x 1.
     *
     * @return array{0: int, 1: int} width and height in pixels
     */
    public static function fit(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        if ($width < 1 || $height < 1) {
            return [1, 1];
        }

        $scale = min(1.0, $maxWidth / $width, $maxHeight / $height);

        return [
            max(1, (int) round($width * $scale)),
            max(1, (int) round($height * $scale)),
        ];
    }
}
