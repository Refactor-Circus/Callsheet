<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CopyContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\DeleteContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\ListContactsAction;
use RefactorCircus\Callsheet\Domains\Contact\Actions\UpdateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CopyContactData;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Data\ListContactsData;
use RefactorCircus\Callsheet\Domains\Contact\Data\UpdateContactData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RecordContactPointVerificationAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;

function createContact(User $user, array $input): ContactModel
{
    return app(CreateContactAction::class)->execute($user, CreateContactData::from($input));
}

it('creates a contact with its addresses and contact points', function (): void {
    $user = user();

    $contact = createContact($user, [
        'given_name' => 'Grace',
        'family_name' => 'Hopper',
        'addresses' => [usAddress(['purposes' => ['shipping']])],
        'contact_points' => [['kind' => 'email', 'value' => 'grace@example.com', 'purposes' => ['work']], ['kind' => 'phone', 'value' => '650 253 0000']],
    ]);

    expect($contact->full_name)->toBe('Grace Hopper')
        ->and($contact->isOwnedBy($user))->toBeTrue()
        ->and($contact->addresses()->count())->toBe(1)
        ->and($contact->contactPoints()->pluck('value')->all())->toEqualCanonicalizing(['grace@example.com', '+16502530000']);
});

it('keys nested validation errors under the item and writes nothing', function (): void {
    try {
        createContact(user(), ['given_name' => 'Grace', 'addresses' => [usAddress(), usAddress(['postal_code' => 'nope'])]]);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['addresses.1.postal_code']);
    }

    expect(ContactModel::query()->count())->toBe(0)->and(AddressModel::query()->count())->toBe(0);
});

it('always inserts, suggesting possible duplicates in the same book only', function (): void {
    $user = user();
    $existing = createContact($user, ['given_name' => 'Grace', 'family_name' => 'Hopper', 'contact_points' => [['kind' => 'email', 'value' => 'grace@example.com']]]);
    createContact(user('Other'), ['given_name' => 'Grace', 'family_name' => 'Hopper', 'contact_points' => [['kind' => 'email', 'value' => 'grace@example.com']]]);

    $new = createContact($user, ['full_name' => 'Grace Hopper', 'contact_points' => [['kind' => 'email', 'value' => 'GRACE@example.com']]]);

    expect($new->id)->not->toBe($existing->id)
        ->and(array_map(fn ($candidate) => $candidate->duplicate->id, $new->possibleDuplicates ?? []))->toBe([$existing->id])
        ->and($new->possibleDuplicates[0]->reasons)->toBe(['email', 'name']);

    config()->set('callsheet.duplicates.on_create', 'off');

    expect(createContact($user, ['full_name' => 'Grace Hopper'])->possibleDuplicates)->toBeNull();
});

it('needs an owner when nobody is signed in', function (): void {
    app(CreateContactAction::class)->execute(null, CreateContactData::from(['full_name' => 'Nobody']));
})->throws(ValidationException::class);

it('updates in place, the derived full name following the parts', function (): void {
    $contact = createContact(user(), ['given_name' => 'Grace', 'family_name' => 'Hopper']);
    $update = app(UpdateContactAction::class);

    $update->execute($contact, UpdateContactData::from(['honorific_prefix' => 'Rear Admiral']));
    expect($contact->refresh()->full_name)->toBe('Rear Admiral Grace Hopper');

    $update->execute($contact, UpdateContactData::from(['full_name' => 'Amazing Grace']));
    $update->execute($contact, UpdateContactData::from(['given_name' => 'G.']));
    expect($contact->refresh()->full_name)->toBe('Amazing Grace');
});

it('shares a contact with a scope and takes it back', function (): void {
    $contact = createContact(user(), ['full_name' => 'Acme Supplier']);
    $team = team();

    app(UpdateContactAction::class)->execute($contact, UpdateContactData::from(['scope_type' => Team::class, 'scope_id' => (string) $team->id]));
    expect($contact->refresh()->isShared())->toBeTrue();

    app(UpdateContactAction::class)->execute($contact, UpdateContactData::from(['scope_type' => null, 'scope_id' => null]));
    expect($contact->refresh()->isShared())->toBeFalse();
});

it('clears defaults before deleting a contact, and keeps the self card', function (): void {
    $user = user();
    $contact = createContact($user, ['full_name' => 'Grace', 'addresses' => [usAddress()]]);
    app(SetDefaultAddressAction::class)->execute($user, SetDefaultAddressData::from(['purpose' => 'shipping', 'address_id' => $contact->addresses()->value('id')]));

    app(DeleteContactAction::class)->execute($contact);

    expect(ContactModel::query()->count())->toBe(0)
        ->and(AddressModel::query()->count())->toBe(0)
        ->and(DefaultAddressModel::query()->count())->toBe(0);

    expect(fn () => app(DeleteContactAction::class)->execute($user->selfContact()))->toThrow(ValidationException::class);
});

it('copies a contact into the actor\'s book without verification state', function (): void {
    $source = createContact(user('Owner'), ['full_name' => 'Grace', 'addresses' => [usAddress()], 'contact_points' => [['kind' => 'email', 'value' => 'g@example.com']]]);
    $source->addresses()->update(['verification_status' => 'verified', 'latitude' => 1.5]);
    app(RecordContactPointVerificationAction::class)->execute($source->contactPoints()->sole(), RecordContactPointVerificationData::from(['verified_at' => now()->toDateTimeString(), 'source' => 'guardian']));
    $actor = user('Copier');
    $team = team(null, 'Team', $actor);

    $copy = app(CopyContactAction::class)->execute($actor, $source->refresh(), CopyContactData::from(['scope_type' => Team::class, 'scope_id' => (string) $team->id, 'label' => 'Copied']));

    $address = $copy->addresses()->sole();
    $point = $copy->contactPoints()->sole();

    expect($copy->isOwnedBy($actor))->toBeTrue()
        ->and($copy->scope_id)->toBe((string) $team->id)
        ->and($copy->label)->toBe('Copied')
        ->and($address->id)->not->toBe($source->addresses()->value('id'))
        ->and($address->verification_status)->toBeNull()
        ->and($address->latitude)->toBeNull()
        ->and($point->value)->toBe('g@example.com')
        ->and($point->verified_at)->toBeNull()
        ->and(ContactPointModel::query()->count())->toBe(2);
});

it('lists the self card first, then by name, filtering by search and kind', function (): void {
    $user = user('Zed Self');
    $user->selfContact();
    createContact($user, ['full_name' => 'Bob 100%']);
    createContact($user, ['full_name' => 'Alice']);
    createContact($user, ['kind' => 'organization', 'organization' => 'Acme']);
    $list = app(ListContactsAction::class);

    expect(collect($list->execute($user, ListContactsData::from([]))->items())->pluck('full_name')->all())->toBe(['Zed Self', 'Acme', 'Alice', 'Bob 100%'])
        ->and(collect($list->execute($user, ListContactsData::from(['q' => '100%']))->items())->pluck('full_name')->all())->toBe(['Bob 100%'])
        ->and(collect($list->execute($user, ListContactsData::from(['q' => '%']))->items())->pluck('full_name')->all())->toBe(['Bob 100%'])
        ->and(collect($list->execute($user, ListContactsData::from(['kind' => 'organization']))->items())->pluck('full_name')->all())->toBe(['Acme']);
});
