<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Services\DuplicateScoring;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;

function scored(array $first, array $second): array
{
    $make = function (array $spec): ContactModel {
        $contact = new ContactModel(['full_name' => $spec['name'] ?? null, 'organization' => $spec['organization'] ?? null]);
        $contact->setRelation('contactPoints', collect(array_map(
            fn (array $point): ContactPointModel => new ContactPointModel([...$point, 'is_valid' => true]),
            $spec['points'] ?? [],
        )));
        $contact->setRelation('addresses', collect(array_map(
            fn (string $fingerprint): AddressModel => new AddressModel(['fingerprint' => $fingerprint]),
            $spec['fingerprints'] ?? [],
        )));

        return $contact;
    };

    return app(DuplicateScoring::class)->score($make($first), $make($second));
}

it('adds 0.6 for a shared phone or email, 0.4 for an address and 0.3 times the name similarity', function (): void {
    $phone = ['kind' => 'phone', 'value' => '+16502530000', 'comparison_key' => '+16502530000'];
    $email = ['kind' => 'email', 'value' => 'ada@example.com', 'comparison_key' => 'ada@example.com'];

    expect(scored(['name' => 'Ada', 'points' => [$phone]], ['name' => 'Zed', 'points' => [$phone]]))->toMatchArray(['reasons' => ['phone']])
        ->and(scored(['points' => [$email]], ['points' => [$email]]))->toBe(['score' => 0.6, 'reasons' => ['email']])
        ->and(scored(['fingerprints' => ['abc']], ['fingerprints' => ['abc']]))->toBe(['score' => 0.4, 'reasons' => ['address']])
        ->and(scored(['name' => 'Ada Lovelace'], ['name' => 'Ada Lovelace']))->toBe(['score' => 0.3, 'reasons' => ['name']]);
});

it('compares names case-folded and accent-blind', function (): void {
    expect(scored(['name' => 'José Müller'], ['name' => 'JOSE MULLER'])['score'])->toBe(0.3);
});

it('caps the score at 1', function (): void {
    $phone = ['kind' => 'phone', 'value' => '+16502530000', 'comparison_key' => '+16502530000'];
    $email = ['kind' => 'email', 'value' => 'ada@example.com', 'comparison_key' => 'ada@example.com'];

    expect(scored(
        ['name' => 'Ada', 'points' => [$phone, $email], 'fingerprints' => ['abc']],
        ['name' => 'Ada', 'points' => [$phone, $email], 'fingerprints' => ['abc']],
    )['score'])->toBe(1.0);
});
