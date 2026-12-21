<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;

/**
 * Clear a holder's default for a purpose; the holder is the acting user
 * unless named.
 */
final readonly class ClearDefaultAddressData extends Data
{
    public function __construct(
        public string $purpose,
        public ?Model $holder = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return ['purpose' => Purposes::one('addresses'), ...Morphs::holderRules()];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        return [...$validated, 'holder' => app(Morphs::class)->holderFrom($validated)];
    }
}
