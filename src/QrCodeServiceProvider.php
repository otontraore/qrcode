<?php

declare(strict_types=1);

namespace DevOton\QrCode;

use DevOton\QrCode\Contracts\QrCodeGeneratorInterface;
use Illuminate\Support\ServiceProvider;

class QrCodeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/qrcode.php', 'devoton-qrcode');

        $this->app->singleton(QrCodeGeneratorInterface::class, function ($app): QrCodeGeneratorInterface {
            $config = $app['config']->get('devoton-qrcode', []);

            return new QrCodeGenerator(
                defaultSize: (int) ($config['default_size'] ?? 150),
                defaultMargin: (int) ($config['default_margin'] ?? 1),
                encoding: (string) ($config['encoding'] ?? 'UTF-8'),
                defaultErrorCorrection: (string) ($config['default_error_correction'] ?? 'low'),
                defaultForeground: (string) ($config['default_foreground'] ?? '#000000'),
                defaultBackground: (string) ($config['default_background'] ?? '#ffffff'),
            );
        });

        $this->app->alias(QrCodeGeneratorInterface::class, QrCodeGenerator::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/qrcode.php' => config_path('devoton-qrcode.php'),
        ], 'devoton-qrcode-config');
    }
}
