<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\ContactPoint\Enums;

enum ContactPointKind: string
{
    case Phone = 'phone';
    case Email = 'email';
    case Url = 'url';
    case Handle = 'handle';
}
