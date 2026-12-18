<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \RefactorCircus\Callsheet\Callsheet
 */
class Callsheet extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \RefactorCircus\Callsheet\Callsheet::class;
    }
}
