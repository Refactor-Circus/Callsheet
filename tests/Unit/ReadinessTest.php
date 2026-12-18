<?php

declare(strict_types=1);

use Illuminate\Validation\ValidationException;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\ReadinessIssueData;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressReadiness;

function issues(AddressFieldsData $address, string $purpose = 'shipping'): array
{
    return array_map(static fn (ReadinessIssueData $issue): array => $issue->toArray(), app(AddressReadiness::class)->issues($address, $purpose));
}

it('is ready when the country rules are met', function (AddressFieldsData $address): void {
    expect(issues($address))->toBe([]);
})->with([
    'US' => [new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1600 Amphitheatre Pkwy')],
    'GB, no administrative area' => [new AddressFieldsData('GB', null, 'London', null, 'SW1A 2AA', null, '10 Downing Street')],
    'JP' => [new AddressFieldsData('JP', '13', '渋谷区', null, '150-0002', null, '渋谷2-21-1', locale: 'ja')],
    'HK, no postal code' => [new AddressFieldsData('HK', 'Kowloon', 'Mong Kok', null, null, null, '1 Nathan Road')],
]);

it('lists missing, invalid, unverified and country issues in a stable order', function (): void {
    config()->set('callsheet.readiness.purposes.shipping.require', ['address_line2', 'verified']);

    expect(issues(new AddressFieldsData('US', null, 'Mountain View', null, 'ABCDE', null, '1600 Amphitheatre Pkwy')))->toBe([
        ['code' => 'missing', 'field' => 'administrative_area'],
        ['code' => 'missing', 'field' => 'address_line2'],
        ['code' => 'invalid', 'field' => 'postal_code'],
        ['code' => 'unverified', 'field' => null],
    ])->and(issues(new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1 Main St'), 'billing'))->toBe([]);

    config()->set('callsheet.countries.allowed', ['US']);

    expect(issues(new AddressFieldsData('GB', null, 'London', null, 'SW1A 2AA', null, '10 Downing Street'), 'billing'))
        ->toBe([['code' => 'country_not_allowed', 'field' => 'country_code']]);
});

it('throws on {purpose}_address with the issues in words', function (): void {
    try {
        app(AddressReadiness::class)->assertReady(new AddressFieldsData('JP', null, null, null, null, null, null), 'shipping');
        $this->fail('Expected a validation error.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey('shipping_address')
            ->and($exception->errors()['shipping_address'][0])->toStartWith('The shipping address is not ready: ')
            ->toContain('Prefecture is missing');
    }
});
