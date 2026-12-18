<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support;

use Closure;
use Illuminate\Validation\ValidationException;

/**
 * Runs a step for one item of a nested list and re-keys its validation
 * errors under the item (`addresses.0.postal_code`), so a client sees which
 * item failed.
 */
final class NestedErrors
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $step
     * @return TResult
     *
     * @throws ValidationException
     */
    public static function under(string $prefix, Closure $step): mixed
    {
        try {
            return $step();
        } catch (ValidationException $exception) {
            $messages = [];

            foreach ($exception->errors() as $key => $errors) {
                $messages[$prefix.$key] = $errors;
            }

            throw ValidationException::withMessages($messages);
        }
    }
}
