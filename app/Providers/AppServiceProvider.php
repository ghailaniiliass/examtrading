<?php

namespace App\Providers;

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * PHP on Windows ships without a CA bundle, so HTTPS requests verify
     * against the operating system's certificate store. The scheduler joins
     * `composer run dev` because it is what keeps market prices fresh.
     */
    public function boot(): void
    {
        Http::globalOptions([
            'curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA],
        ]);

        DevCommands::artisan('schedule:work', 'scheduler');
    }
}
