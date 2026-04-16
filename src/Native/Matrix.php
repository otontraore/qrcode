<?php

declare(strict_types=1);

namespace DevOton\QrCode\Native;

final class Matrix
{
    /** @var list<list<bool>> */
    private array $modules;

    /** @var list<list<bool>> */
    private array $functionModules;

    public function __construct(private readonly int $size)
    {
        $this->modules = array_fill(0, $size, array_fill(0, $size, false));
        $this->functionModules = array_fill(0, $size, array_fill(0, $size, false));
    }

    public function size(): int
    {
        return $this->size;
    }

    public function copy(): self
    {
        $clone = new self($this->size);
        $clone->modules = $this->modules;
        $clone->functionModules = $this->functionModules;

        return $clone;
    }

    public function setFunctionModule(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->functionModules[$y][$x] = true;
    }

    public function setDataModule(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
    }

    public function get(int $x, int $y): bool
    {
        return $this->modules[$y][$x];
    }

    public function isFunction(int $x, int $y): bool
    {
        return $this->functionModules[$y][$x];
    }

    /** @return list<list<bool>> */
    public function rows(): array
    {
        return $this->modules;
    }
}
