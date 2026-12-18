<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Enums;

enum PhoneFormat: string
{
    case E164 = 'e164';
    case International = 'international';
    case National = 'national';
    case Rfc3966 = 'rfc3966';
}
