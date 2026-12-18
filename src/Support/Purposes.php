<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Illuminate\Validation\Rule;

/**
 * The purposes addresses and contact points may carry, from
 * `callsheet.purposes.{addresses,contact_points}`.
 */
final class Purposes
{
    /**
     * @return list<string>
     */
    public static function of(string $group): array
    {
        $purposes = config('callsheet.purposes.'.$group, []);

        return array_values(array_filter(is_array($purposes) ? $purposes : [], is_string(...)));
    }

    /**
     * Rules for a `purposes` list field.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function rules(string $group, string $key = 'purposes'): array
    {
        return [
            $key => ['sometimes', 'array'],
            $key.'.*' => ['string', 'distinct', Rule::in(self::of($group))],
        ];
    }

    /**
     * Rules for one purpose named in a route or field.
     *
     * @return array<int, mixed>
     */
    public static function one(string $group): array
    {
        return ['required', 'string', Rule::in(self::of($group))];
    }

    /**
     * The union of two purpose lists, in configured order.
     *
     * @param  list<string>  $a
     * @param  list<string>  $b
     * @return list<string>
     */
    public static function union(string $group, array $a, array $b): array
    {
        $all = [...$a, ...$b];
        $ordered = array_values(array_intersect(self::of($group), $all));

        return array_values(array_unique([...$ordered, ...$all]));
    }
}
