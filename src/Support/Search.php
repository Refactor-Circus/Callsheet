<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * LIKE searches where a user's `%` and `_` match literally, escaped with
 * `!` (one escape character every supported database accepts).
 */
final class Search
{
    public static function pattern(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], trim($term)).'%';
    }

    /**
     * Match the term in any of the columns.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<literal-string>  $columns  plain column names, never input
     * @return Builder<TModel>
     */
    public static function any(Builder $query, array $columns, string $term): Builder
    {
        $pattern = self::pattern($term);

        return $query->where(function (Builder $where) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $where->orWhereRaw($column." like ? escape '!'", [$pattern]);
            }
        });
    }
}
