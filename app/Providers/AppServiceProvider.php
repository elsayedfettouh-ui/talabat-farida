<?php

namespace App\Providers;

use App\Catalog\Catalog;
use App\Catalog\MockCatalog;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Mock data until section 04 swaps this line for the synced store tables.
        $this->app->singleton(Catalog::class, MockCatalog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Local testing only: point Vite at another hot file to use the built assets
        // while `composer run dev` is running (e.g. VITE_HOT_FILE=storage/framework/no-hot).
        if ($this->app->isLocal() && $hot = env('VITE_HOT_FILE')) {
            Vite::useHotFile(base_path($hot));
        }
    }
}
