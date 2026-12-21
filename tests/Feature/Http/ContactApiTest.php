<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;

beforeEach(fn () => authorizationOn());

it('asks a guest to sign in', function (): void {
    $this->getJson(route('callsheet.contacts.index'))->assertUnauthorized();
});

it('creates a contact with nested addresses and contact points', function (): void {
    signInToApi();

    $this->postJson(route('callsheet.contacts.store'), [
        'given_name' => 'Grace',
        'family_name' => 'Hopper',
        'addresses' => [usAddress(['purposes' => ['shipping']])],
        'contact_points' => [['kind' => 'phone', 'value' => '(650) 253-0000', 'country' => 'US', 'purposes' => ['work']]],
    ])
        ->assertCreated()
        ->assertJsonPath('data.display_name', 'Grace Hopper')
        ->assertJsonPath('data.addresses.0.administrative_area', 'CA')
        ->assertJsonPath('data.addresses.0.iso_3166_2', 'US-CA')
        ->assertJsonPath('data.contact_points.0.value', '+16502530000')
        ->assertJsonPath('data.contact_points.0.masked', false);
});

it('keys nested validation errors by their path', function (): void {
    signInToApi();

    $this->postJson(route('callsheet.contacts.store'), [
        'given_name' => 'Grace',
        'addresses' => [usAddress(['postal_code' => 'nope'])],
    ])->assertUnprocessable()->assertJsonValidationErrors(['addresses.0.postal_code']);
});

it('lists the self card first, then by name, paginated', function (): void {
    $user = signInToApi(user('Zed'));
    contact($user, ['full_name' => 'Bea']);
    contact($user, ['full_name' => 'Abe']);
    $user->selfContact();

    $this->getJson(route('callsheet.contacts.index', ['per_page' => 2]))
        ->assertOk()
        ->assertJsonPath('data.*.full_name', ['Zed', 'Abe'])
        ->assertJsonPath('meta.total', 3);
});

it('hides another book\'s contact behind a 404', function (): void {
    signInToApi();
    $theirs = contact(user('Other'));

    $this->getJson(route('callsheet.contacts.show', $theirs))->assertNotFound();
    $this->patchJson(route('callsheet.contacts.update', $theirs), ['label' => 'x'])->assertNotFound();
});

it('tells a member to copy a shared contact before changing it', function (): void {
    $owner = user('Owner');
    $member = user('Member');
    $shared = contact($owner, ['full_name' => 'Shared'], team(null, 'Team', $owner, $member));
    signInToApi($member);

    $this->getJson(route('callsheet.contacts.show', $shared))->assertOk();
    $this->patchJson(route('callsheet.contacts.update', $shared), ['label' => 'x'])
        ->assertForbidden()
        ->assertJsonPath('message', __('callsheet::authorization.copy_to_edit'));
    $this->deleteJson(route('callsheet.contacts.destroy', $shared))->assertForbidden();

    $this->postJson(route('callsheet.contacts.copy', $shared))
        ->assertCreated()
        ->assertJsonPath('data.owner_id', (string) $member->id);
});

it('masks contact points a viewer may not change', function (): void {
    $owner = user('Owner');
    $member = user('Member');
    $shared = contact($owner, [], team(null, 'Team', $owner, $member));
    app(AddContactPointAction::class)->execute($shared, AddContactPointData::from(['kind' => 'email', 'value' => 'mary@example.com']));
    signInToApi($member);

    $this->getJson(route('callsheet.contacts.points.index', $shared))
        ->assertOk()
        ->assertJsonPath('data.0.value', 'm***@example.com')
        ->assertJsonPath('data.0.masked', true);
});

it('updates and deletes the user\'s own contact', function (): void {
    $user = signInToApi();
    $contact = contact($user, ['given_name' => 'Ada', 'family_name' => 'Byron']);

    $this->patchJson(route('callsheet.contacts.update', $contact), ['family_name' => 'Lovelace'])
        ->assertOk()
        ->assertJsonPath('data.full_name', 'Ada Lovelace');
    $this->deleteJson(route('callsheet.contacts.destroy', $contact))->assertNoContent();
    $this->getJson(route('callsheet.contacts.show', $contact))->assertNotFound();
});

it('refuses to delete the self card', function (): void {
    $user = signInToApi();

    $this->deleteJson(route('callsheet.contacts.destroy', $user->selfContact()))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['contact']);
});

it('shows the self card', function (): void {
    signInToApi(user('Ada'));

    $this->getJson(route('callsheet.self.show'))->assertOk()->assertJsonPath('data.is_self', true);
});

it('answers a vCard when asked for one', function (): void {
    $user = signInToApi();
    $contact = contact($user, ['full_name' => 'Ada Lovelace']);

    $this->get(route('callsheet.contacts.show', $contact), ['Accept' => 'text/vcard'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/vcard;charset=utf-8')
        ->assertSee('FN:Ada Lovelace', false);
});

it('adds, updates and removes contact points', function (): void {
    $user = signInToApi();
    $contact = contact($user);

    $id = $this->postJson(route('callsheet.contacts.points.store', $contact), ['kind' => 'email', 'value' => 'Ada@Example.com'])
        ->assertCreated()
        ->json('data.id');
    $this->patchJson(route('callsheet.points.update', $id), ['label' => 'Personal'])->assertOk()->assertJsonPath('data.label', 'Personal');
    $this->deleteJson(route('callsheet.points.destroy', $id))->assertNoContent();
});

it('rejects an invalid phone on its value', function (): void {
    $contact = contact(signInToApi());

    $this->postJson(route('callsheet.contacts.points.store', $contact), ['kind' => 'phone', 'value' => '12'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['value']);
});
