<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Testing\FakeAddressVerifier;
use RefactorCircus\Callsheet\Tests\Fixtures\InventedCountryData;
use RefactorCircus\Callsheet\Tests\Fixtures\OnFileAddresses;

beforeEach(fn () => authorizationOn());

it('creates an address on a contact', function (): void {
    $contact = contact(signInToApi());

    $this->postJson(route('callsheet.contacts.addresses.store', $contact), usAddress(['purposes' => ['shipping']]))
        ->assertCreated()
        ->assertJsonPath('data.contact_id', $contact->id)
        ->assertJsonPath('data.formatted.label.1', 'MOUNTAIN VIEW, CA 94043');
});

it('keys country rule errors by field', function (): void {
    $contact = contact(signInToApi());

    $this->postJson(route('callsheet.contacts.addresses.store', $contact), usAddress(['administrative_area' => 'Narnia']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['administrative_area']);
});

it('lists addresses for a purpose with the default first and on-file rows in meta', function (): void {
    app()->instance(AddressOnFileProvider::class, new OnFileAddresses);
    $user = signInToApi();
    $contact = contact($user);
    $older = address($contact, usAddress(['address_line1' => '1 Infinite Loop', 'postal_code' => '95014', 'locality' => 'Cupertino', 'purposes' => ['billing']]));
    address($contact, usAddress(['purposes' => ['billing']]));
    $this->putJson(route('callsheet.defaults.update', 'billing'), ['address_id' => $older->id])->assertCreated();

    $this->getJson(route('callsheet.addresses.index', ['purpose' => 'billing']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $older->id)
        ->assertJsonPath('data.0.is_default_for', ['billing'])
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.on_file.0.address_id', null)
        ->assertJsonPath('meta.on_file.0.source', 'erp');
});

it('updates, shows and deletes an address', function (): void {
    $address = address(contact(signInToApi()));

    $this->patchJson(route('callsheet.addresses.update', $address), ['label' => 'HQ'])->assertOk()->assertJsonPath('data.label', 'HQ');
    $this->getJson(route('callsheet.addresses.show', $address))->assertOk()->assertJsonPath('data.verification.status', null);
    $this->deleteJson(route('callsheet.addresses.destroy', $address))->assertNoContent();
});

it('hides another book\'s address', function (): void {
    signInToApi();
    $theirs = address(contact(user('Other')));

    $this->getJson(route('callsheet.addresses.show', $theirs))->assertNotFound();
});

it('checks fields without saving', function (): void {
    signInToApi();

    $this->postJson(route('callsheet.addresses.check'), usAddress(['postal_code' => '1']))
        ->assertOk()
        ->assertJsonPath('data.valid', false)
        ->assertJsonStructure(['data' => ['errors' => ['postal_code']]]);

    expect(AddressModel::query()->count())->toBe(0);
});

it('answers 409 for verify without a driver, and verifies with one', function (): void {
    $address = address(contact(signInToApi()));

    $this->postJson(route('callsheet.addresses.verify', $address))->assertStatus(409);

    FakeAddressVerifier::install()->returns(new AddressVerificationData(status: VerificationStatus::Verified, provider: 'fake'));

    $this->postJson(route('callsheet.addresses.verify', $address))->assertOk()->assertJsonPath('data.verification.status', 'verified');
});

it('lists countries and shows a country\'s format', function (): void {
    signInToApi();

    $this->getJson(route('callsheet.countries.index'))->assertOk()->assertJsonFragment(['code' => 'JP']);
    $this->getJson(route('callsheet.countries.show', 'jp'))
        ->assertOk()
        ->assertJsonPath('data.country_code', 'JP')
        ->assertJsonPath('data.labels.administrative_area', 'Prefecture')
        ->assertJsonPath('data.subdivisions.12.iso_3166_2', 'JP-13');
    $this->getJson(route('callsheet.countries.show', 'zz'))->assertNotFound();
});

it('serves a host country over HTTP', function (): void {
    app()->singleton(CountryData::class, InventedCountryData::class);
    signInToApi();

    $this->getJson(route('callsheet.countries.show', 'QZ'))->assertOk()->assertJsonPath('data.country_code', 'QZ');
});

it('answers empty keyed maps as JSON objects', function (): void {
    signInToApi();

    $content = (string) $this->postJson(route('callsheet.addresses.check'), usAddress())->assertOk()->assertJsonPath('data.valid', true)->getContent();

    expect($content)->toContain('"errors":{}')->toContain('"readiness":{}');
});
