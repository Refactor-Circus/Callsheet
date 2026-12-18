<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Keystone\Data\Data;

/**
 * Ids to look up in one call, at most `lookup.max_ids`.
 */
final readonly class LookupData extends Data
{
    /**
     * @param  list<string>  $ids
     */
    public function __construct(public array $ids) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        $max = config('callsheet.lookup.max_ids', 100);

        return [
            'ids' => ['required', 'array', 'min:1', 'max:'.(is_int($max) ? $max : 100)],
            'ids.*' => ['required', 'string', 'max:64'],
        ];
    }

    /**
     * The ids in the order sent, each once.
     *
     * @return list<string>
     */
    public function unique(): array
    {
        return array_values(array_unique($this->ids));
    }
}
