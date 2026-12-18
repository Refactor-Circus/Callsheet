<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Keystone\Data\Data;

/**
 * Merge contacts into a survivor. `fields` picks, per field, which
 * contact's value the survivor keeps (`{"given_name": "<contact id>"}`);
 * unpicked fields keep the survivor's.
 */
final readonly class MergeContactsData extends Data
{
    /**
     * @param  list<string>  $mergedIds
     * @param  array<string, string>  $fields
     */
    public function __construct(
        public string $survivorId,
        public array $mergedIds,
        public array $fields = [],
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            'survivor_id' => ['required', 'string', 'size:26'],
            'merged_ids' => ['required', 'array', 'min:1', 'max:50'],
            'merged_ids.*' => ['string', 'size:26', 'distinct', 'different:survivor_id'],
            'fields' => ['sometimes', 'array:'.implode(',', self::pickable())],
            'fields.*' => ['string', 'size:26'],
        ];
    }

    /**
     * The fields a merge may pick.
     *
     * @return list<string>
     */
    public static function pickable(): array
    {
        return [...ContactModel::NAME_FIELDS, 'label', 'note', 'kind'];
    }
}
