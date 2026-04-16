<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final readonly class NativeQrCode
{
    public function __construct(
        private readonly Matrix $matrix,
        private readonly int $version,
        private readonly int $maskPattern,
        private readonly string $errorCorrectionLevel,
    ) {}

    public function matrix(): Matrix
    {
        return $this->matrix;
    }

    public function size(): int
    {
        return $this->matrix->size();
    }

    public function version(): int
    {
        return $this->version;
    }

    public function maskPattern(): int
    {
        return $this->maskPattern;
    }

    public function errorCorrectionLevel(): string
    {
        return $this->errorCorrectionLevel;
    }
}
