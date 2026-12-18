<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Callsheet\Console\Commands\CallsheetCommand;

class CallsheetServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/callsheet.php', 'callsheet');

        $this->app->singleton(Callsheet::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/callsheet.php');

        $this->loadTranslationsFrom(__DIR__.'/../lang', 'callsheet');

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/callsheet.php' => config_path('callsheet.php'),
        ], ['callsheet', 'callsheet-config']);

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/callsheet'),
        ], ['callsheet', 'callsheet-lang']);

        $this->publishesMigrations([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], ['callsheet', 'callsheet-migrations']);

        $this->commands([
            CallsheetCommand::class,
        ]);
    }
}
