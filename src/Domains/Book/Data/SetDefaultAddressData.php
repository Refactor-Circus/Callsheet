<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Callsheet\Support\Purposes;
use RefactorCircus\Keystone\Data\Data;

/**
 * Make an address a holder's default for a purpose. The holder is the
 * acting user unless `holder_type` and `holder_id` name another owner or a
 * scope.
 */
final readonly class SetDefaultAddressData extends Data
{
    public function __construct(
        public string $purpose,
        public string $addressId,
        public ?Model $holder = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'purpose' => Purposes::one('addresses'),
            'address_id' => ['required', 'string', 'size:26'],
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
