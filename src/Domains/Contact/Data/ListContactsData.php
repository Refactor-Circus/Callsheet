<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Data;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use RefactorCircus\Callsheet\Domains\Contact\Enums\ContactKind;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;
use RefactorCircus\Keystone\Pagination\Pagination;

/**
 * Filters for the contacts the actor may view: a search, a kind, one
 * scope's shared book, or only the actor's own (`owner=me`).
 */
final readonly class ListContactsData extends Data
{
    public function __construct(
        public ?string $q = null,
        public ?ContactKind $kind = null,
        public ?Model $scope = null,
        public ?string $owner = null,
        public int $perPage = 25,
        public int $page = 1,
    ) {}

    public static function pagination(): Pagination
    {
        return Pagination::pages(default: 25, max: 100);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'q' => ['sometimes', 'nullable', 'string', 'max:191'],
            'kind' => ['sometimes', 'nullable', Rule::enum(ContactKind::class)],
            'owner' => ['sometimes', 'nullable', 'string', 'in:me'],
            ...Morphs::scopeRules(),
        ] + self::pagination()->rules();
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
