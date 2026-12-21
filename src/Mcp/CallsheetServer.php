<?php

declare(strict_types=1);

namespace RefactorCircus\Callsheet\Mcp;

use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ApplyAddressSuggestionTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\CheckAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\CreateAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\DeleteAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ListAddressesTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ListCountriesTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ShowAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\ShowCountryTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\UpdateAddressTool;
use RefactorCircus\Callsheet\Domains\Address\Mcp\Tools\VerifyAddressTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\CallsheetStatsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\ClearDefaultAddressTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\FindDuplicateContactsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\ListDefaultsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\LookupAddressesTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\LookupContactsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\MergeContactsTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\ResolveAddressTool;
use RefactorCircus\Callsheet\Domains\Book\Mcp\Tools\SetDefaultAddressTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\CopyContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\CreateContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\DeleteContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\ListContactsTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\ShowContactTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\ShowSelfTool;
use RefactorCircus\Callsheet\Domains\Contact\Mcp\Tools\UpdateContactTool;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\AddContactPointTool;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\ListContactPointsTool;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\RemoveContactPointTool;
use RefactorCircus\Callsheet\Domains\ContactPoint\Mcp\Tools\UpdateContactPointTool;
use RefactorCircus\Callsheet\Domains\Interchange\Mcp\Tools\ExportContactsTool;
use RefactorCircus\Callsheet\Domains\Privacy\Mcp\Tools\EraseContactsMatchingTool;
use RefactorCircus\Callsheet\Domains\Privacy\Mcp\Tools\ExportMyDataTool;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Mcp\Server;

#[Name('Callsheet')]
#[Version('1.0.0')]
#[Instructions(
    'An address book: contacts (people and organizations) with postal addresses in any country and phones, emails, URLs and handles. '.
    'Contacts live in an owner\'s book and may be shared with a scope such as a team; a shared contact can be read by its members but must be copied (copy-contact) before they change it. '.
    'Tools take the ids other tools return: contact_id, address_id, contact_point_id. Countries are ISO 3166-1 alpha-2 codes. '.
    'Address rules differ by country, so call show-country before create-address for any country but US and use its subdivision codes. '.
    'Addresses on file elsewhere (meta.on_file, source provider) are read-only and have no id. '.
    'Phone and email values are masked unless you may edit the contact. Each owner keeps a default address per purpose (set-default-address); resolve-address picks the one to use.',
)]
final class CallsheetServer extends Server
{
    /**
     * Every tool the server declares. `createContext()` adds Keen's history
     * tool, and Cortex, when installed, offers them all to its agents.
     * vCard import is a file upload, so HTTP only.
     *
     * @var array<int, class-string<Tool>>
     */
    public const array TOOLS = [
        // Contact
        ListContactsTool::class,
        CreateContactTool::class,
        ShowContactTool::class,
        UpdateContactTool::class,
        DeleteContactTool::class,
        CopyContactTool::class,
        ShowSelfTool::class,

        // ContactPoint
        ListContactPointsTool::class,
        AddContactPointTool::class,
        UpdateContactPointTool::class,
        RemoveContactPointTool::class,

        // Address
        ListAddressesTool::class,
        CreateAddressTool::class,
        ShowAddressTool::class,
        UpdateAddressTool::class,
        DeleteAddressTool::class,
        CheckAddressTool::class,
        VerifyAddressTool::class,
        ApplyAddressSuggestionTool::class,
        ListCountriesTool::class,
        ShowCountryTool::class,

        // Book
        LookupContactsTool::class,
        LookupAddressesTool::class,
        FindDuplicateContactsTool::class,
        MergeContactsTool::class,
        ListDefaultsTool::class,
        SetDefaultAddressTool::class,
        ClearDefaultAddressTool::class,
        ResolveAddressTool::class,
        CallsheetStatsTool::class,

        // Interchange
        ExportContactsTool::class,

        // Privacy
        ExportMyDataTool::class,
        EraseContactsMatchingTool::class,
    ];

    /**
     * @var array<int, class-string<Tool>|Tool>
     */
    protected array $tools = self::TOOLS;

    /**
     * The declared tools plus `list-callsheet-history-tool` while
     * `callsheet.keen.history.mcp` is `true` and Callsheet audits, decided
     * again for every context (assigned from `TOOLS`, so it is added once).
     */
    public function createContext(): ServerContext
    {
        $this->tools = [...self::TOOLS, ...Keen::historyTools('callsheet')];

        return parent::createContext();
    }
}
