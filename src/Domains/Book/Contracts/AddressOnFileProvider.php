<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Book\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;

/**
 * Read-only addresses from another system of record (an ERP's address on
 * file), listed beside the book with `id: null`. The default lists none.
 */
interface AddressOnFileProvider
{
    /**
     * @return list<ResolvedAddressData>
     */
    public function for(Authenticatable $user, string $purpose): array;
}
