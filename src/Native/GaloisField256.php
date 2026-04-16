<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class GaloisField256
{
    /** @var list<int> */
    private array $expTable = [];

    /** @var list<int> */
    private array $logTable = [];

    public function __construct()
    {
        $this->buildTables();
    }

    public function exp(int $power): int
    {
        return $this->expTable[$power % 255];
    }

    public function log(int $value): int
    {
        if ($value === 0) {
            throw new \InvalidArgumentException('GF(256) logarithm is undefined for zero.');
        }

        return $this->logTable[$value];
    }

    public function multiply(int $left, int $right): int
    {
        if ($left === 0 || $right === 0) {
            return 0;
        }

        return $this->exp(($this->log($left) + $this->log($right)) % 255);
    }

    private function buildTables(): void
    {
        $this->expTable = array_fill(0, 255, 0);
        $this->logTable = array_fill(0, 256, 0);

        $value = 1;
        for ($index = 0; $index < 255; $index++) {
            $this->expTable[$index] = $value;
            $this->logTable[$value] = $index;

            $value <<= 1;
            if (($value & 0x100) !== 0) {
                $value ^= 0x11D;
            }
        }
    }
}
