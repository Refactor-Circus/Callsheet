<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Support\Policies;

use RefactorCircus\Callsheet\Support\Visibility;
use RefactorCircus\Keystone\Policies\Policy as KeystonePolicy;

/**
 * Shared base of the bundled policies, registered from
 * `callsheet.policies`. Children (addresses, contact points) ask about their
 * contact with `allowsOn()`, so they follow whichever contact policy is
 * registered.
 */
abstract class Policy extends KeystonePolicy
{
    protected function visibility(): Visibility
    {
        return app(Visibility::class);
    }
}
