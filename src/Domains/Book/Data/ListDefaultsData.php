<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * Whose defaults to list: a named holder, else the acting user.
 */
final readonly class ListDefaultsData extends Data
{
    public function __construct(public ?Model $holder = null) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return Morphs::holderRules();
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
