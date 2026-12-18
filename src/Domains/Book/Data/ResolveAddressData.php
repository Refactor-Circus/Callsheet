<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;

/**
 * Which address to use for a purpose: an explicit one, else the holder's
 * (by default the user's) default, else the host's first address on file.
 */
final readonly class ResolveAddressData extends Data
{
    public function __construct(
        public string $purpose,
        public ?string $addressId = null,
        public ?Model $holder = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'purpose' => Purposes::one('addresses'),
            'address_id' => ['sometimes', 'nullable', 'string', 'size:26'],
            ...Morphs::holderRules(),
        ];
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
