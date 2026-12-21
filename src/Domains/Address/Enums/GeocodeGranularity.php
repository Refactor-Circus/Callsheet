<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Domains\Address\Enums;

enum GeocodeGranularity: string
{
    case Premise = 'premise';
    case Street = 'street';
    case Locality = 'locality';
    case None = 'none';
}
