<?php

declare(strict_types=1);

namespace DevOton\QrCode;

use DevOton\QrCode\Contracts\QrCodeGeneratorInterface;
use DevOton\QrCode\Native\ErrorCorrectionLevel as NativeErrorCorrectionLevel;
use DevOton\QrCode\Native\NativeQrCode;
use DevOton\QrCode\Native\NativeQrCodeEngine;
use DevOton\QrCode\Native\PngRenderer;
use DevOton\QrCode\Native\SvgRenderer;
use InvalidArgumentException;

class QrCodeGenerator implements QrCodeGeneratorInterface
{
    public function __construct(
        private readonly int $defaultSize,
        private readonly int $defaultMargin,
        private readonly string $encoding,
        private readonly string $defaultErrorCorrection,
        private readonly string $defaultForeground,
        private readonly string $defaultBackground,
    ) {}

    public function svg(string $content, ?int $size = null, ?int $margin = null): string
    {
        return $this->svgWithOptions($content, [
            'size' => $size,
            'margin' => $margin,
        ]);
    }

    public function svgWithOptions(string $content, array $options = []): string
    {
        return $this->render($content, $options, 'svg');
    }

    public function png(string $content, array $options = []): string
    {
        return $this->render($content, $options, 'png');
    }

    public function dataUri(string $content, array $options = []): string
    {
        $normalized = $this->normalizeOptions($options);
        $format = $this->resolveFormat($normalized['format']);
        $payload = $this->render($content, $normalized, $format);
        $mimeType = $format === 'png' ? 'image/png' : 'image/svg+xml';

        return 'data:'.$mimeType.';base64,'.base64_encode($payload);
    }

    public function make(string $content): PendingQrCode
    {
        return new PendingQrCode($this, $content);
    }

    public function save(string $content, string $path, array $options = []): void
    {
        $normalized = $this->normalizeOptions($options);
        $payload = $this->render($content, $normalized, $this->resolveFormat($normalized['format']));

        if (file_put_contents($path, $payload) === false) {
            throw new InvalidArgumentException("Unable to write QR code to [{$path}].");
        }
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function render(string $content, array $options, string $format): string
    {
        $normalized = $this->normalizeOptions($options);
        $qrCode = $this->buildNativeQrCode($content, $normalized);
        $foreground = $this->parseColor($normalized['foreground']);
        $background = $this->parseColor($normalized['background']);

        return match ($format) {
            'svg' => (new SvgRenderer)->render($qrCode, $normalized['size'], $normalized['margin'], $foreground, $background),
            'png' => (new PngRenderer)->render($qrCode, $normalized['size'], $normalized['margin'], $foreground, $background),
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array{size: int, margin: int, encoding: string, error_correction: string, foreground: string, background: string, format: string}
     */
    private function normalizeOptions(array $options): array
    {
        return [
            'size' => max(1, (int) ($options['size'] ?? $this->defaultSize)),
            'margin' => max(0, (int) ($options['margin'] ?? $this->defaultMargin)),
            'encoding' => (string) ($options['encoding'] ?? $this->encoding),
            'error_correction' => NativeErrorCorrectionLevel::normalize((string) ($options['error_correction'] ?? $this->defaultErrorCorrection)),
            'foreground' => (string) ($options['foreground'] ?? $this->defaultForeground),
            'background' => (string) ($options['background'] ?? $this->defaultBackground),
            'format' => mb_strtolower((string) ($options['format'] ?? 'svg')),
        ];
    }

    /**
     * @param  array{size: int, margin: int, encoding: string, error_correction: string, foreground: string, background: string, format: string}  $options
     */
    private function buildNativeQrCode(string $content, array $options): NativeQrCode
    {
        return (new NativeQrCodeEngine)->generate($content, $options['encoding'], $options['error_correction']);
    }

    /**
     * @return array{red: int, green: int, blue: int, hex: string}
     */
    private function parseColor(string $hexColor): array
    {
        $normalized = ltrim(trim($hexColor), '#');

        if (! preg_match('/^[0-9A-Fa-f]{6}$/', $normalized)) {
            throw new InvalidArgumentException("Unsupported QR color [{$hexColor}]. Use a 6-digit hex color.");
        }

        return [
            'red' => hexdec(substr($normalized, 0, 2)),
            'green' => hexdec(substr($normalized, 2, 2)),
            'blue' => hexdec(substr($normalized, 4, 2)),
            'hex' => '#'.mb_strtolower($normalized),
        ];
    }

    private function resolveFormat(string $format): string
    {
        return match ($format) {
            'svg', 'png' => $format,
            default => throw new InvalidArgumentException("Unsupported QR output format [{$format}]."),
        };
    }
}
