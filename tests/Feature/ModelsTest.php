<?php

declare(strict_types=1);

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCreatingEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Support\Tables;
use RefactorCircus\Keystone\Contracts\ModelLifecycleEvent;

it('fires a lifecycle event for every hook of every model', function (): void {
    $heard = [];
    Event::listen(ModelLifecycleEvent::class, function (ModelLifecycleEvent $event) use (&$heard): void {
        $heard[class_basename($event->model())][] = $event->hook();
    });

    $user = user();
    $contact = ContactModel::query()->create(['owner_type' => $user->getMorphClass(), 'owner_id' => (string) $user->id, 'given_name' => 'Grace']);
    $address = AddressModel::query()->create(['contact_id' => $contact->id, 'country_code' => 'US', 'locality' => 'Arlington']);
    $point = ContactPointModel::query()->create(['contact_id' => $contact->id, 'kind' => 'email', 'value' => 'g@example.com', 'comparison_key' => 'g@example.com']);
    $default = DefaultAddressModel::query()->create(['holder_type' => $user->getMorphClass(), 'holder_id' => (string) $user->id, 'purpose' => 'shipping', 'address_id' => $address->id]);

    foreach ([$contact, $address, $point, $default] as $model) {
        $model->update(['updated_at' => now()->addMinute()]);
        $model->replicate();
        $model::query()->find($model->getKey());
    }

    foreach ([$default, $point, $address, $contact] as $model) {
        $model->delete();
    }

    foreach (['ContactModel', 'AddressModel', 'ContactPointModel', 'DefaultAddressModel'] as $model) {
        expect(array_values(array_unique($heard[$model])))->toEqualCanonicalizing(['retrieved', 'creating', 'created', 'updating', 'updated', 'saving', 'saved', 'deleting', 'deleted', 'replicating']);
    }
});

it('keeps one self card per owner with a unique index, so a racing insert re-reads it', function (): void {
    $user = user('Ada Lovelace');
    $self = $user->selfContact();

    expect($self->isSelf())->toBeTrue()->and($self->full_name)->toBe('Ada Lovelace');

    expect(fn () => Tables::db()->table(Tables::name('contacts'))->insert([
        'id' => (string) str()->ulid(), 'owner_type' => $user->getMorphClass(), 'owner_id' => (string) $user->id,
        'kind' => 'person', 'self_key' => 'self', 'created_at' => now(), 'updated_at' => now(),
    ]))->toThrow(UniqueConstraintViolationException::class);

    expect($user->selfContact()->id)->toBe($user->selfContact()->id);
});

it('derives the full name from the name parts, or the organization', function (): void {
    $user = user();
    $base = ['owner_type' => $user->getMorphClass(), 'owner_id' => (string) $user->id];

    expect(ContactModel::query()->create($base + ['honorific_prefix' => 'Dr.', 'given_name' => 'Grace', 'family_name' => 'Hopper'])->full_name)->toBe('Dr. Grace Hopper')
        ->and(ContactModel::query()->create($base + ['kind' => 'organization', 'organization' => 'Acme Inc.'])->full_name)->toBe('Acme Inc.')
        ->and(ContactModel::query()->create($base + ['full_name' => '山田太郎', 'given_name' => 'Taro'])->full_name)->toBe('山田太郎');
});

it('reads its tables from config', function (): void {
    config()->set('callsheet.tables.contacts', 'renamed_contacts');

    expect((new ContactModel)->getTable())->toBe('renamed_contacts')
        ->and((new AddressModel)->getTable())->toBe('callsheet_addresses');
});

it('returns the winning row when another request makes the self card first', function (): void {
    $user = user();
    $winner = (string) str()->ulid();

    // The competing request inserts its self card just before ours does.
    Event::listen(ContactCreatingEvent::class, function () use ($user, $winner): void {
        Tables::db()->table(Tables::name('contacts'))->insertOrIgnore([
            'id' => $winner, 'owner_type' => $user->getMorphClass(), 'owner_id' => (string) $user->id,
            'kind' => 'person', 'self_key' => 'self', 'created_at' => now(), 'updated_at' => now(),
        ]);
    });

    expect($user->selfContact()->id)->toBe($winner);
});
