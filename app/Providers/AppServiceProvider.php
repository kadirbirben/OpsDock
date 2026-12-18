<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Printer\CounterReaderInterface::class,
            function ($app) {
                if ($app->environment('testing')) {
                    return new \App\Services\Printer\FakeCounterReader();
                }
                return new \App\Services\Printer\SnmpCounterReader();
            }
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // 🚀 SQLite Performans ve RAM Önbellek Optimizasyonu (Sıfır Riskli)
        if (config('database.default') === 'sqlite') {
            try {
                DB::statement('PRAGMA synchronous = NORMAL;');
                DB::statement('PRAGMA cache_size = -64000;'); // 64 MB RAM önbelleği
                DB::statement('PRAGMA temp_store = MEMORY;');
            } catch (\Throwable $e) {
                // Sessizce devam et
            }
        }
    }
}
