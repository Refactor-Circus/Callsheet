<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use Illuminate\Database\Eloquent\Model;

/**
 * One id's answer in a lookup: `ok` with the record, `not_found` (missing
 * or outside the actor's books), or `forbidden` (visible in the book but
 * refused by a host policy).
 */
final readonly class LookupRowData
{
    public function __construct(
        public string $id,
        public string $status,
        public ?Model $model = null,
    ) {}
}
