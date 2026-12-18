<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * Where a copy goes: the actor's own book, or one of the actor's scopes,
 * with an optional new label.
 */
final readonly class CopyContactData extends Data
{
    public function __construct(
        public ?Model $scope = null,
        public ?string $label = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [...Morphs::scopeRules(), 'label' => ['sometimes', 'nullable', 'string', 'max:255']];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        return [...$validated, 'scope' => app(Morphs::class)->scopeFrom($validated)];
    }
}
