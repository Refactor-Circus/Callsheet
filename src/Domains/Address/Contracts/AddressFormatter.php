<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Contracts;

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;

/**
 * Formats an address the way its country writes it.
 */
interface AddressFormatter
{
    public function format(AddressFieldsData $address, FormatOptionsData $options): FormattedAddressData;
}
