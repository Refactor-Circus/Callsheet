<?php

declare(strict_types=1);

use Illuminate\Http\UploadedFile;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Keystone\Testing\FakePermissions;
use Workbench\App\Models\User;

beforeEach(fn () => authorizationOn());

it('exports vCard and jCard with their media types', function (): void {
    contact(signInToApi(), ['full_name' => 'Ada Lovelace']);

    $this->get(route('callsheet.contacts.export'))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/vcard;charset=utf-8')
        ->assertSee('FN:Ada Lovelace', false);
    $this->get(route('callsheet.contacts.export', ['format' => 'jcard']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vcard+json');
});

it('imports an uploaded vCard file', function (): void {
    $user = signInToApi();
    $file = UploadedFile::fake()->createWithContent('cards.vcf', "BEGIN:VCARD\r\nVERSION:4.0\r\nUID:urn:uuid:1\r\nFN:Ada Lovelace\r\nEMAIL:ada@example.com\r\nEND:VCARD\r\n");

    $this->post(route('callsheet.contacts.import'), ['file' => $file], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.created', 1);

    expect(ContactModel::query()->sole()->owner_id)->toBe((string) $user->id);
});

it('hides vCard routes while vCard is off', function (): void {
    config()->set('callsheet.vcard.enabled', false);
    signInToApi();

    $this->get(route('callsheet.contacts.export'))->assertNotFound();
});

it('exports the user\'s own data', function (): void {
    $user = signInToApi(user('Ada'));
    $user->selfContact();
    contact($user, ['full_name' => 'Friend']);

    $this->getJson(route('callsheet.self.export'))
        ->assertOk()
        ->assertJsonPath('data.self.full_name', 'Ada')
        ->assertJsonPath('data.contacts.0.full_name', 'Friend')
        ->assertJsonStructure(['vcard']);
});

it('erases a subject\'s contacts only with the ability, never echoing the identifier', function (): void {
    $user = signInToApi();
    $contact = contact($user);
    app(AddContactPointAction::class)->execute($contact, AddContactPointData::from(['kind' => 'email', 'value' => 'subject@example.com']));
    $payload = ['email' => 'subject@example.com', 'books' => [['book' => 'owner', 'type' => User::class, 'id' => (string) $user->id]]];

    $this->postJson(route('callsheet.privacy.erase-matching'), $payload)->assertForbidden();

    FakePermissions::install()->grant($user, 'callsheet.privacy.erase');

    $response = $this->postJson(route('callsheet.privacy.erase-matching'), $payload)->assertOk();

    expect($response->getContent())->not->toContain('subject@example.com')
        ->and(array_values($response->json('data.erased')))->toBe([1])
        ->and(ContactModel::query()->count())->toBe(0);
});

it('serves Keen history of a contact to those who may view it', function (): void {
    $user = signInToApi();
    $contact = contact($user);

    $this->getJson(route('callsheet.history.index', ['subject_type' => $contact->getMorphClass(), 'subject_id' => $contact->id]))->assertOk();
    $this->getJson(route('callsheet.history.index'))->assertForbidden();
});
