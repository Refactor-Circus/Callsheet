<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Contracts;

use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;

/**
 * An address verification and geocoding driver (USPS, Google Address
 * Validation, Loqate, Smarty). Its answer is advice: stored with its
 * provenance, never applied to the user's fields by itself. A driver may
 * throw; the failure is recorded as `error` and never fails the write.
 */
interface AddressVerifier
{
    public function verify(AddressFieldsData $address, ?string $locale = null): AddressVerificationData;

    /**
     * The provider's name, stored as the result's provenance.
     */
    public function name(): string;
}
