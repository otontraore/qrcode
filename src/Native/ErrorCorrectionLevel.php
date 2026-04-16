<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

use InvalidArgumentException;

final class ErrorCorrectionLevel
{
    public const LOW = 'low';

    public const MEDIUM = 'medium';

    public const QUARTILE = 'quartile';

    public const HIGH = 'high';

    public static function normalize(string $level): string
    {
        $normalized = mb_strtolower(trim($level));

        return match ($normalized) {
            self::LOW, self::MEDIUM, self::QUARTILE, self::HIGH => $normalized,
            default => throw new InvalidArgumentException("Unsupported QR error correction level [{$level}]."),
        };
    }

    public static function ordinal(string $level): int
    {
        return match (self::normalize($level)) {
            self::LOW => 0,
            self::MEDIUM => 1,
            self::QUARTILE => 2,
            self::HIGH => 3,
        };
    }

    public static function formatBits(string $level): int
    {
        return match (self::normalize($level)) {
            self::LOW => 0b01,
            self::MEDIUM => 0b00,
            self::QUARTILE => 0b11,
            self::HIGH => 0b10,
        };
    }
}
