<?php

namespace App\Providers;

use App\Account\Wishlist;
use App\Backups\AlertOwner;
use App\Catalog\Catalog;
use App\Catalog\DbCatalog;
use App\Http\Middleware\AdminCan;
use App\Support\Language;
use App\Support\RetryingMySqlConnector;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Products and categories from the store tables (docs/03-database.md, D-079).
        $this->app->scoped(Catalog::class, DbCatalog::class);
        $this->app->scoped(Wishlist::class);

        // Waits and tries again when the host refuses a new MySQL connection (docs/11-deployment.md, part 12.8, D-526).
        $this->app->bind('db.connector.mysql', RetryingMySqlConnector::class);

        // `php artisan serve` drops TEMP and TMP, so on Windows PHP had no folder for uploads
        // and every file reached the forms empty (docs/10-testing.md, BUG-009, D-208).
        ServeCommand::$passthroughVariables = array_values(array_unique([...ServeCommand::$passthroughVariables, 'TEMP', 'TMP']));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire requests re-run the page's session check too, so a staff account whose
        // password was reset is signed out there as well (docs/13-merchant.md, part 6).
        Livewire::addPersistentMiddleware([AuthenticateSession::class]);

        // @may('money') in the admin panel's views: only what this account may open (docs/08-admin.md, part 6.1, D-509).
        Blade::if('may', fn (string $what) => AdminCan::may($what));

        // Shown times are in Cairo time, stored ones stay UTC (D-136): $date->display()->format(...).
        Carbon::macro('display', fn () => $this->copy()->setTimezone(config('app.display_timezone')));

        // A text message when the nightly backup fails (D-157).
        Event::listen(AlertOwner::EVENTS, AlertOwner::class);

        // Links built by Laravel are https on staging and production (docs/09-security.md, item 10).
        if ($this->app->environment('staging', 'production')) {
            URL::forceScheme('https');
        }

        // On an English page, links to store pages go to their English copies (docs/15-pre-launch.md, part 54, D-539).
        URL::formatPathUsing(fn (string $path) => Language::path($path));

        // Local testing only: point Vite at another hot file to use the built assets
        // while `composer run dev` is running (e.g. VITE_HOT_FILE=storage/framework/no-hot).
        if ($this->app->isLocal() && $hot = env('VITE_HOT_FILE')) {
            Vite::useHotFile(base_path($hot));
        }
    }
}
