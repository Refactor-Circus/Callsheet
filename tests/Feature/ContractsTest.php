<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Actions\ShowCountryAction;
use RefactorCircus\Callsheet\Domains\Address\Contracts\CountryData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressReadiness;
use RefactorCircus\Callsheet\Tests\Fixtures\InventedCountryData;

beforeEach(function (): void {
    app()->singleton(CountryData::class, InventedCountryData::class);
});

it('validates against a host CountryData', function (): void {
    $address = address(contact(user()), ['country_code' => 'QZ', 'address_line1' => '1 Quux Way', 'locality' => 'Quuxton', 'administrative_area' => 'south', 'postal_code' => '9123']);

    expect($address->administrative_area)->toBe('SO');

    try {
        address(contact(user()), ['country_code' => 'QZ', 'address_line1' => '1 Quux Way', 'locality' => 'Quuxton', 'administrative_area' => 'NO', 'postal_code' => '1234']);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['postal_code'][0])->toBe('The Quux code does not match the format for Quuxland.');
    }

    expect(fn () => address(contact(user()), usAddress()))->toThrow(ValidationException::class);
});

it('reports readiness from a host CountryData', function (): void {
    $issues = app(AddressReadiness::class)->issues(new AddressFieldsData('QZ', null, 'Quuxton', null, '9123', null, '1 Quux Way'), 'shipping');

    expect(array_map(fn (ReadinessIssueData $issue): array => $issue->toArray(), $issues))->toBe([['code' => 'missing', 'field' => 'administrative_area']]);
});

it('shows the host country format', function (): void {
    $country = app(ShowCountryAction::class)->execute('qz');

    expect($country->format->labels['administrative_area'])->toBe('Canton')
        ->and($country->subdivisions)->toHaveCount(2);
});
