<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Services\AddressFingerprint;

it('hashes the folded postal fields in order with SHA-256', function (): void {
    $address = new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1600 Amphitheatre Pkwy');

    expect(AddressFingerprint::of($address))
        ->toBe(hash('sha256', implode("\x1F", ['us', 'ca', 'mountain view', '', '94043', '', '1600 amphitheatre pkwy', '', ''])));
});

it('pins known digests, a non-Latin address included', function (AddressFieldsData $address, string $digest): void {
    expect(AddressFingerprint::of($address))->toBe($digest);
})->with([
    'US' => [new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1600 Amphitheatre Pkwy'), 'eba0999ea0cea8b677c1c8cf524871bff2d5eaee3848c803ff7b670e4ab6553c'],
    'JP' => [new AddressFieldsData('JP', '13', '渋谷区', null, '150-0002', null, '渋谷2-21-1', locale: 'ja'), 'f4c83a3bc61e02df89d2164a5f8cd3e8b62a5775dc41a9fbf6906ed34158c728'],
]);

it('folds case, trims and collapses whitespace, and normalises to NFC', function (): void {
    $plain = new AddressFieldsData('DE', null, 'München', null, '80331', null, 'Marienplatz 1');
    $messy = new AddressFieldsData('de', null, "  MU\u{0308}NCHEN ", null, '80331', null, "Marienplatz   1\t");

    expect(AddressFingerprint::of($messy))->toBe(AddressFingerprint::of($plain));
});

it('hashes empty and missing fields alike, and ignores recipient, organization and locale', function (): void {
    $bare = new AddressFieldsData('GB', null, 'London', null, 'SW1A 1AA', null, '10 Downing Street');
    $dressed = new AddressFieldsData('GB', '', 'London', '', 'SW1A 1AA', '', '10 Downing Street', '', null, 'HM Government', 'The Prime Minister', 'en');

    expect(AddressFingerprint::of($dressed))->toBe(AddressFingerprint::of($bare));
});

it('changes when a postal field changes', function (): void {
    $one = new AddressFieldsData('US', 'CA', 'Mountain View', null, '94043', null, '1600 Amphitheatre Pkwy');

    expect(AddressFingerprint::of($one->with(['address_line2' => 'Suite 5'])))->not->toBe(AddressFingerprint::of($one));
});
