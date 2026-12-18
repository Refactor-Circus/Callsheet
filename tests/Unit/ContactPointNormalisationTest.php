<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\ContactPoint\Enums\ContactPointKind;
use RefactorCircus\Callsheet\Domains\ContactPoint\Services\ContactPointNormaliser;

function normalise(ContactPointKind $kind, string $value, ?string $country = null, ?string $service = null, bool $lenient = false): array
{
    return app(ContactPointNormaliser::class)->normalise($kind, $value, null, $country, null, $service, $lenient)->columns();
}

it('stores phones as E.164 with region, type and extension', function (): void {
    expect(normalise(ContactPointKind::Phone, '(650) 253-0000 ext. 12'))->toMatchArray([
        'value' => '+16502530000',
        'country_code' => 'US',
        'extension' => '12',
        'comparison_key' => '+16502530000x12',
    ])->and(normalise(ContactPointKind::Phone, '030 901820', 'DE'))->toMatchArray(['value' => '+4930901820', 'country_code' => 'DE'])
        ->and(normalise(ContactPointKind::Phone, '+44 7911 123456'))->toMatchArray(['value' => '+447911123456', 'number_type' => 'mobile']);
});

it('reads a national number in the default region', function (): void {
    config()->set('callsheet.contact_points.phone.default_region', 'GB');

    expect(normalise(ContactPointKind::Phone, '020 7946 0018')['value'])->toBe('+442079460018');
});

it('refuses invalid numbers and regions outside the allowed list', function (string $value, array $allowed, string $message): void {
    config()->set('callsheet.contact_points.phone.allowed_regions', $allowed === [] ? null : $allowed);

    try {
        normalise(ContactPointKind::Phone, $value);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toBe(['value' => [__('callsheet::validation.'.$message)]]);
    }
})->with([
    'not a number' => ['call me', [], 'phone_invalid'],
    'too short' => ['+1 650 253', [], 'phone_invalid'],
    'region not allowed' => ['+44 20 7946 0018', ['US', 'CA'], 'phone_region'],
]);

it('keeps an unparseable phone as raw input when lenient', function (): void {
    expect(normalise(ContactPointKind::Phone, 'ask reception', lenient: true))->toMatchArray([
        'value' => null,
        'raw_value' => 'ask reception',
        'is_valid' => false,
    ]);
});

it('keeps the email local part, lower-cases the domain and stores it as IDNA ASCII', function (): void {
    expect(normalise(ContactPointKind::Email, 'Ada.Lovelace@Example.COM'))->toMatchArray([
        'value' => 'Ada.Lovelace@example.com',
        'comparison_key' => 'ada.lovelace@example.com',
    ])->and(normalise(ContactPointKind::Email, 'info@Bücher.de')['value'])->toBe('info@xn--bcher-kva.de');
});

it('refuses an invalid email', function (): void {
    normalise(ContactPointKind::Email, 'not-an-email');
})->throws(ValidationException::class);

it('accepts http and https URLs only, lower-casing scheme and host', function (): void {
    expect(normalise(ContactPointKind::Url, 'HTTPS://Example.COM/About?Q=1')['value'])->toBe('https://example.com/About?Q=1');

    expect(fn () => normalise(ContactPointKind::Url, 'ftp://example.com'))->toThrow(ValidationException::class)
        ->and(fn () => normalise(ContactPointKind::Url, 'javascript:alert(1)'))->toThrow(ValidationException::class);
});

it('stores a handle without its @ under a configured service', function (): void {
    expect(normalise(ContactPointKind::Handle, ' @AdaLovelace ', service: 'GitHub'))->toMatchArray([
        'value' => 'AdaLovelace',
        'service' => 'github',
        'comparison_key' => 'github:adalovelace',
    ]);

    expect(fn () => normalise(ContactPointKind::Handle, 'ada', service: 'myspace'))->toThrow(ValidationException::class);
});
