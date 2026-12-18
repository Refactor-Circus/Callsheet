<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint;

use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Support\PhoneNumbers\LibPhoneNumbers;
use RefactorCircus\Keystone\Support\ServiceProvider;

final class ContactPointServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PhoneNumbers::class, LibPhoneNumbers::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
