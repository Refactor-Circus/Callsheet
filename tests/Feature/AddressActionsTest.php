<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Actions\ApplyAddressSuggestionAction;
use RefactorCircus\Callsheet\Domains\Address\Actions\DeleteAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Actions\UpdateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Actions\VerifyAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;
use RefactorCircus\Callsheet\Domains\Address\Data\UpdateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Enums\GeocodeGranularity;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;
use RefactorCircus\Callsheet\Domains\Address\Exceptions\VerifierNotConfiguredException;
use RefactorCircus\Callsheet\Domains\Address\Jobs\VerifyAddressJob;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Actions\SetDefaultAddressAction;
use RefactorCircus\Callsheet\Domains\Book\Data\SetDefaultAddressData;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressClearedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Testing\FakeAddressVerifier;

function verified(array $overrides = []): AddressVerificationData
{
    return new AddressVerificationData(...[
        'status' => VerificationStatus::Verified,
        'provider' => 'fake',
        'granularity' => GeocodeGranularity::Premise,
        'latitude' => 37.4220,
        'longitude' => -122.0841,
        'reference' => 'ref-1',
        ...$overrides,
    ]);
}

it('stores the same address in two books as two rows, verified independently', function (): void {
    $ada = contact(user('Ada'));
    $bob = contact(user('Bob'));
    $fake = FakeAddressVerifier::install()->returns(verified());

    $first = address($ada);
    $second = address($bob);

    expect($first->id)->not->toBe($second->id)
        ->and($first->fingerprint)->toBe($second->fingerprint)
        ->and(AddressModel::query()->count())->toBe(2);

    app(VerifyAddressAction::class)->execute($first);

    expect($first->refresh()->verification_status)->toBe(VerificationStatus::Verified)
        ->and($first->latitude)->not->toBeNull()
        ->and($second->refresh()->verification_status)->toBeNull()
        ->and($second->latitude)->toBeNull()
        ->and($fake->calls)->toHaveCount(1);
});

it('returns the existing address for the same fingerprint, unioning purposes', function (): void {
    $contact = contact(user());

    $first = address($contact, usAddress(['purposes' => ['shipping'], 'label' => 'Office']));
    $again = address($contact, usAddress(['locality' => '  mountain   VIEW ', 'purposes' => ['billing']]));

    expect($again->id)->toBe($first->id)
        ->and($again->purposes)->toBe(['shipping', 'billing'])
        ->and($again->label)->toBe('Office')
        ->and(AddressModel::query()->count())->toBe(1);

    expect(address($contact, usAddress(['label' => null]))->label)->toBeNull();
});

it('checks the fields against the country rules on create', function (array $input, string $key): void {
    expect(fn () => address(contact(user()), $input))->toThrow(ValidationException::class);

    try {
        address(contact(user()), $input);
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($key);
    }
})->with([
    'missing state' => [usAddress(['administrative_area' => null]), 'administrative_area'],
    'bad zip' => [usAddress(['postal_code' => 'ABCDE']), 'postal_code'],
    'unknown state' => [usAddress(['administrative_area' => 'Narnia']), 'administrative_area'],
    'unused field' => [usAddress(['sorting_code' => 'X1']), 'sorting_code'],
    'unknown country' => [usAddress(['country_code' => 'XX']), 'country_code'],
]);

it('stores a subdivision named in full as its code', function (): void {
    expect(address(contact(user()), usAddress(['administrative_area' => 'california']))->administrative_area)->toBe('CA');
});

it('drops unused fields while validation.unused_fields is drop', function (): void {
    config()->set('callsheet.validation.unused_fields', 'drop');

    expect(address(contact(user()), usAddress(['sorting_code' => 'X1']))->sorting_code)->toBeNull();
});

it('edits in place, clearing verification when a postal field changes', function (): void {
    FakeAddressVerifier::install()->returns(verified());
    $address = address(contact(user()), usAddress(['label' => 'HQ']));
    app(VerifyAddressAction::class)->execute($address);
    $update = app(UpdateAddressAction::class);

    $update->execute($address, UpdateAddressData::from(['label' => 'Head office']));

    expect($address->refresh()->label)->toBe('Head office')
        ->and($address->verification_status)->toBe(VerificationStatus::Verified);

    $fingerprint = $address->fingerprint;
    $update->execute($address, UpdateAddressData::from(['address_line2' => 'Bldg 40', 'label' => null]));

    expect($address->refresh()->address_line2)->toBe('Bldg 40')
        ->and($address->label)->toBeNull()
        ->and($address->fingerprint)->not->toBe($fingerprint)
        ->and($address->verification_status)->toBeNull()
        ->and($address->latitude)->toBeNull()
        ->and($address->id)->toBe(AddressModel::query()->sole()->id);
});

