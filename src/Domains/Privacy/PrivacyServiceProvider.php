<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Privacy;

use RefactorCircus\Callsheet\Domains\Privacy\Console\Commands\AuditAddressesCommand;
use RefactorCircus\Callsheet\Domains\Privacy\Console\Commands\EraseOwnerCommand;
use RefactorCircus\Callsheet\Domains\Privacy\Console\Commands\PruneCallsheetCommand;
use RefactorCircus\Keystone\Support\ServiceProvider;

final class PrivacyServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([PruneCallsheetCommand::class, EraseOwnerCommand::class, AuditAddressesCommand::class]);
        }
    }
}
