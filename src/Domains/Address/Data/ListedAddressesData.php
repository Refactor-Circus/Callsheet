<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Data;

use Illuminate\Pagination\LengthAwarePaginator;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Book\Data\ResolvedAddressData;

/**
 * A page of addresses, and the host's read-only addresses on file for the
 * purpose asked about.
 */
final readonly class ListedAddressesData
{
    /**
     * @param  LengthAwarePaginator<int, AddressModel>  $page
     * @param  list<ResolvedAddressData>  $onFile
     */
    public function __construct(
        public LengthAwarePaginator $page,
        public array $onFile = [],
    ) {}
}
