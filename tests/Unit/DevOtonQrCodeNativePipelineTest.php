<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Unit;

use DevOton\QrCode\Native\ByteModeEncoder;
use DevOton\QrCode\Native\NativeQrCodeEngine;
use DevOton\QrCode\Native\PngRenderer;
use DevOton\QrCode\Native\SvgRenderer;
use PHPUnit\Framework\TestCase;

class DevOtonQrCodeNativePipelineTest extends TestCase
{
    public function test_byte_mode_encoder_generates_full_codeword_stream(): void
    {
        $encoder = new ByteModeEncoder;
        $encoded = $encoder->encode('HELLO', 'UTF-8', 'low');

        $this->assertSame(1, $encoded->version());
        $this->assertCount(26, $encoded->codewords());
    }

    public function test_native_engine_builds_a_matrix_matching_selected_version(): void
    {
        $qrCode = (new NativeQrCodeEngine)->generate('https://example.com/native-engine', 'UTF-8', 'medium');

        $this->assertSame((17 + (4 * $qrCode->version())), $qrCode->size());
        $this->assertGreaterThanOrEqual(0, $qrCode->maskPattern());
        $this->assertLessThanOrEqual(7, $qrCode->maskPattern());
    }

    public function test_svg_renderer_uses_native_matrix_output(): void
    {
        $qrCode = (new NativeQrCodeEngine)->generate('https://example.com/native-svg', 'UTF-8', 'medium');
        $svg = (new SvgRenderer)->render($qrCode, 120, 2, [
            'red' => 17,
            'green' => 34,
            'blue' => 51,
            'hex' => '#112233',
        ], [
            'red' => 255,
            'green' => 255,
            'blue' => 255,
            'hex' => '#ffffff',
        ]);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('#112233', $svg);
    }

    public function test_png_renderer_uses_native_matrix_output(): void
    {
        $qrCode = (new NativeQrCodeEngine)->generate('https://example.com/native-png', 'UTF-8', 'medium');
        $png = (new PngRenderer)->render($qrCode, 128, 2, [
            'red' => 0,
            'green' => 0,
            'blue' => 0,
            'hex' => '#000000',
        ], [
            'red' => 255,
            'green' => 255,
            'blue' => 255,
            'hex' => '#ffffff',
        ]);

        $this->assertStringStartsWith("\x89PNG", $png);
    }
}
