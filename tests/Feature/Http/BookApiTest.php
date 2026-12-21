<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Keystone\Testing\FakePermissions;
use Workbench\App\Models\User;

beforeEach(fn () => authorizationOn());

it('looks up many ids in order, once each', function (): void {
    $user = signInToApi();
    $mine = contact($user);
    $theirs = contact(user('Other'));

    $this->postJson(route('callsheet.contacts.lookup'), ['ids' => [$theirs->id, $mine->id, '01JUNKJUNKJUNKJUNKJUNKJUNK', $mine->id]])
        ->assertOk()
        ->assertJsonPath('data.*.status', ['not_found', 'ok', 'not_found'])
        ->assertJsonPath('data.1.data.id', $mine->id);

    $address = address($mine);
    $this->postJson(route('callsheet.addresses.lookup'), ['ids' => [$address->id]])->assertOk()->assertJsonPath('data.0.status', 'ok');
});

it('limits a lookup', function (): void {
    config()->set('callsheet.lookup.max_ids', 2);
    signInToApi();

    $this->postJson(route('callsheet.contacts.lookup'), ['ids' => ['a', 'b', 'c']])->assertUnprocessable()->assertJsonValidationErrors(['ids']);
});

it('finds duplicates and merges them', function (): void {
    $user = signInToApi();
    $first = contact($user, ['given_name' => 'Ada', 'family_name' => 'Lovelace']);
    $second = contact($user, ['given_name' => 'Ada', 'family_name' => 'Lovelace']);
    app(AddContactPointAction::class)->execute($first, AddContactPointData::from(['kind' => 'email', 'value' => 'ada@example.com']));
    app(AddContactPointAction::class)->execute($second, AddContactPointData::from(['kind' => 'email', 'value' => 'ADA@example.com']));

    $this->getJson(route('callsheet.contacts.duplicates'))->assertOk()->assertJsonCount(1, 'data');

    $this->postJson(route('callsheet.contacts.merge'), ['survivor_id' => $first->id, 'merged_ids' => [$second->id]])
        ->assertOk()
        ->assertJsonPath('data.id', $first->id)
        ->assertJsonCount(1, 'data.contact_points')
        ->assertJsonStructure(['meta' => ['id_map']]);

    expect(ContactModel::query()->count())->toBe(1);
});

it('will not merge a contact from another book', function (): void {
    $user = signInToApi();

    $this->postJson(route('callsheet.contacts.merge'), ['survivor_id' => contact($user)->id, 'merged_ids' => [contact(user('Other'))->id]])->assertNotFound();
});

it('sets, lists, resolves and clears defaults', function (): void {
    $user = signInToApi();
    $address = address(contact($user), usAddress(['purposes' => ['shipping']]));

    $this->putJson(route('callsheet.defaults.update', 'shipping'), ['address_id' => $address->id])->assertCreated()->assertJsonPath('data.purpose', 'shipping');
    $this->getJson(route('callsheet.defaults.index'))->assertOk()->assertJsonPath('data.0.address_id', $address->id);
    $this->getJson(route('callsheet.resolve.show', 'shipping'))
        ->assertOk()
        ->assertJsonPath('data.address_id', $address->id)
        ->assertJsonPath('data.source', 'owner')
        ->assertJsonPath('data.v', 1)
        ->assertJsonPath('data.issues', []);
    $this->deleteJson(route('callsheet.defaults.destroy', 'shipping'))->assertNoContent();
    $this->getJson(route('callsheet.resolve.show', 'shipping'))->assertOk()->assertJsonPath('data', null);
});

it('refuses another holder\'s defaults without the ability', function (): void {
    signInToApi();
    $other = user('Other');

    $this->getJson(route('callsheet.defaults.index', ['holder_type' => User::class, 'holder_id' => (string) $other->id]))->assertForbidden();
});

it('validates the purpose', function (): void {
    signInToApi();

    $this->getJson(route('callsheet.resolve.show', 'teleport'))->assertUnprocessable()->assertJsonValidationErrors(['purpose']);
});

it('shows stats to those granted them', function (): void {
    $user = signInToApi();
    contact($user);

    $this->getJson(route('callsheet.stats.show'))->assertForbidden();

    FakePermissions::install()->grant($user, 'callsheet.stats.view');

    $this->getJson(route('callsheet.stats.show'))->assertOk()->assertJsonPath('data.contacts', 1)
        ->assertJsonStructure(['data' => ['contacts_by_scope' => [['scope_type', 'scope_id', 'count']], 'recent_contacts' => [['id', 'display_name', 'kind', 'updated_at']], 'addresses_needing_attention', 'attention_addresses']]);
});

it('answers empty stats counts as JSON objects', function (): void {
    $user = signInToApi();
    FakePermissions::install()->grant($user, 'callsheet.stats.view');

    expect((string) $this->getJson(route('callsheet.stats.show'))->assertOk()->getContent())
        ->toContain('"addresses_by_country":{}')
        ->toContain('"addresses_by_verification":{}')
        ->toContain('"contact_points_by_kind":{}');
});
