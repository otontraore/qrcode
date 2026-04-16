<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final readonly class EncodedQrData
{
    /**
     * @param  list<int>  $codewords
     */
    public function __construct(
        private readonly int $version,
        private readonly string $errorCorrectionLevel,
        private readonly array $codewords,
    ) {}

    public function version(): int
    {
        return $this->version;
    }

    public function errorCorrectionLevel(): string
    {
        return $this->errorCorrectionLevel;
    }

    /** @return list<int> */
    public function codewords(): array
    {
        return $this->codewords;
    }

    /** @return list<int> */
    public function bits(): array
    {
        $bits = [];

        foreach ($this->codewords as $codeword) {
            for ($offset = 7; $offset >= 0; $offset--) {
                $bits[] = ($codeword >> $offset) & 1;
            }
        }

        return $bits;
    }
}
