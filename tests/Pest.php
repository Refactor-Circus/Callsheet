<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use Laravel\Passport\Passport;
use RefactorCircus\Callsheet\Domains\Address\Actions\CreateAddressAction;
use RefactorCircus\Callsheet\Domains\Address\Data\CreateAddressData;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;
use RefactorCircus\Callsheet\Tests\PennantTestCase;
use RefactorCircus\Callsheet\Tests\TestCase;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\Keystone\Testing\Parity;
use Workbench\App\Models\Organization;
use Workbench\App\Models\Team;
use Workbench\App\Models\User;
use Workbench\Database\Factories\UserFactory;

uses(TestCase::class)->in('Feature', 'Unit');
uses(PennantTestCase::class)->in('Pennant');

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

/**
 * Call a Callsheet tool through the server, checking its output against
 * the declared schema.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpTool(string $tool, array $arguments = []): TestResponse
{
    return McpTools::call(CallsheetServer::class, $tool, $arguments);
}

/**
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpToolAs(Authenticatable $user, string $tool, array $arguments = []): TestResponse
{
    test()->actingAs($user);

    return mcpTool($tool, $arguments);
}

/**
 * Actions deliberately missing from a surface.
 */
const PARITY_EXCEPTIONS = [
    // PHP only: the sole writer of contact-point verification, for a host's
    // own verification flow (Guardian mirroring is host glue).
    'RecordContactPointVerificationAction' => ['http', 'mcp'],
    // PHP and Artisan only (callsheet:erase-owner): account deletion.
    'EraseOwnerDataAction' => ['http', 'mcp'],
    // PHP and Impex only: one row of a migration or sync.
    'ImportContactAction' => ['http', 'mcp'],
    // Artisan only (callsheet:prune), on a schedule.
    'PruneContactsAction' => ['http', 'mcp'],
    // PHP only (the Callsheet facade's format()); check-address and every
    // resource carry formatted lines.
    'FormatAddressAction' => ['http', 'mcp'],
    // A file upload: HTTP (and Atrium) only.
    'ImportVCardAction' => ['mcp'],
];

/**
 * Actions missing from a surface, keyed by surface.
 *
 * @return array<string, array<int, string>>
 */
function parityGaps(): array
{
    $root = dirname(__DIR__).'/src';

    return Parity::gaps($root.'/Domains/*/Actions/*.php', [
        'http' => $root.'/Domains/*/Http/Requests/*.php',
        'mcp' => $root.'/Domains/*/Mcp/Requests/*.php',
    ], PARITY_EXCEPTIONS);
}
