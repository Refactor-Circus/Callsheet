<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Verifiers;

use RefactorCircus\Callsheet\Domains\Address\Contracts\AddressVerifier;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressFieldsData;
use RefactorCircus\Callsheet\Domains\Address\Data\AddressVerificationData;
use RefactorCircus\Callsheet\Domains\Address\Enums\VerificationStatus;

/**
 * The default driver: it verifies nothing. It is never called while
 * `callsheet.verification.driver` is null.
 */
final class NullAddressVerifier implements AddressVerifier
{
    public function verify(AddressFieldsData $address, ?string $locale = null): AddressVerificationData
    {
        return new AddressVerificationData(VerificationStatus::Unverifiable, $this->name());
    }

    public function name(): string
    {
        return 'null';
    }
}
