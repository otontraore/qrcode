<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class SvgRenderer
{
    /**
     * @param  array{red: int, green: int, blue: int, hex: string}  $foreground
     * @param  array{red: int, green: int, blue: int, hex: string}  $background
     */
    public function render(NativeQrCode $qrCode, int $size, int $margin, array $foreground, array $background): string
    {
        $moduleCount = $qrCode->size();
        $canvasSize = $moduleCount + ($margin * 2);
        $path = '';

        foreach ($qrCode->matrix()->rows() as $y => $row) {
            foreach ($row as $x => $dark) {
                if (! $dark) {
                    continue;
                }

                $path .= 'M'.($x + $margin).' '.($y + $margin).'h1v1h-1z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$canvasSize.' '.$canvasSize.'" shape-rendering="crispEdges">'
            .'<rect width="'.$canvasSize.'" height="'.$canvasSize.'" fill="'.$background['hex'].'"/>'
            .'<path d="'.$path.'" fill="'.$foreground['hex'].'"/>'
            .'</svg>';
    }
}
