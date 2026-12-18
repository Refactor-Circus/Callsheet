<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Interchange\Data;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Support\Morphs;
use RefactorCircus\Keystone\Data\Data;

/**
 * Which contacts to export, and as what: `vcard` (vCard 4.0) or `jcard`.
 */
final readonly class ExportContactsData extends Data
{
    /**
     * @param  list<string>|null  $ids
     */
    public function __construct(
        public string $format = 'vcard',
        public ?string $q = null,
        public ?Model $scope = null,
        public ?array $ids = null,
        public ?string $owner = null,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'format' => ['sometimes', 'string', 'in:vcard,jcard'],
            'q' => ['sometimes', 'nullable', 'string', 'max:191'],
            'owner' => ['sometimes', 'nullable', 'string', 'in:me'],
            'ids' => ['sometimes', 'nullable', 'array', 'max:1000'],
            'ids.*' => ['string', 'max:64'],
            ...Morphs::scopeRules(),
        ];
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
