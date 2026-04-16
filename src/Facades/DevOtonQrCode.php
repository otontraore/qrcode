<?php

declare(strict_types=1);

namespace DevOton\QrCode\Facades;

use DevOton\QrCode\Contracts\QrCodeGeneratorInterface;
use Illuminate\Support\Facades\Facade;

class DevOtonQrCode extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return QrCodeGeneratorInterface::class;
    }
}
