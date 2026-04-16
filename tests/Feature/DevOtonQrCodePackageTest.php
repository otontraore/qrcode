<?php

declare(strict_types=1);

namespace DevOton\QrCode\Tests\Feature;

use DevOton\QrCode\Contracts\QrCodeGeneratorInterface;
use Illuminate\Support\Str;
use Tests\TestCase;

class DevOtonQrCodePackageTest extends TestCase
{
    public function test_devoton_qrcode_package_is_resolvable_from_container(): void
    {
        $generator = app(QrCodeGeneratorInterface::class);

        $svg = $generator->svg('https://example.com/local-package-test', 120, 2);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);
    }

    public function test_devoton_qrcode_package_can_generate_png_output(): void
    {
        $generator = app(QrCodeGeneratorInterface::class);

        $png = $generator->png('https://example.com/png-test', [
            'size' => 140,
            'margin' => 2,
            'format' => 'png',
        ]);

        $this->assertStringStartsWith("\x89PNG", $png);
    }

    public function test_devoton_qrcode_package_can_generate_svg_data_uri_with_options(): void
    {
        $generator = app(QrCodeGeneratorInterface::class);

        $dataUri = $generator->dataUri('https://example.com/data-uri-test', [
            'size' => 160,
            'foreground' => '#112233',
            'background' => '#f8fafc',
        ]);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $dataUri);
    }

    public function test_devoton_qrcode_package_supports_fluent_builder_options(): void
    {
        $generator = app(QrCodeGeneratorInterface::class);

        $svg = $generator->make('https://example.com/fluent-test')
            ->size(180)
            ->margin(3)
            ->foreground('#0f172a')
            ->background('#ffffff')
            ->errorCorrection('medium')
            ->asSvg();

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('#0f172a', Str::lower($svg));
    }

    public function test_devoton_qrcode_package_can_save_qrcode_to_file(): void
    {
        $generator = app(QrCodeGeneratorInterface::class);
        $path = storage_path('app/testing-qrcode.svg');

        if (file_exists($path)) {
            unlink($path);
        }

        $generator->make('https://example.com/save-test')
            ->size(120)
            ->saveToFile($path);

        $this->assertFileExists($path);
        $this->assertStringContainsString('<svg', (string) file_get_contents($path));

        unlink($path);
    }
}
