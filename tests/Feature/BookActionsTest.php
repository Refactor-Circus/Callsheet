<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Actions\ClearDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\FindDuplicateContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\LookupContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\MergeContactsAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\ResolveAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Actions\ShowStatsAction;
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressOnFileProvider;
use RefactorCircus\Callsheet\Domains\Book\Data\AddressSnapshotData;
use RefactorCircus\Callsheet\Domains\Book\Data\ClearDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Data\FindDuplicateContactsData;
use RefactorCircus\Callsheet\Domains\Book\Data\LookupData;
use RefactorCircus\Callsheet\Domains\Book\Data\MergeContactsData;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolveAddressData;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Events\ContactsMergedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Tests\Fixtures\OnFileAddresses;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;

function setDefault(User $user, string $purpose, AddressModel $address, array $extra = []): DefaultAddressModel
{
    return app(SetDefaultAddressAction::class)->execute($user, SetDefaultAddressData::from(['purpose' => $purpose, 'address_id' => $address->id, ...$extra]));
}

function resolveFor(?User $user, string $purpose, array $extra = []): ?ResolvedAddressData
{
    return app(ResolveAddressAction::class)->execute($user, ResolveAddressData::from(['purpose' => $purpose, ...$extra]));
}

it('sets and replaces a default, and clears it', function (): void {
    $user = user();
    $first = address(contact($user));
    $second = address(contact($user), usAddress(['address_line1' => '1 Main St']));

    setDefault($user, 'shipping', $first);
    setDefault($user, 'shipping', $second);

    expect(DefaultAddressModel::query()->sole()->address_id)->toBe($second->id);

    app(ClearDefaultAddressAction::class)->execute($user, ClearDefaultAddressData::from(['purpose' => 'shipping']));
    app(ClearDefaultAddressAction::class)->execute($user, ClearDefaultAddressData::from(['purpose' => 'shipping']));

    expect(DefaultAddressModel::query()->count())->toBe(0);
});

it('refuses a default the holder cannot view, or marked for other purposes', function (): void {
    authorizationOn();
    $user = user();
    $stranger = address(contact(user('Stranger')));
    $billingOnly = address(contact($user), usAddress(['purposes' => ['billing']]));

    expect(fn () => setDefault($user, 'shipping', $stranger))->toThrow(ValidationException::class)
        ->and(fn () => setDefault($user, 'shipping', $billingOnly))->toThrow(ValidationException::class);

    config()->set('callsheet.defaults.require_matching_purpose', false);

    expect(setDefault($user, 'shipping', $billingOnly)->address_id)->toBe($billingOnly->id);
});

it('lets a scope hold defaults', function (): void {
    $user = user();
    $team = team(null, 'Team', $user);
    $address = address(contact($user, [], $team));

    $default = setDefault($user, 'shipping', $address, ['holder_type' => Team::class, 'holder_id' => (string) $team->id]);

    expect($default->isHeldBy($team))->toBeTrue()
        ->and(resolveFor($user, 'shipping', ['holder_type' => Team::class, 'holder_id' => (string) $team->id])?->source)->toBe('scope');
});

it('resolves an explicit address, the default, then the address on file, then nothing', function (): void {
    authorizationOn();
    app()->scoped(AddressOnFileProvider::class, OnFileAddresses::class);
    $user = user();
    $contact = contact($user);
    $explicit = address($contact, usAddress(['address_line1' => '1 Main St']));
    $default = address($contact);
    setDefault($user, 'shipping', $default);

    $resolved = resolveFor($user, 'shipping', ['address_id' => $explicit->id]);
    expect($resolved?->source)->toBe('explicit')->and($resolved?->address?->id)->toBe($explicit->id)->and($resolved?->isReady())->toBeTrue();

    expect(resolveFor($user, 'shipping')?->address?->id)->toBe($default->id)
        ->and(resolveFor($user, 'billing')?->source)->toBe('erp')
        ->and(resolveFor(user('Empty'), 'shipping'))->toBeNull()
        ->and($contact->refresh()->last_used_at)->not->toBeNull();

    try {
        resolveFor(user('Other'), 'shipping', ['address_id' => $explicit->id]);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['shipping_address_id']);
    }
});

