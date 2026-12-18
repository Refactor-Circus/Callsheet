<?php

declare(strict_types=1);

use Laravel\Passport\Passport;
use RefactorCircus\Callsheet\Tests\TestCase;
use RefactorCircus\Standards\Pest\ArchPreset;
use Workbench\App\Models\Organization;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

uses(TestCase::class)->in('Feature', 'Unit');

ArchPreset::register();

function user(string $name = 'Ada Lovelace'): User
{
    return UserFactory::new()->create(['name' => $name]);
}

/**
 * Sign a user in to the JSON API's `auth:api` guard with a Passport token.
 */
function signInToApi(?User $user = null): User
{
    $user ??= user();

    Passport::actingAs($user);

    return $user;
}

function organization(string $name = 'Acme'): Organization
{
    return Organization::query()->create(['name' => $name]);
}

function team(?Organization $organization = null, string $name = 'Team', User ...$members): Team
{
    $team = Team::query()->create(['organization_id' => $organization?->id, 'name' => $name]);
    $team->users()->attach(array_map(static fn (User $user): int => $user->id, $members));

    return $team;
}

/**
 * Turn the package's authorization on, as a host has it by default.
 */
function authorizationOn(): void
{
    config()->set('callsheet.authorization', ['enabled' => true]);
}
