<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Actions\UpdateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\DeleteContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keen\Domains\Audit\Models\AuditEntryModel;

/**
 * A contact with a name, a street, a postal code, a phone and an email,
 * changed and then deleted, so every kind of entry is written.
 */
function seedPersonalData(): void
{
    $user = user('Owner');
    $contact = app(CreateContactAction::class)->execute($user, CreateContactData::from([
        'given_name' => 'Wilhelmina',
        'family_name' => 'Quarterfield',
        'addresses' => [usAddress(['address_line1' => '742 Evergreen Terrace', 'postal_code' => '94043'])],
        'contact_points' => [
            ['kind' => 'phone', 'value' => '+1 650 555 0142'],
            ['kind' => 'email', 'value' => 'wilhelmina@example.com'],
        ],
    ]));
    assert($contact instanceof ContactModel);

    app(UpdateAddressAction::class)->execute($contact->addresses()->sole(), UpdateAddressData::from(['address_line2' => 'Apt 9']));
    app(DeleteContactAction::class)->execute($contact);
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
        ->not->toContain('Apt 9');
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
