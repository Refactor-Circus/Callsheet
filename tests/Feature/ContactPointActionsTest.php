<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\AddContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RecordContactPointVerificationAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\RemoveContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Actions\UpdateContactPointAction;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\AddContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\RecordContactPointVerificationData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Data\UpdateContactPointData;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;

function point(ContactModel $contact, array $input): ContactPointModel
{
    return app(AddContactPointAction::class)->execute($contact, AddContactPointData::from($input));
}

it('reads a phone in the region of the contact\'s first address', function (): void {
    $contact = contact(user());
    address($contact, ['country_code' => 'GB', 'locality' => 'London', 'postal_code' => 'SW1A 2AA', 'address_line1' => '10 Downing Street']);

    expect(point($contact, ['kind' => 'phone', 'value' => '020 7946 0018'])->value)->toBe('+442079460018');
});

it('returns the existing point for the same value, unioning purposes', function (): void {
    $contact = contact(user());

    $first = point($contact, ['kind' => 'email', 'value' => 'ada@example.com', 'purposes' => ['work']]);
    $again = point($contact, ['kind' => 'email', 'value' => 'ADA@Example.com', 'purposes' => ['home']]);

    expect($again->id)->toBe($first->id)
        ->and($again->purposes)->toBe(['home', 'work'])
        ->and(ContactPointModel::query()->count())->toBe(1);
});

it('keeps one primary per contact, kind and purpose', function (): void {
    $contact = contact(user());

    $first = point($contact, ['kind' => 'phone', 'value' => '+16502530000', 'purposes' => ['work'], 'primary' => true]);
    $email = point($contact, ['kind' => 'email', 'value' => 'ada@example.com', 'purposes' => ['work'], 'primary' => true]);
    $second = point($contact, ['kind' => 'phone', 'value' => '+16502530001', 'purposes' => ['work', 'mobile'], 'primary' => true]);
    $home = point($contact, ['kind' => 'phone', 'value' => '+16502530002', 'purposes' => ['home'], 'primary' => true]);

    expect($first->refresh()->is_primary)->toBeFalse()
        ->and($second->refresh()->is_primary)->toBeTrue()
        ->and($email->refresh()->is_primary)->toBeTrue()
        ->and($home->refresh()->is_primary)->toBeTrue();
});

it('records verification, and clears it when the value changes', function (): void {
    $point = point(contact(user()), ['kind' => 'email', 'value' => 'ada@example.com']);

    app(RecordContactPointVerificationAction::class)->execute($point, RecordContactPointVerificationData::from(['verified_at' => '2026-12-01 10:00:00', 'source' => 'guardian']));

    expect($point->refresh()->verified_at?->toDateTimeString())->toBe('2026-12-01 10:00:00')
        ->and($point->verification_source)->toBe('guardian');

    app(UpdateContactPointAction::class)->execute($point, UpdateContactPointData::from(['label' => 'Main']));

    expect($point->refresh()->verified_at)->not->toBeNull();

    app(UpdateContactPointAction::class)->execute($point, UpdateContactPointData::from(['value' => 'ada@lovelace.dev']));

    expect($point->refresh()->value)->toBe('ada@lovelace.dev')
        ->and($point->verified_at)->toBeNull()
        ->and($point->verification_source)->toBeNull();
});

it('refuses an update to a value the contact already has', function (): void {
    $contact = contact(user());
    point($contact, ['kind' => 'email', 'value' => 'ada@example.com']);
    $other = point($contact, ['kind' => 'email', 'value' => 'grace@example.com']);

    app(UpdateContactPointAction::class)->execute($other, UpdateContactPointData::from(['value' => 'Ada@example.com']));
})->throws(ValidationException::class);

it('removes a point', function (): void {
    $point = point(contact(user()), ['kind' => 'url', 'value' => 'https://example.com']);

    app(RemoveContactPointAction::class)->execute($point);

    expect(ContactPointModel::query()->count())->toBe(0);
});
