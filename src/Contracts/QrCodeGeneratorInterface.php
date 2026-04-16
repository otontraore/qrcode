<?php

declare(strict_types=1);

namespace DevOton\QrCode\Contracts;

use DevOton\QrCode\PendingQrCode;

interface QrCodeGeneratorInterface
{
    public function svg(string $content, ?int $size = null, ?int $margin = null): string;

    /**
     * @param  array<string, mixed>  $options
     */
    public function svgWithOptions(string $content, array $options = []): string;

    /**
     * @param  array<string, mixed>  $options
     */
    public function png(string $content, array $options = []): string;

    /**
     * @param  array<string, mixed>  $options
     */
    public function dataUri(string $content, array $options = []): string;

    public function make(string $content): PendingQrCode;

    /**
     * @param  array<string, mixed>  $options
     */
    public function save(string $content, string $path, array $options = []): void;
}
