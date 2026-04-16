<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class MaskPenalty
{
    public static function score(Matrix $matrix): int
    {
        return self::rule1($matrix) + self::rule2($matrix) + self::rule3($matrix) + self::rule4($matrix);
    }

    public static function maskBit(int $maskPattern, int $x, int $y): bool
    {
        return match ($maskPattern) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
            5 => (($x * $y) % 2) + (($x * $y) % 3) === 0,
            6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
            7 => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
            default => false,
        };
    }

    private static function rule1(Matrix $matrix): int
    {
        return self::rule1Direction($matrix, true) + self::rule1Direction($matrix, false);
    }

    private static function rule1Direction(Matrix $matrix, bool $horizontal): int
    {
        $penalty = 0;
        $size = $matrix->size();

        for ($outer = 0; $outer < $size; $outer++) {
            $runColor = false;
            $runLength = 0;

            for ($inner = 0; $inner < $size; $inner++) {
                $bit = $horizontal ? $matrix->get($inner, $outer) : $matrix->get($outer, $inner);

                if ($inner === 0 || $bit !== $runColor) {
                    if ($runLength >= 5) {
                        $penalty += 3 + ($runLength - 5);
                    }

                    $runColor = $bit;
                    $runLength = 1;

                    continue;
                }

                $runLength++;
            }

            if ($runLength >= 5) {
                $penalty += 3 + ($runLength - 5);
            }
        }

        return $penalty;
    }

    private static function rule2(Matrix $matrix): int
    {
        $penalty = 0;
        $size = $matrix->size();

        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $value = $matrix->get($x, $y);

                if ($value === $matrix->get($x + 1, $y)
                    && $value === $matrix->get($x, $y + 1)
                    && $value === $matrix->get($x + 1, $y + 1)
                ) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }

    private static function rule3(Matrix $matrix): int
    {
        $penalty = 0;
        $size = $matrix->size();

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($x + 6 < $size
                    && $matrix->get($x, $y)
                    && ! $matrix->get($x + 1, $y)
                    && $matrix->get($x + 2, $y)
                    && $matrix->get($x + 3, $y)
                    && $matrix->get($x + 4, $y)
                    && ! $matrix->get($x + 5, $y)
                    && $matrix->get($x + 6, $y)
                    && (self::hasWhiteRunHorizontal($matrix, $x - 4, $x - 1, $y) || self::hasWhiteRunHorizontal($matrix, $x + 7, $x + 10, $y))
                ) {
                    $penalty += 40;
                }

                if ($y + 6 < $size
                    && $matrix->get($x, $y)
                    && ! $matrix->get($x, $y + 1)
                    && $matrix->get($x, $y + 2)
                    && $matrix->get($x, $y + 3)
                    && $matrix->get($x, $y + 4)
                    && ! $matrix->get($x, $y + 5)
                    && $matrix->get($x, $y + 6)
                    && (self::hasWhiteRunVertical($matrix, $x, $y - 4, $y - 1) || self::hasWhiteRunVertical($matrix, $x, $y + 7, $y + 10))
                ) {
                    $penalty += 40;
                }
            }
        }

        return $penalty;
    }

    private static function rule4(Matrix $matrix): int
    {
        $darkModules = 0;
        $size = $matrix->size();
        $totalModules = $size * $size;

        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y)) {
                    $darkModules++;
                }
            }
        }

        return (int) floor(abs($darkModules / $totalModules - 0.5) * 20) * 10;
    }

    private static function hasWhiteRunHorizontal(Matrix $matrix, int $startX, int $endX, int $y): bool
    {
        if ($startX < 0 || $endX >= $matrix->size()) {
            return false;
        }

        for ($x = $startX; $x <= $endX; $x++) {
            if ($matrix->get($x, $y)) {
                return false;
            }
        }

        return true;
    }

    private static function hasWhiteRunVertical(Matrix $matrix, int $x, int $startY, int $endY): bool
    {
        if ($startY < 0 || $endY >= $matrix->size()) {
            return false;
        }

        for ($y = $startY; $y <= $endY; $y++) {
            if ($matrix->get($x, $y)) {
                return false;
            }
        }

        return true;
    }
}
