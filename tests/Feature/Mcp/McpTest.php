<?php

declare(strict_types=1);

use Illuminate\Testing\Fluent\AssertableJson;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Transport\FakeTransporter;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\CheckAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\CreateAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ListAddressesTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ShowCountryTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\VerifyAddressTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\CallsheetStatsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\LookupContactsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\ResolveAddressTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\SetDefaultAddressTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\CreateContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\ListContactsTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\ShowContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\UpdateContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\AddContactPointTool;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\ListContactPointsTool;
use RefactorCircus\Callsheet\Domains\Interchange\Mcp\Tools\ExportContactsTool;
use RefactorCircus\Callsheet\Domains\Privacy\Mcp\Tools\EraseContactsMatchingTool;
use RefactorCircus\Callsheet\Mcp\CallsheetServer;
use RefactorCircus\Callsheet\Testing\FakeAddressVerifier;
use RefactorCircus\Keystone\Testing\FakePermissions;
use Workbench\App\Models\User;

/**
 * @return list<string>
 */
function offeredTools(): array
{
    return (new CallsheetServer(new FakeTransporter))->createContext()->tools()
        ->map(fn (mixed $tool): string => $tool instanceof Tool ? $tool->name() : '')
        ->filter()
        ->values()
        ->all();
}

it('offers every tool, verify-address only with a driver', function (): void {
    expect(offeredTools())->toContain('list-contacts', 'create-address', 'show-country', 'erase-contacts-matching', 'list-callsheet-history-tool')
        ->not->toContain('verify-address');

    FakeAddressVerifier::install();

    expect(offeredTools())->toContain('verify-address');
});

it('offers the history tool once, only while its flag is on and Callsheet audits', function (): void {
    $server = new CallsheetServer(new FakeTransporter);
    $server->createContext();
    $tools = $server->createContext()->tools()->map(fn (mixed $tool): string => $tool instanceof Tool ? $tool->name() : '')->all();

    expect(array_count_values($tools)['list-callsheet-history-tool'] ?? 0)->toBe(1);

    config()->set('callsheet.keen.history.mcp', false);
    expect(offeredTools())->not->toContain('list-callsheet-history-tool');

    config()->set('callsheet.keen.history.mcp', true);
    config()->set('callsheet.audit.enabled', false);
    expect(offeredTools())->not->toContain('list-callsheet-history-tool');
});

