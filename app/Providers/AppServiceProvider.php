<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
public function register(): void
    {
        // Mientras no exista la BD real, el catálogo sale del mock.
        $this->app->bind(\App\Contracts\ClientCatalog::class, \App\Services\ConfigClientCatalog::class);
    }

    /**
     * Bootstrap any application services.
     */
public function boot(): void
    {
        //
    }
}