it('falls through a stale default', function (): void {
    authorizationOn();
    $user = user();
    $address = address(contact($user));
    setDefault($user, 'shipping', $address);

    // The contact is moved into a book the user cannot see.
    $address->contact->update(['owner_id' => (string) user('Someone')->id]);

    expect(resolveFor($user, 'shipping'))->toBeNull();
});

it('snapshots the address with the contact\'s preferred phone and email, versioned', function (): void {
    $user = user();
    $contact = contact($user, ['full_name' => 'Grace Hopper']);
    $address = address($contact);
    foreach ([['kind' => 'phone', 'value' => '+16502530000'], ['kind' => 'phone', 'value' => '+16502530001', 'purposes' => ['work'], 'primary' => true], ['kind' => 'email', 'value' => 'g@example.com']] as $point) {
        app(AddContactPointAction::class)->execute($contact, AddContactPointData::from($point));
    }
    setDefault($user, 'shipping', $address);

    $snapshot = AddressSnapshotData::fromResolved(resolveFor($user, 'shipping'))->toArray();

    expect($snapshot)->toMatchArray([
        'v' => 1,
        'contact_name' => 'Grace Hopper',
        'phone' => '+16502530001',
        'email' => 'g@example.com',
        'postal_code' => '94043',
        'source_address_id' => $address->id,
    ])->and($snapshot['formatted']['label'])->toContain('MOUNTAIN VIEW, CA 94043');
});

it('looks up ids in the order sent, once each, hiding other books', function (): void {
    authorizationOn();
    $user = user();
    $mine = contact($user);
    $theirs = contact(user('Other'));

    $rows = app(LookupContactsAction::class)->execute($user, LookupData::from(['ids' => [$theirs->id, $mine->id, 'missing', $mine->id]]));

    expect(array_map(fn ($row): array => [$row->id, $row->status], $rows))->toBe([
        [$theirs->id, 'not_found'],
        [$mine->id, 'ok'],
        ['missing', 'not_found'],
    ]);
});

it('finds duplicates within one book only', function (): void {
    $user = user();
    $team = team(null, 'Team', $user);
    $a = contact($user, ['full_name' => 'Grace Hopper', 'given_name' => null, 'family_name' => null]);
    $b = contact($user, ['full_name' => 'Grace Hopper', 'given_name' => null, 'family_name' => null]);
    address($a);
    address($b);
    contact(user('Other'), ['full_name' => 'Grace Hopper']);
    contact($user, ['full_name' => 'Grace Hopper'], $team);

    $found = app(FindDuplicateContactsAction::class)->execute($user, FindDuplicateContactsData::from([]));

    expect($found)->toHaveCount(1)
        ->and([$found[0]->contact->id, $found[0]->duplicate->id])->toEqualCanonicalizing([$a->id, $b->id])
        ->and($found[0]->score)->toBe(0.7)
        ->and($found[0]->reasons)->toBe(['address', 'name']);
});

it('merges contacts, collapsing identical records and repointing defaults', function (): void {
    Event::fake([ContactsMergedActionEvent::class]);
    $user = user();
    $survivor = contact($user, ['full_name' => 'Grace Hopper', 'job_title' => null]);
    $merged = contact($user, ['full_name' => 'G. Hopper', 'job_title' => 'Admiral']);
    $kept = address($survivor, usAddress(['purposes' => ['shipping']]));
    $twin = address($merged, usAddress(['purposes' => ['billing']]));
    $twin->update(['verification_status' => VerificationStatus::Verified, 'verification_provider' => 'fake']);
    $moved = address($merged, usAddress(['address_line1' => '1 Main St']));
    app(AddContactPointAction::class)->execute($merged, AddContactPointData::from(['kind' => 'email', 'value' => 'g@example.com']));
    setDefault($user, 'billing', $twin);

    $result = app(MergeContactsAction::class)->execute(MergeContactsData::from([
        'survivor_id' => $survivor->id,
        'merged_ids' => [$merged->id],
        'fields' => ['job_title' => $merged->id],
    ]));

    expect(ContactModel::query()->count())->toBe(1)
        ->and($result->survivor->job_title)->toBe('Admiral')
        ->and($result->idMap)->toMatchArray([$merged->id => $survivor->id, $twin->id => $kept->id, $moved->id => $moved->id])
        ->and($kept->refresh()->purposes)->toBe(['shipping', 'billing'])
        ->and($kept->verification_status)->toBe(VerificationStatus::Verified)
        ->and($moved->refresh()->contact_id)->toBe($survivor->id)
        ->and(ContactPointModel::query()->sole()->contact_id)->toBe($survivor->id)
        ->and(DefaultAddressModel::query()->sole()->address_id)->toBe($kept->id);

    Event::assertDispatched(ContactsMergedActionEvent::class, fn (ContactsMergedActionEvent $event): bool => $event->idMap[$merged->id] === $survivor->id);
});

