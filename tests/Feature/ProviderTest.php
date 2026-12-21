<?php

declare(strict_types=1);

use Illuminate\Support\ServiceProvider;
use RefactorCircus\Callsheet\CallsheetServiceProvider;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Verifiers\NullAddressVerifier;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Services\NoAddressOnFile;
use RefactorCircus\Callsheet\Domains\ContactPoint\Contracts\PhoneNumbers;
use RefactorCircus\Callsheet\Support\Addressing\LibraryAddressFormatter;
use RefactorCircus\Callsheet\Support\Addressing\LibraryCountryData;
use RefactorCircus\Callsheet\Support\Authorization\CallsheetAbilities;
use RefactorCircus\Callsheet\Support\PhoneNumbers\LibPhoneNumbers;
use RefactorCircus\Keystone\Authorization\Abilities;
use RefactorCircus\Keystone\Testing\ConfigShape;

it('follows the suite config pattern', function (): void {
    ConfigShape::assertFollowsSuitePattern('callsheet', dirname(__DIR__, 2).'/config/callsheet.php');
});

it('publishes config, language lines and migrations under their tags', function (): void {
    foreach (['callsheet', 'callsheet-config', 'callsheet-lang', 'callsheet-migrations'] as $tag) {
        expect(ServiceProvider::pathsToPublish(CallsheetServiceProvider::class, $tag))->not->toBeEmpty();
    }

    $migrations = array_keys(ServiceProvider::pathsToPublish(CallsheetServiceProvider::class, 'callsheet-migrations'));

    expect($migrations)->toHaveCount(1)
        ->and(glob($migrations[0].'/*.php'))->toHaveCount(3);
});

it('binds a default for every contract', function (): void {
    expect(app(CountryData::class))->toBeInstanceOf(LibraryCountryData::class)
        ->and(app(AddressFormatter::class))->toBeInstanceOf(LibraryAddressFormatter::class)
        ->and(app(AddressVerifier::class))->toBeInstanceOf(NullAddressVerifier::class)
        ->and(app(PhoneNumbers::class))->toBeInstanceOf(LibPhoneNumbers::class)
        ->and(app(AddressOnFileProvider::class))->toBeInstanceOf(NoAddressOnFile::class);
});

it('declares its abilities with default roles', function (): void {
    $declared = app(Abilities::class)->all();

    foreach (array_keys(CallsheetAbilities::ABILITIES) as $ability) {
        expect($declared)->toHaveKey($ability);
    }

    expect(CallsheetAbilities::grantTo('callsheet.stats.view'))->toBe(['admin', 'member'])
        ->and(CallsheetAbilities::grantTo('callsheet.privacy.erase'))->toBe(['admin']);
});

it('lets a host override a language line', function (): void {
    app('translator')->addLines(['validation.duplicate_address' => 'You already saved that one.'], 'en', 'callsheet');

    expect(__('callsheet::validation.duplicate_address'))->toBe('You already saved that one.');
});
