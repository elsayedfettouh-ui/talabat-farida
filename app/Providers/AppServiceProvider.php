<?php

namespace App\Providers;

use App\Auth\LogSmsSender;
use App\Auth\SmsSender;
use App\Catalog\Catalog;
use App\Catalog\DbCatalog;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Products and categories from the store tables (docs/03-database.md, D-079).
        $this->app->scoped(Catalog::class, DbCatalog::class);

        // Sign-in codes go to the log until the SMS provider in section 07 (D-080).
        $this->app->bind(SmsSender::class, LogSmsSender::class);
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
