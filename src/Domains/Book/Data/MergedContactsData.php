<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Data;

use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

/**
 * The surviving contact and where every merged record went: merged contact
 * id => survivor id, and address or contact point id => the id it lives on
 * as (itself when moved, the survivor's twin when collapsed).
 */
final readonly class MergedContactsData
{
    /**
     * @param  array<string, string>  $idMap
     */
    public function __construct(
        public ContactModel $survivor,
        public array $idMap,
    ) {}
}
