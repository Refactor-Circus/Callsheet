<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Contact\Enums;

enum ContactKind: string
{
    case Person = 'person';
    case Organization = 'organization';
}
