<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use RefactorCircus\Callsheet\Domains\Address\Actions\UpdateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Actions\MergeContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\DeleteContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Keen\Audit\AuditHooks;
use RefactorCircus\Keen\Domains\Audit\Models\AuditEntryModel;
use Workbench\App\Models\User;

/**
 * A contact with a name, a job, a street, a postal code, a phone and an
 * email, changed, merged with a twin and then deleted, so every kind of
 * entry is written.
 */
function seedPersonalData(): void
{
    $user = user('Owner');
    $contact = app(CreateContactAction::class)->execute($user, CreateContactData::from([
        'given_name' => 'Wilhelmina',
        'family_name' => 'Quarterfield',
        'organization' => 'Zanzibar Holdings',
        'job_title' => 'Lighthouse Keeper',
        'addresses' => [usAddress(['address_line1' => '742 Evergreen Terrace', 'postal_code' => '94043', 'recipient' => 'Mx Recipientson'])],
        'contact_points' => [
            ['kind' => 'phone', 'value' => '+1 650 555 0142'],
            ['kind' => 'email', 'value' => 'wilhelmina@example.com'],
        ],
    ]));
    assert($contact instanceof ContactModel);
    $twin = app(CreateContactAction::class)->execute($user, CreateContactData::from([
        'given_name' => 'Willa',
        'family_name' => 'Quarterfield',
        'contact_points' => [['kind' => 'email', 'value' => 'willa@example.com']],
    ]));
    assert($twin instanceof ContactModel);

    app(UpdateAddressAction::class)->execute($contact->addresses()->sole(), UpdateAddressData::from(['address_line2' => 'Apt 9']));
    app(MergeContactsAction::class)->execute(MergeContactsData::from([
        'survivor_id' => $contact->id,
        'merged_ids' => [$twin->id],
        'fields' => ['given_name' => $twin->id],
    ]));
    app(DeleteContactAction::class)->execute($contact->refresh());
}

it('records the address book without personal data', function (): void {
    seedPersonalData();

    $log = AuditEntryModel::query()->get()->toJson();

    expect(AuditEntryModel::query()->count())->toBeGreaterThan(3)
        ->and($log)->not->toContain('Wilhelmina')
        ->not->toContain('Quarterfield')
        ->not->toContain('Evergreen')
        ->not->toContain('94043')
        ->not->toContain('5550142')
        ->not->toContain('555 0142')
        ->not->toContain('wilhelmina@example.com')
        ->not->toContain('willa@example.com')
        ->not->toContain('Willa')
        ->not->toContain('Zanzibar')
        ->not->toContain('Lighthouse')
        ->not->toContain('Recipientson')
        ->not->toContain('Apt 9');
});

it('records the values while audit.pii is full', function (): void {
    $this->rebootWith(['callsheet.audit.pii' => 'full']);

    seedPersonalData();

    expect(AuditEntryModel::query()->get()->toJson())->toContain('Quarterfield')->toContain('94043');
});

it('redacts each model\'s own fields only, leaving other packages\' fields of the same name', function (): void {
    $hooks = app(AuditHooks::class);

    expect($hooks->redactedFor(ContactModel::class))->toContain('given_name', 'family_name', 'organization', 'job_title', 'note')->not->toContain('value', 'postal_code')
        ->and($hooks->redactedFor(AddressModel::class))->toContain('address_line1', 'postal_code', 'recipient', 'latitude', 'verification_suggestion')->not->toContain('given_name', 'value')
        ->and($hooks->redactedFor(ContactPointModel::class))->toContain('value', 'raw_value', 'comparison_key')->not->toContain('given_name', 'postal_code')
        ->and($hooks->redactedFor(User::class))->not->toContain('note', 'value', 'organization', 'given_name', 'postal_code');
});

it('labels records without names', function (): void {
    seedPersonalData();

    expect(AuditEntryModel::query()->pluck('subject_label')->filter()->all())
        ->each->not->toContain('Wilhelmina');
});

it('stays out of the log while auditing is off', function (): void {
    config()->set('callsheet.audit.enabled', false);

    seedPersonalData();

    expect(AuditEntryModel::query()->count())->toBe(0);
});

it('serves its history route in its own group while the flag is on', function (): void {
    expect(Route::has('callsheet.history.index'))->toBeTrue()
        ->and(route('callsheet.history.index', absolute: false))->toBe('/callsheet/history');

    $this->getJson('/callsheet/history')->assertUnauthorized();
});

it('serves no history route while the flag is off', function (): void {
    $this->rebootWith(['callsheet.keen.history.routes' => false]);

    expect(Route::has('callsheet.history.index'))->toBeFalse();
});
