<?php

declare(strict_types=1);

namespace DevOton\QrCode;

use DevOton\QrCode\Contracts\QrCodeGeneratorInterface;

class PendingQrCode
{
    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(
        private readonly QrCodeGeneratorInterface $generator,
        private readonly string $content,
        private array $options = [],
    ) {}

    public function size(int $size): self
    {
        $this->options['size'] = $size;

        return $this;
    }

    public function margin(int $margin): self
    {
        $this->options['margin'] = $margin;

        return $this;
    }

    public function foreground(string $hexColor): self
    {
        $this->options['foreground'] = $hexColor;

        return $this;
    }

    public function background(string $hexColor): self
    {
        $this->options['background'] = $hexColor;

        return $this;
    }

    public function errorCorrection(string $level): self
    {
        $this->options['error_correction'] = $level;

        return $this;
    }

    public function encoding(string $encoding): self
    {
        $this->options['encoding'] = $encoding;

        return $this;
    }

    public function asSvg(): string
    {
        return $this->generator->svgWithOptions($this->content, $this->options);
    }

    public function asPng(): string
    {
        return $this->generator->png($this->content, $this->options);
    }

    public function asDataUri(): string
    {
        return $this->generator->dataUri($this->content, $this->options);
    }

    public function saveToFile(string $path): void
    {
        $this->generator->save($this->content, $path, $this->options);
    }
}
