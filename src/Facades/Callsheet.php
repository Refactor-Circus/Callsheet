<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Facades;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Facade;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;

/**
 * @method static ContactModel selfContact(Model $owner)
 * @method static FormattedAddressData format(AddressFieldsData $address, ?FormatOptionsData $options = null)
 *
 * @see \RefactorCircus\Callsheet\Callsheet
 */
final class Callsheet extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Callsheet\Callsheet::class;
    }
}
