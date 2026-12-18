<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Laravel\Passport\Passport;
use RefactorCircus\Callsheet\Domains\Address\Actions\CreateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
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

/**
 * A contact in the owner's book, or shared with a scope.
 *
 * @param  array<string, mixed>  $attributes
 */
function contact(User $owner, array $attributes = [], ?Model $scope = null): ContactModel
{
    return ContactModel::query()->create([
        'owner_type' => $owner->getMorphClass(),
        'owner_id' => (string) $owner->id,
        'scope_type' => $scope?->getMorphClass(),
        'scope_id' => $scope === null ? null : (string) $scope->getKey(),
        'given_name' => 'Grace',
        'family_name' => 'Hopper',
        ...$attributes,
    ]);
}

/**
 * A valid US address's fields, with overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function usAddress(array $overrides = []): array
{
    return [
        'country_code' => 'US',
        'administrative_area' => 'CA',
        'locality' => 'Mountain View',
        'postal_code' => '94043',
        'address_line1' => '1600 Amphitheatre Pkwy',
        ...$overrides,
    ];
}

/**
 * Add an address through the action.
 *
 * @param  array<string, mixed>  $input
 */
function address(ContactModel $contact, array $input = []): AddressModel
{
    return app(CreateAddressAction::class)
        ->execute($contact, CreateAddressData::from($input === [] ? usAddress() : $input));
}
