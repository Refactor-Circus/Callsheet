<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use RefactorCircus\Callsheet\Exceptions\UnexpectedResultException;

/**
 * Types an action's `execute()` result where one action reuses another
 * (`execute()` is untyped by design: each action's `handle()` declares its
 * own signature).
 */
final class Results
{
    /**
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return T
     */
    public static function of(mixed $result, string $type): object
    {
        return $result instanceof $type ? $result : throw UnexpectedResultException::expected($type, $result);
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $type
     * @return list<T>
     */
    public static function listOf(mixed $result, string $type): array
    {
        return array_values(array_filter(is_array($result) ? $result : [], static fn (mixed $item): bool => $item instanceof $type));
    }
}
