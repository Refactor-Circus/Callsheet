<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact;

use RefactorCircus\Callsheet\Domains\Contact\Services\SelfCards;
use RefactorCircus\Keystone\Support\ServiceProvider;

final class ContactServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SelfCards::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
