<?php

namespace App\Providers;

use App\Support\Banner;
use Illuminate\Support\ServiceProvider;

/**
 * Imprime el banner una sola vez al boot, SOLO cuando corremos via consola
 * (artisan serve, artisan queue:work, etc.). Web requests reciben respuesta
 * HTTP — no llenamos stdout con banners.
 */
class BannerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole() && !$this->app->runningUnitTests()) {
            Banner::print();
        }
    }
}
