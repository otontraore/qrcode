<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

use RuntimeException;

final class PngRenderer
{
    /**
     * @param  array{red: int, green: int, blue: int, hex: string}  $foreground
     * @param  array{red: int, green: int, blue: int, hex: string}  $background
     */
    public function render(NativeQrCode $qrCode, int $size, int $margin, array $foreground, array $background): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            throw new RuntimeException('The GD extension is required for PNG QR code rendering.');
        }

        $moduleCount = $qrCode->size();
        $canvasModules = $moduleCount + ($margin * 2);
        $scale = max(1, intdiv($size, $canvasModules));
        $imageSize = $canvasModules * $scale;
        $image = imagecreatetruecolor($imageSize, $imageSize);

        if ($image === false) {
            throw new RuntimeException('Unable to allocate PNG canvas for QR code rendering.');
        }

        $backgroundColor = imagecolorallocate($image, $background['red'], $background['green'], $background['blue']);
        $foregroundColor = imagecolorallocate($image, $foreground['red'], $foreground['green'], $foreground['blue']);

        imagefill($image, 0, 0, $backgroundColor);

        foreach ($qrCode->matrix()->rows() as $y => $row) {
            foreach ($row as $x => $dark) {
                if (! $dark) {
                    continue;
                }

                $left = ($x + $margin) * $scale;
                $top = ($y + $margin) * $scale;

                imagefilledrectangle(
                    $image,
                    $left,
                    $top,
                    $left + $scale - 1,
                    $top + $scale - 1,
                    $foregroundColor,
                );
            }
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
