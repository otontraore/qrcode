<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

use InvalidArgumentException;

final class MatrixBuilder
{
    private const TYPE_INFO_COORDINATES = [
        [8, 0],
        [8, 1],
        [8, 2],
        [8, 3],
        [8, 4],
        [8, 5],
        [8, 7],
        [8, 8],
        [7, 8],
        [5, 8],
        [4, 8],
        [3, 8],
        [2, 8],
        [1, 8],
        [0, 8],
    ];

    public function build(EncodedQrData $encoded): NativeQrCode
    {
        $baseMatrix = $this->createFunctionMatrix($encoded->version());
        $bestMask = 0;
        $bestScore = PHP_INT_MAX;
        $bestMatrix = null;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $baseMatrix->copy();
            $this->drawCodewords($candidate, $encoded->bits(), $mask);
            $this->drawFormatBits($candidate, $encoded->errorCorrectionLevel(), $mask);
            $this->drawVersionBits($candidate, $encoded->version());

            $score = MaskPenalty::score($candidate);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        if (! $bestMatrix instanceof Matrix) {
            throw new InvalidArgumentException('Unable to build QR matrix.');
        }

        return new NativeQrCode($bestMatrix, $encoded->version(), $bestMask, $encoded->errorCorrectionLevel());
    }

    private function createFunctionMatrix(int $version): Matrix
    {
        $size = VersionData::sizeForVersion($version);
        $matrix = new Matrix($size);

        $this->drawFinderPattern($matrix, 3, 3);
        $this->drawFinderPattern($matrix, $size - 4, 3);
        $this->drawFinderPattern($matrix, 3, $size - 4);
        $this->drawAlignmentPatterns($matrix, $version);
        $this->drawTimingPatterns($matrix);
        $this->drawFormatReservations($matrix);
        $this->drawVersionReservations($matrix, $version);
        $matrix->setFunctionModule(8, $size - 8, true);

        return $matrix;
    }

    private function drawFinderPattern(Matrix $matrix, int $centerX, int $centerY): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $centerX + $dx;
                $y = $centerY + $dy;

                if ($x < 0 || $x >= $matrix->size() || $y < 0 || $y >= $matrix->size()) {
                    continue;
                }

                $distance = max(abs($dx), abs($dy));
                $matrix->setFunctionModule($x, $y, $distance !== 2 && $distance !== 4);
            }
        }
    }

    private function drawAlignmentPatterns(Matrix $matrix, int $version): void
    {
        $centers = VersionData::alignmentCenters($version);
        $count = count($centers);

        for ($row = 0; $row < $count; $row++) {
            for ($column = 0; $column < $count; $column++) {
                $x = $centers[$column];
                $y = $centers[$row];

                if ($matrix->isFunction($x, $y)) {
                    continue;
                }

                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $distance = max(abs($dx), abs($dy));
                        $matrix->setFunctionModule($x + $dx, $y + $dy, $distance !== 1);
                    }
                }
            }
        }
    }

    private function drawTimingPatterns(Matrix $matrix): void
    {
        for ($index = 8; $index < $matrix->size() - 8; $index++) {
            $dark = $index % 2 === 0;
            $matrix->setFunctionModule(6, $index, $dark);
            $matrix->setFunctionModule($index, 6, $dark);
        }
    }

    private function drawFormatReservations(Matrix $matrix): void
    {
        $size = $matrix->size();

        for ($index = 0; $index <= 8; $index++) {
            if ($index !== 6) {
                $matrix->setFunctionModule(8, $index, false);
                $matrix->setFunctionModule($index, 8, false);
            }
        }

        for ($index = 0; $index < 8; $index++) {
            $matrix->setFunctionModule($size - 1 - $index, 8, false);
        }

        for ($index = 0; $index < 7; $index++) {
            $matrix->setFunctionModule(8, $size - 1 - $index, false);
        }
    }

    private function drawVersionReservations(Matrix $matrix, int $version): void
    {
        if ($version < 7) {
            return;
        }

        $size = $matrix->size();

        for ($index = 0; $index < 18; $index++) {
            $a = $size - 11 + ($index % 3);
            $b = intdiv($index, 3);
            $matrix->setFunctionModule($a, $b, false);
            $matrix->setFunctionModule($b, $a, false);
        }
    }

    /**
     * @param  list<int>  $bits
     */
    private function drawCodewords(Matrix $matrix, array $bits, int $maskPattern): void
    {
        $size = $matrix->size();
        $bitIndex = 0;
        $bitCount = count($bits);

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right--;
            }

            for ($vert = 0; $vert < $size; $vert++) {
                $y = ((($right + 1) & 2) === 0) ? ($size - 1 - $vert) : $vert;

                for ($columnOffset = 0; $columnOffset < 2; $columnOffset++) {
                    $x = $right - $columnOffset;

                    if ($matrix->isFunction($x, $y)) {
                        continue;
                    }

                    $dark = $bitIndex < $bitCount && $bits[$bitIndex] === 1;
                    if (MaskPenalty::maskBit($maskPattern, $x, $y)) {
                        $dark = ! $dark;
                    }

                    $matrix->setDataModule($x, $y, $dark);
                    $bitIndex++;
                }
            }
        }

        if ($bitIndex < $bitCount) {
            throw new InvalidArgumentException('Not all QR bits were consumed by the matrix.');
        }
    }

    private function drawFormatBits(Matrix $matrix, string $errorCorrectionLevel, int $maskPattern): void
    {
        $size = $matrix->size();
        $data = (ErrorCorrectionLevel::formatBits($errorCorrectionLevel) << 3) | $maskPattern;
        $remainder = $data;

        for ($index = 0; $index < 10; $index++) {
            $remainder = ($remainder << 1) ^ (((($remainder >> 9) & 1) !== 0) ? 0x537 : 0);
        }

        $bits = (($data << 10) | $remainder) ^ 0x5412;

        foreach (self::TYPE_INFO_COORDINATES as $index => [$x1, $y1]) {
            $dark = (($bits >> $index) & 1) === 1;
            $matrix->setFunctionModule($x1, $y1, $dark);

            if ($index < 8) {
                $x2 = $size - $index - 1;
                $y2 = 8;
            } else {
                $x2 = 8;
                $y2 = $size - 7 + ($index - 8);
            }

            $matrix->setFunctionModule($x2, $y2, $dark);
        }
    }

    private function drawVersionBits(Matrix $matrix, int $version): void
    {
        if ($version < 7) {
            return;
        }

        $size = $matrix->size();
        $remainder = $version;

        for ($index = 0; $index < 12; $index++) {
            $remainder = ($remainder << 1) ^ (((($remainder >> 11) & 1) !== 0) ? 0x1F25 : 0);
        }

        $bits = ($version << 12) | $remainder;

        for ($index = 0; $index < 18; $index++) {
            $dark = (($bits >> $index) & 1) === 1;
            $a = $size - 11 + ($index % 3);
            $b = intdiv($index, 3);

            $matrix->setFunctionModule($a, $b, $dark);
            $matrix->setFunctionModule($b, $a, $dark);
        }
    }
}
