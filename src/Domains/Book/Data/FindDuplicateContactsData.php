<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * Which book to search for duplicates: a scope's shared book, else the
 * acting user's own; or only the duplicates of one contact, in its book.
 */
final readonly class FindDuplicateContactsData extends Data
{
    public function __construct(
        public ?Model $scope = null,
        public ?ContactModel $contact = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [...Morphs::scopeRules(), 'contact_id' => ['sometimes', 'nullable', 'string', 'size:26']];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     * @return array<array-key, mixed>
     */
    protected static function prepare(array $validated): array
    {
        $contact = is_string($validated['contact_id'] ?? null) ? ContactModel::query()->findOrFail($validated['contact_id']) : null;

        return [...$validated, 'scope' => app(Morphs::class)->scopeFrom($validated), 'contact' => $contact];
    }
}
