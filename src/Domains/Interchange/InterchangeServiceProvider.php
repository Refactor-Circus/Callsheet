<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange;

use RefactorCircus\Keystone\Support\ServiceProvider;

/**
 * vCard and jCard import and export, and the import action other
 * packages (an Impex flow) call row by row.
 */
final class InterchangeServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