it('refuses to merge across books', function (): void {
    app(MergeContactsAction::class)->execute(MergeContactsData::from(['survivor_id' => contact(user())->id, 'merged_ids' => [contact(user('Other'))->id]]));
})->throws(ValidationException::class);

it('counts what the user may view', function (): void {
    authorizationOn();
    $user = user();
    address(contact($user));
    address(contact(user('Other')));

    $stats = app(ShowStatsAction::class)->execute($user)->toArray();

    expect($stats)->toMatchArray(['contacts' => 1, 'addresses' => 1, 'addresses_by_country' => ['US' => 1], 'addresses_by_verification' => ['none' => 1]]);
});

it('counts contacts by scope, most first, with unshared contacts under a null scope', function (): void {
    authorizationOn();
    $user = user();
    $team = team(null, 'Team', $user);
    contact($user);
    contact($user, [], $team);
    contact($user, ['given_name' => 'Ada'], $team);
    contact(user('Other'));

    $stats = app(ShowStatsAction::class)->execute($user)->toArray();

    expect($stats['contacts_by_scope'])->toBe([
        ['scope_type' => $team->getMorphClass(), 'scope_id' => (string) $team->getKey(), 'count' => 2],
        ['scope_type' => null, 'scope_id' => null, 'count' => 1],
    ]);
});

it('lists the five contacts changed most recently', function (): void {
    authorizationOn();
    $user = user();

    foreach (range(1, 6) as $day) {
        $this->travelTo(now()->setDate(2026, 12, $day));
        contact($user, ['full_name' => "Contact {$day}", 'kind' => 'person']);
    }

    contact(user('Other'), ['full_name' => 'Not mine']);

    $recent = app(ShowStatsAction::class)->execute($user)->toArray()['recent_contacts'];

    expect(array_column($recent, 'display_name'))->toBe(['Contact 6', 'Contact 5', 'Contact 4', 'Contact 3', 'Contact 2'])
        ->and(array_keys($recent[0]))->toBe(['id', 'display_name', 'kind', 'updated_at'])
        ->and($recent[0]['kind'])->toBe('person')
        ->and($recent[0]['updated_at'])->toStartWith('2026-12-06');
});

it('counts and lists the addresses that need attention', function (): void {
    authorizationOn();
    $user = user();
    $grace = contact($user, ['full_name' => 'Grace Hopper']);
    address($grace);
    $issues = address($grace, usAddress(['address_line1' => '2 Main St']));
    $issues->forceFill(['validation_issues' => [['code' => 'postal_code.invalid', 'field' => 'postal_code']]])->save();
    $unverifiable = address($grace, usAddress(['address_line1' => '3 Main St']));
    $unverifiable->forceFill(['verification_status' => VerificationStatus::Unverifiable])->save();
    $other = address(contact(user('Other')));
    $other->forceFill(['verification_status' => VerificationStatus::Unverifiable])->save();

    $stats = app(ShowStatsAction::class)->execute($user)->toArray();

    expect($stats['addresses_needing_attention'])->toBe(2)
        ->and(array_column($stats['attention_addresses'], 'id'))->toEqualCanonicalizing([$issues->id, $unverifiable->id])
        ->and(collect($stats['attention_addresses'])->firstWhere('id', $issues->id))->toBe([
            'id' => $issues->id,
            'contact_id' => $grace->id,
            'contact_name' => 'Grace Hopper',
            'country_code' => 'US',
            'reasons' => ['validation_issues'],
        ])
        ->and(collect($stats['attention_addresses'])->firstWhere('id', $unverifiable->id)['reasons'])->toBe(['unverifiable']);
});
