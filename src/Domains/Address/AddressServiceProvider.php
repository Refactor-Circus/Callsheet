<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Exceptions\VerifierNotConfiguredException;
use RefactorCircus\Callsheet\Domains\Address\Listeners\VerifyChangedAddress;
use RefactorCircus\Callsheet\Domains\Address\Verifiers\NullAddressVerifier;
use RefactorCircus\Callsheet\Support\Addressing\LibraryAddressFormatter;
use RefactorCircus\Callsheet\Support\Addressing\LibraryCountryData;
use RefactorCircus\Keystone\Support\ServiceProvider;

final class AddressServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadApiRoutesFrom(__DIR__.'/routes.php');

        Event::listen(AddressCreatedActionEvent::class, VerifyChangedAddress::class);
        Event::listen(AddressUpdatedActionEvent::class, VerifyChangedAddress::class);
    }

    public function register(): void
    {
        $this->app->singleton(CountryData::class, LibraryCountryData::class);
        $this->app->singleton(AddressFormatter::class, LibraryAddressFormatter::class);

        // The configured driver, else the null one (never called while
        // `callsheet.verification.driver` is null).
        $this->app->singleton(AddressVerifier::class, static function (Application $app): AddressVerifier {
            $driver = $app->make(Config::class)->get('callsheet.verification.driver');

            if ($driver === null || $driver === '') {
                return new NullAddressVerifier;
            }

            $verifier = is_string($driver) ? $app->make($driver) : null;

            if (! $verifier instanceof AddressVerifier) {
                throw VerifierNotConfiguredException::invalid(is_string($driver) ? $driver : get_debug_type($driver));
            }

            return $verifier;
        });
    }
}