it('refuses an update that collides with a sibling address', function (): void {
    $contact = contact(user());
    address($contact);
    $other = address($contact, usAddress(['address_line1' => '1 Infinite Loop', 'locality' => 'Cupertino', 'postal_code' => '95014']));

    try {
        app(UpdateAddressAction::class)->execute($other, UpdateAddressData::from(usAddress()));
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['address' => [__('callsheet::validation.duplicate_address')]]);
    }
});

it('clears the defaults pointing at a deleted address, each with its own event', function (): void {
    Event::fake([DefaultAddressClearedActionEvent::class]);
    $user = user();
    $address = address(contact($user), usAddress(['purposes' => ['shipping', 'billing']]));

    foreach (['shipping', 'billing'] as $purpose) {
        app(SetDefaultAddressAction::class)->execute($user, SetDefaultAddressData::from(['purpose' => $purpose, 'address_id' => $address->id]));
    }

    app(DeleteAddressAction::class)->execute($address);

    expect(DefaultAddressModel::query()->count())->toBe(0)
        ->and(AddressModel::query()->count())->toBe(0);
    Event::assertDispatchedTimes(DefaultAddressClearedActionEvent::class, 2);
});

it('never calls the driver while verification is off', function (): void {
    $fake = FakeAddressVerifier::install();
    config()->set('callsheet.verification.mode', 'off');

    address(contact(user()));

    expect($fake->calls)->toBe([]);
});

it('queues verification after commit', function (): void {
    Queue::fake();
    FakeAddressVerifier::install();
    config()->set(['callsheet.verification.mode' => 'after_commit', 'callsheet.verification.queue' => 'addresses']);

    $address = address(contact(user()));

    Queue::assertPushedOn('addresses', VerifyAddressJob::class, fn (VerifyAddressJob $job): bool => $job->addressId === $address->id);
});

it('verifies inline and stores the result, suggestion included', function (): void {
    FakeAddressVerifier::install()->returns(verified([
        'status' => VerificationStatus::Corrected,
        'suggestion' => new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043-1351', null, '1600 Amphitheatre Parkway'),
        'isResidential' => false,
    ]));
    config()->set('callsheet.verification.mode', 'inline');

    $address = address(contact(user()))->refresh();

    expect($address->verification_status)->toBe(VerificationStatus::Corrected)
        ->and($address->verification_provider)->toBe('fake')
        ->and($address->verification_reference)->toBe('ref-1')
        ->and($address->verification_suggestion)->toMatchArray(['postal_code' => '94043-1351'])
        ->and($address->is_residential)->toBeFalse()
        ->and($address->geocode_granularity)->toBe(GeocodeGranularity::Premise)
        ->and($address->address_line1)->toBe('1600 Amphitheatre Pkwy');

    app(ApplyAddressSuggestionAction::class)->execute($address);

    expect($address->refresh()->address_line1)->toBe('1600 Amphitheatre Parkway')
        ->and($address->postal_code)->toBe('94043-1351')
        ->and($address->verification_status)->toBe(VerificationStatus::Verified)
        ->and($address->verification_suggestion)->toBeNull();
});

it('stores an error and keeps the write when the driver throws', function (string $mode): void {
    Log::spy();
    FakeAddressVerifier::install()->returns(new RuntimeException('provider down'));
    config()->set('callsheet.verification.mode', $mode);

    $address = address(contact(user()));

    if ($mode === 'after_commit') {
        // The sync queue ran the job; the create stands either way.
        expect($address->exists)->toBeTrue();
    }

    expect($address->refresh()->verification_status)->toBe(VerificationStatus::Error);
    Log::shouldHaveReceived('warning')->once();
})->with(['inline', 'after_commit']);

it('refuses to verify without a driver', function (): void {
    app(VerifyAddressAction::class)->execute(address(contact(user())));
})->throws(VerifierNotConfiguredException::class);

it('refuses to apply a suggestion that is not there', function (): void {
    app(ApplyAddressSuggestionAction::class)->execute(address(contact(user())));
})->throws(ValidationException::class);
