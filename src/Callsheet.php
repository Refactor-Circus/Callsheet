<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet;

use Illuminate\Database\Eloquent\Model;
use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressFormatter;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormatOptionsData;
use RefactorCircus\Callsheet\Domains\Address\Data\FormattedAddressData;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Services\SelfCards;

/**
 * The PHP entry point: thin calls into the services and actions that do the
 * work, which work without it.
 */
final class Callsheet
{
    /**
     * The owner's self card, made on first use.
     */
    public function selfContact(Model $owner): ContactModel
    {
        return app(SelfCards::class)->for($owner);
    }

    /**
     * Format an address the way its country writes it.
     */
    public function format(AddressFieldsData $address, ?FormatOptionsData $options = null): FormattedAddressData
    {
        return app(AddressFormatter::class)->format($address, $options ?? new FormatOptionsData);
    }
}
