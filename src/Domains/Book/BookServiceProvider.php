<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book;

use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Services\NoAddressBookScopes;
use RefactorCircus\Callsheet\Domains\Book\Services\NoAddressOnFile;
use RefactorCircus\Callsheet\Support\Visibility;
use RefactorCircus\Keystone\Support\ServiceProvider;

final class BookServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Per request: a host resolver reads memberships from the database.
        $this->app->scopedIf(AddressBookScopes::class, NoAddressBookScopes::class);
        $this->app->scopedIf(AddressOnFileProvider::class, NoAddressOnFile::class);
        $this->app->scoped(Visibility::class);
    }

    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');
    }
}
