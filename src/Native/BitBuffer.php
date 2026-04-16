<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class BitBuffer
{
    /** @var list<int> */
    private array $bits = [];

    public function appendBit(int $bit): void
    {
        $this->bits[] = $bit === 0 ? 0 : 1;
    }

    public function appendBits(int $value, int $length): void
    {
        for ($offset = $length - 1; $offset >= 0; $offset--) {
            $this->appendBit(($value >> $offset) & 1);
        }
    }

    public function appendByte(int $value): void
    {
        $this->appendBits($value & 0xFF, 8);
    }

    public function appendBytes(string $value): void
    {
        $length = strlen($value);

        for ($index = 0; $index < $length; $index++) {
            $this->appendByte(ord($value[$index]));
        }
    }

    public function count(): int
    {
        return count($this->bits);
    }

    /** @return list<int> */
    public function bits(): array
    {
        return $this->bits;
    }

    /** @return list<int> */
    public function toBytes(): array
    {
        $bytes = [];
        $totalBits = count($this->bits);

        for ($offset = 0; $offset < $totalBits; $offset += 8) {
            $byte = 0;

            for ($bitIndex = 0; $bitIndex < 8; $bitIndex++) {
                $byte <<= 1;
                $byte |= $this->bits[$offset + $bitIndex] ?? 0;
            }

            $bytes[] = $byte;
        }

        return $bytes;
    }
}
