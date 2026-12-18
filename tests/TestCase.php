<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RefactorCircus\Callsheet\CallsheetServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CallsheetServiceProvider::class,
        ];
    }
}
