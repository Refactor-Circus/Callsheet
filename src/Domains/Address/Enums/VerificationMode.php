<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Enums;

enum VerificationMode: string
{
    case Off = 'off';
    case AfterCommit = 'after_commit';
    case Inline = 'inline';
}
