<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class NativeQrCodeEngine
{
    public function __construct(
        private readonly ByteModeEncoder $byteModeEncoder = new ByteModeEncoder,
        private readonly MatrixBuilder $matrixBuilder = new MatrixBuilder,
    ) {}

    public function generate(string $content, string $encoding, string $errorCorrectionLevel): NativeQrCode
    {
        return $this->matrixBuilder->build(
            $this->byteModeEncoder->encode($content, $encoding, $errorCorrectionLevel),
        );
    }
}