it('creates a contact, adds an address and a phone, and shows it', function (): void {
    $user = user();

    mcpToolAs($user, CreateContactTool::class, ['given_name' => 'Grace', 'family_name' => 'Hopper'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.display_name', 'Grace Hopper')->etc());
    $contactId = ContactModel::query()->sole()->id;

    mcpToolAs($user, CreateAddressTool::class, ['contact_id' => $contactId, ...usAddress(['purposes' => ['shipping']])])->assertOk();
    mcpToolAs($user, AddContactPointTool::class, ['contact_id' => $contactId, 'kind' => 'phone', 'value' => '650 253 0000', 'country' => 'US'])->assertOk();

    mcpToolAs($user, ShowContactTool::class, ['contact_id' => $contactId])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json
            ->where('data.addresses.0.iso_3166_2', 'US-CA')
            ->where('data.contact_points.0.value', '+16502530000')
            ->etc());
});

it('keys address errors by field', function (): void {
    $user = user();
    $contact = contact($user);

    mcpToolAs($user, CreateAddressTool::class, ['contact_id' => $contact->id, ...usAddress(['administrative_area' => 'Narnia'])])
        ->assertHasErrors();
});

it('lists, checks, resolves and shows countries', function (): void {
    $user = user();
    $address = address(contact($user), usAddress(['purposes' => ['shipping']]));

    mcpToolAs($user, ListContactsTool::class)->assertOk();
    mcpToolAs($user, ListAddressesTool::class, ['purpose' => 'shipping'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.0.id', $address->id)->where('meta.on_file', [])->etc());
    mcpToolAs($user, CheckAddressTool::class, usAddress(['postal_code' => '1']))
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.valid', false)->etc());
    mcpToolAs($user, SetDefaultAddressTool::class, ['purpose' => 'shipping', 'address_id' => $address->id])->assertOk();
    mcpToolAs($user, ResolveAddressTool::class, ['purpose' => 'shipping'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.address_id', $address->id)->where('data.source', 'owner')->etc());
    mcpToolAs($user, ShowCountryTool::class, ['country_code' => 'jp'])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.labels.administrative_area', 'Prefecture')->etc());
});

it('masks contact points the actor may not change', function (): void {
    authorizationOn();
    $owner = user('Owner');
    $member = user('Member');
    $shared = contact($owner, [], team(null, 'Team', $owner, $member));
    mcpToolAs($owner, AddContactPointTool::class, ['contact_id' => $shared->id, 'kind' => 'email', 'value' => 'mary@example.com'])->assertOk();

    mcpToolAs($member, ListContactPointsTool::class, ['contact_id' => $shared->id])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.0.value', 'm***@example.com')->etc());
    mcpToolAs($member, UpdateContactTool::class, ['contact_id' => $shared->id, 'label' => 'x'])
        ->assertHasErrors([__('callsheet::authorization.copy_to_edit')]);
});

it('hides another book\'s contact', function (): void {
    authorizationOn();
    $theirs = contact(user('Other'));

    mcpToolAs(user(), ShowContactTool::class, ['contact_id' => $theirs->id])->assertHasErrors(['Not found.']);
    mcpToolAs(user('Third'), LookupContactsTool::class, ['ids' => [$theirs->id]])
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json->where('data.0.status', 'not_found')->etc());
});

it('exports vCard text', function (): void {
    $user = user();
    contact($user, ['full_name' => 'Ada Lovelace']);

    mcpToolAs($user, ExportContactsTool::class)
        ->assertOk()
        ->assertSee('FN:Ada Lovelace');
});

it('erases matching contacts without echoing the identifier', function (): void {
    authorizationOn();
    $user = user();
    $contact = contact($user);
    mcpToolAs($user, AddContactPointTool::class, ['contact_id' => $contact->id, 'kind' => 'email', 'value' => 'subject@example.com'])->assertOk();
    FakePermissions::install()->grant($user, 'callsheet.privacy.erase');

    mcpToolAs($user, EraseContactsMatchingTool::class, ['email' => 'subject@example.com', 'books' => [['book' => 'owner', 'type' => User::class, 'id' => (string) $user->id]]])
        ->assertOk()
        ->assertDontSee('subject@example.com');
});

it('verifies with a driver', function (): void {
    FakeAddressVerifier::install();
    $user = user();
    $address = address(contact($user));

    mcpToolAs($user, VerifyAddressTool::class, ['address_id' => $address->id])->assertOk();
});

it('answers the stats the Atrium widgets read', function (): void {
    $user = user();
    contact($user, ['full_name' => 'Grace Hopper']);
    FakePermissions::install()->grant($user, 'callsheet.stats.view');

    mcpToolAs($user, CallsheetStatsTool::class)
        ->assertOk()
        ->assertStructuredContent(fn (AssertableJson $json): AssertableJson => $json
            ->where('data.contacts_by_scope.0.count', 1)
            ->where('data.recent_contacts.0.display_name', 'Grace Hopper')
            ->where('data.addresses_needing_attention', 0)
            ->where('data.attention_addresses', [])
            ->etc());
});

it('answers empty keyed maps as JSON objects that pass the output schema', function (): void {
    $user = user();
    FakePermissions::install()->grant($user, 'callsheet.stats.view');

    mcpToolAs($user, CheckAddressTool::class, usAddress())
        ->assertOk()
        ->assertSee(['"errors":{}', '"readiness":{}']);
    mcpToolAs($user, CallsheetStatsTool::class)
        ->assertOk()
        ->assertSee(['"addresses_by_country":{}', '"addresses_by_verification":{}', '"contact_points_by_kind":{}']);
});
