<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Enums;

enum VerificationStatus: string
{
    case Verified = 'verified';
    case Corrected = 'corrected';
    case Partial = 'partial';
    case Unverifiable = 'unverifiable';
    case Error = 'error';

    /**
     * Whether readiness counts the address as verified.
     */
    public function isVerified(): bool
    {
        return $this === self::Verified || $this === self::Corrected;
    }
}
