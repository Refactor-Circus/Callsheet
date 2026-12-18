<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\EraseContactsMatchingAction;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\EraseOwnerDataAction;
use RefactorCircus\Callsheet\Domains\Privacy\Actions\ExportSubjectDataAction;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseContactsMatchingData;
use RefactorCircus\Callsheet\Domains\Privacy\Data\EraseOwnerData;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsMatchingErasedActionEvent;
use RefactorCircus\Callsheet\Domains\Privacy\Events\ContactsMatchingErasingActionEvent;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;

function withEmail(User $owner, string $email, ?Model $scope = null): ContactModel
{
    $contact = contact($owner, [], $scope);
    app(AddContactPointAction::class)->execute($contact, AddContactPointData::from(['kind' => 'email', 'value' => $email]));
    address($contact);

    return $contact;
}

it('exports the owner\'s data as JSON and vCard', function (): void {
    $owner = user('Ada');
    $owner->selfContact();
    withEmail($owner, 'friend@example.com');
    withEmail(user('Other'), 'stranger@example.com');

    $export = app(ExportSubjectDataAction::class)->execute($owner);

    expect($export->json['self']['full_name'])->toBe('Ada')
        ->and($export->json['contacts'])->toHaveCount(1)
        ->and($export->json['contacts'][0]['contact_points'][0]['value'])->toBe('friend@example.com')
        ->and($export->vcard)->toContain('friend@example.com')->not->toContain('stranger@example.com');
});

it('erases everything an owner has, in one go', function (): void {
    $owner = user();
    $owner->selfContact();
    $contact = withEmail($owner, 'friend@example.com', team());
    app(SetDefaultAddressAction::class)->execute($owner, SetDefaultAddressData::from(['purpose' => 'shipping', 'address_id' => $contact->addresses()->value('id')]));
    withEmail(user('Other'), 'keep@example.com');

    $counts = app(EraseOwnerDataAction::class)->execute(EraseOwnerData::from(['owner_type' => $owner->getMorphClass(), 'owner_id' => (string) $owner->id]));

    expect($counts)->toBe(['contacts' => 2, 'defaults' => 1])
        ->and(ContactModel::query()->count())->toBe(1)
        ->and(AddressModel::query()->count())->toBe(1)
        ->and(ContactPointModel::query()->sole()->value)->toBe('keep@example.com')
        ->and(DefaultAddressModel::query()->count())->toBe(0);
});

it('erases a subject\'s contacts from the named books only, never echoing the identifier', function (): void {
    Event::fake([ContactsMatchingErasingActionEvent::class, ContactsMatchingErasedActionEvent::class]);
    $owner = user();
    $team = team();
    withEmail($owner, 'Subject@Example.com');
    withEmail($owner, 'subject@example.com', $team);
    withEmail(user('Other'), 'subject@example.com');
    withEmail($owner, 'someone-else@example.com');

    $counts = app(EraseContactsMatchingAction::class)->execute(EraseContactsMatchingData::from([
        'email' => 'SUBJECT@example.com',
        'books' => [['book' => 'owner', 'type' => User::class, 'id' => (string) $owner->id], ['book' => 'scope', 'type' => Team::class, 'id' => (string) $team->id]],
    ]));

    expect(array_values($counts))->toBe([1, 1])
        ->and(ContactModel::query()->count())->toBe(2);

    Event::assertDispatched(ContactsMatchingErasedActionEvent::class, fn ($event): bool => ! str_contains(json_encode($event->counts) ?: '', 'subject'));
});

it('prunes inactive contacts and expired verification results', function (): void {
    config()->set('callsheet.retention.contacts_inactive_days', 30);
    $owner = user();
    $owner->selfContact()->forceFill(['updated_at' => now()->subYear()])->saveQuietly();
    $stale = contact($owner, ['full_name' => 'Stale']);
    $used = contact($owner, ['full_name' => 'Used']);
    ContactModel::query()->whereKey([$stale->id, $used->id])->toBase()->update(['updated_at' => now()->subDays(60)]);
    ContactModel::query()->whereKey($used->id)->toBase()->update(['last_used_at' => now()->subDay()]);
    $address = address(contact($owner, ['full_name' => 'Fresh']));
    $address->forceFill(['verification_status' => 'verified', 'verification_retain_until' => now()->subDay()])->save();

    $this->artisan('callsheet:prune')->assertSuccessful();

    expect(ContactModel::query()->pluck('full_name')->sort()->values()->all())->toBe(['Ada Lovelace', 'Fresh', 'Used'])
        ->and($address->refresh()->verification_status)->toBeNull();
});

it('erases an owner from the command line', function (): void {
    $owner = user();
    contact($owner);

    $this->artisan('callsheet:erase-owner', ['type' => $owner->getMorphClass(), 'id' => (string) $owner->id, '--force' => true])->assertSuccessful();

    expect(ContactModel::query()->count())->toBe(0);
});
