<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains;

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Callsheet\Domains\Address\AddressServiceProvider;
use RefactorCircus\Callsheet\Domains\Book\BookServiceProvider;
use RefactorCircus\Callsheet\Domains\Contact\ContactServiceProvider;
use RefactorCircus\Callsheet\Domains\ContactPoint\ContactPointServiceProvider;
use RefactorCircus\Callsheet\Domains\Interchange\InterchangeServiceProvider;
use RefactorCircus\Callsheet\Domains\Privacy\PrivacyServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    /**
     * @var list<class-string<ServiceProvider>>
     */
    private array $providers = [
        ContactServiceProvider::class,
        AddressServiceProvider::class,
        ContactPointServiceProvider::class,
        BookServiceProvider::class,
        InterchangeServiceProvider::class,
        PrivacyServiceProvider::class,
    ];

    public function register(): void
    {
        foreach ($this->providers as $provider) {
            $this->app->register($provider);
        }
    }
}
