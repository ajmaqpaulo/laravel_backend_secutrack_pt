<?php

namespace App\Support;

/**
 * Firma PAANDRADE — misma forma que el resto del portafolio.
 * Se imprime al boot via BannerServiceProvider.
 */
class Banner
{
    public const SUBTITLE = '12 . secutrack-pt . Laravel 13 . SQL Server . tracking GPS tiempo real';

    public static function render(): string
    {
        return <<<'TXT'

     ____   _    _   _ ____  ____      _    ____  _____
    |  _ \ / \  | \ | |  _ \|  _ \    / \  |  _ \| ____|
    | |_) / _ \ |  \| | | | | |_) |  / _ \ | | | |  _|
    |  __/ ___ \| |\  | |_| |  _ <  / ___ \| |_| | |___
    |_| /_/   \_\_| \_|____/|_| \_\/_/   \_\____/|_____|


TXT;
    }

    public static function print(): void
    {
        $stream = defined('STDOUT') ? STDOUT : null;
        if ($stream === null) {
            return;
        }
        fwrite($stream, self::render());
        fwrite($stream, '    ' . self::SUBTITLE . PHP_EOL . PHP_EOL);
    }
}
