<?php

declare(strict_types=1);

use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressDeletedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressSuggestionAppliedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Events\AddressVerifiedActionEvent;
use RefactorCircus\Callsheet\Domains\Address\Models\AddressModel;
use RefactorCircus\Callsheet\Domains\Address\Policies\AddressPolicy;
use RefactorCircus\Callsheet\Domains\Book\Events\ContactsMergedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressClearedActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Events\DefaultAddressSetActionEvent;
use RefactorCircus\Callsheet\Domains\Book\Models\DefaultAddressModel;
use RefactorCircus\Callsheet\Domains\Book\Policies\DefaultAddressPolicy;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCopiedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactCreatedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactDeletedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Events\ContactUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\Contact\Models\ContactModel;
use RefactorCircus\Callsheet\Domains\Contact\Policies\ContactPolicy;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointAddedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointRemovedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Events\ContactPointUpdatedActionEvent;
use RefactorCircus\Callsheet\Domains\ContactPoint\Models\ContactPointModel;
use RefactorCircus\Callsheet\Domains\ContactPoint\Policies\ContactPointPolicy;
use RefactorCircus\Callsheet\Domains\Interchange\Events\ContactsExportedActionEvent;
use RefactorCircus\Callsheet\Domains\Interchange\Events\VCardImportedActionEvent;

return [

    /*
    |--------------------------------------------------------------------------
    | Owners and Scopes
    |--------------------------------------------------------------------------
    |
    | The models that own an address book (owners: people, usually your
    | User model) and the models a contact can be shared with (scopes: the
    | levels of your tree, such as teams and organizations, implementing
    | Keystone's Authorization\Contracts\Scope). Keyed by the alias stored in
    | the `*_type` columns and named in API and MCP calls. Nothing outside
    | these lists can be reached through them, so a caller can never make
    | the package load an arbitrary class.
    |
    */

    'owners' => [
        // 'user' => App\Models\User::class,
    ],

    'scopes' => [
        // 'team' => App\Models\Team::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tables
    |--------------------------------------------------------------------------
    |
    | The table each of Callsheet's records lives in. Set these before
    | running the migrations: the migrations, models and queries all read
    | them. A published config that lists only some tables keeps the
    | defaults for the rest.
    |
    */

    'tables' => [
        'contacts' => 'callsheet_contacts',
        'addresses' => 'callsheet_addresses',
        'defaults' => 'callsheet_defaults',
        'contact_points' => 'callsheet_contact_points',
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | The connection Callsheet's tables live on (CALLSHEET_DB_CONNECTION).
    | Null uses the application's default. Owners and scopes are referenced
    | by alias and key, never by foreign key, so the tables may sit on their
    | own database; text search across host tables then stops working.
    |
    */

    'database' => [
        'connection' => env('CALLSHEET_DB_CONNECTION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | JSON API
    |--------------------------------------------------------------------------
    |
    | Every address book operation over HTTP.
    |
    | enabled:    On by default (CALLSHEET_ROUTES_ENABLED). False registers
    |             no route at all.
    | prefix:     The URL prefix every route sits under.
    | middleware: ['api', 'auth:api'] by default: callers sign in through
    |             Laravel Passport. To keep another guard replace it, e.g.
    |             ['api', 'auth:sanctum']. Always keep an authentication
    |             middleware: address books hold personal data.
    |
    */

    'routes' => [
        'enabled' => filter_var(env('CALLSHEET_ROUTES_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'prefix' => 'callsheet',
        'middleware' => ['api', 'auth:api'],
    ],

    /*
    |--------------------------------------------------------------------------
    | MCP Server
    |--------------------------------------------------------------------------
    |
    | The same operations as MCP tools for agents.
    |
    | web.enabled:    On by default (CALLSHEET_MCP_WEB_ENABLED), at web.route.
    | web.middleware: ['api', 'auth:api'] by default. Always keep an
    |                 authentication middleware.
    | local.enabled:  On only when APP_ENV is `local`
    |                 (CALLSHEET_MCP_LOCAL_ENABLED): `php artisan mcp:start
    |                 callsheet`. It runs as no user; keep it to development.
    |
    */

    'mcp' => [
        'web' => [
            'enabled' => filter_var(env('CALLSHEET_MCP_WEB_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'route' => 'mcp/callsheet',
            'middleware' => ['api', 'auth:api'],
        ],
        'local' => [
            'enabled' => filter_var(env('CALLSHEET_MCP_LOCAL_ENABLED', env('APP_ENV') === 'local'), FILTER_VALIDATE_BOOLEAN),
            'handle' => 'callsheet',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Authorization
    |--------------------------------------------------------------------------
    |
    | Whether the JSON API and MCP tools check Callsheet's policies and the
    | callsheet.* abilities.
    |
    | enabled: On by default (CALLSHEET_AUTHORIZATION_ENABLED). Every call
    |          acts as the signed-in user, who owns the contacts they create
    |          and sees only their own book and the books shared with their
    |          scopes. Off, every signed-in caller may read and change every
    |          book. Turn it off only for trusted server-to-server use.
    |
    */

    'authorization' => [
        'enabled' => filter_var(env('CALLSHEET_AUTHORIZATION_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | The policy the Gate uses for each model. Addresses, contact points and
    | defaults follow their contact. Point a model at your own class to
    | replace its policy.
    |
    */

    'policies' => [
        ContactModel::class => ContactPolicy::class,
        AddressModel::class => AddressPolicy::class,
        ContactPointModel::class => ContactPointPolicy::class,
        DefaultAddressModel::class => DefaultAddressPolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Sharing
    |--------------------------------------------------------------------------
    |
    | A contact with a scope is shared with the members of that scope, as the
    | host's AddressBookScopes binding answers them.
    |
    | include_parent_scopes: false by default. True also shows a member the
    |                        contacts shared with their scopes' parents (a
    |                        team member sees their organization's book).
    | members_can_edit:      false by default: only the owner (or the
    |                        callsheet.contacts.update ability) edits a
    |                        shared contact, and members copy it into their
    |                        own book to change it. True lets every member
    |                        edit it.
    |
    */

    'sharing' => [
        'include_parent_scopes' => false,
        'members_can_edit' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Purposes
    |--------------------------------------------------------------------------
    |
    | The purposes an address or contact point may carry (vCard TYPE
    | parameters). An empty set means "general". Add your own, such as
    | 'dropship'.
    |
    */

    'purposes' => [
        'addresses' => ['shipping', 'billing'],
        'contact_points' => ['home', 'work', 'mobile', 'fax', 'sms', 'main'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    |
    | require_matching_purpose: true by default: the default address for a
    |                           purpose must carry that purpose, or none.
    |
    */

    'defaults' => [
        'require_matching_purpose' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Countries
    |--------------------------------------------------------------------------
    |
    | allowed: null allows every country the address data knows; a list of
    |          ISO 3166-1 alpha-2 codes restricts addresses to those.
    | default: the country a form starts with, or null.
    |
    */

    'countries' => [
        'allowed' => null,
        'default' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    |
    | unused_fields: 'reject' (default) answers 422 when a field the
    |                country does not use is filled; 'drop' clears it.
    |
    */

    'validation' => [
        'unused_fields' => 'reject',
    ],

    /*
    |--------------------------------------------------------------------------
    | Readiness
    |--------------------------------------------------------------------------
    |
    | What an address needs, beyond its country's required fields, before it
    | is used for a purpose. Each purpose lists extra field names, or
    | 'verified' to require a verified or corrected address.
    |
    */

    'readiness' => [
        'purposes' => [
            'shipping' => ['require' => []],
            'billing' => ['require' => []],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Formatting
    |--------------------------------------------------------------------------
    |
    | origin_country: the country labels are posted from; a label to another
    |                 country adds the destination country. Null treats
    |                 every label as international.
    | locale:         the locale country names are shown in; null uses the
    |                 application locale.
    |
    */

    'formatting' => [
        'origin_country' => null,
        'locale' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Contact Points
    |--------------------------------------------------------------------------
    |
    | phone.default_region:  the region a national number is read in when
    |                        neither the input nor the contact's first
    |                        address names one (ISO 3166-1 alpha-2).
    | phone.allowed_regions: null allows every region; a list restricts.
    | email.validation:      Laravel email validation styles; ['rfc'] by
    |                        default, add 'dns' to check the domain.
    | handle.services:       the services a handle may name.
    |
    */

    'contact_points' => [
        'phone' => [
            'default_region' => 'US',
            'allowed_regions' => null,
        ],
        'email' => [
            'validation' => ['rfc'],
        ],
        'handle' => [
            'services' => ['x', 'linkedin', 'github', 'mastodon', 'bluesky', 'instagram', 'facebook', 'telegram', 'whatsapp', 'signal', 'skype', 'other'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Optional Fields
    |--------------------------------------------------------------------------
    |
    | note: false by default (data minimisation). True stores a free-text
    |       note on contacts; the note is redacted from the audit log.
    |
    */

    'fields' => [
        'note' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Address Verification and Geocoding
    |--------------------------------------------------------------------------
    |
    | Advisory: verification never blocks or changes a write. Results are
    | stored with their provider; only an explicit "apply suggestion"
    | changes the address.
    |
    | driver:          null (default) verifies nothing; a class implementing
    |                  Address\Contracts\AddressVerifier.
    | mode:            'off' (default), 'after_commit' (a queued job after
    |                  each create and update) or 'inline' (synchronous,
    |                  with the result in the response's meta.verification).
    | queue:           the queue the job runs on; null is the default queue.
    | timeout_seconds: the inline budget; a slower driver is recorded as
    |                  an error.
    |
    */

    'verification' => [
        'driver' => null,
        'mode' => 'off',
        'queue' => null,
        'timeout_seconds' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Duplicates
    |--------------------------------------------------------------------------
    |
    | on_create: 'suggest' (default) lists likely duplicates in the create
    |            response; 'off' skips the search. Create never reuses an
    |            existing contact.
    | threshold: the score (0-1) a pair needs to be listed.
    |
    */

    'duplicates' => [
        'on_create' => 'suggest',
        'threshold' => 0.6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Lookup
    |--------------------------------------------------------------------------
    |
    | max_ids: the most ids one bulk lookup takes.
    |
    */

    'lookup' => [
        'max_ids' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | vCard
    |--------------------------------------------------------------------------
    |
    | enabled:   true by default: vCard 4.0 / jCard export and vCard 3.0/4.0
    |            import. False answers 404 on those routes.
    | max_cards: the most cards one import reads.
    | max_bytes: the largest file one import reads.
    |
    */

    'vcard' => [
        'enabled' => true,
        'max_cards' => 1000,
        'max_bytes' => 5 * 1024 * 1024,
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | contacts_inactive_days: null (default) keeps contacts until deleted. A
    |                         number lets `callsheet:prune` delete contacts
    |                         not updated or used for that many days. Self
    |                         cards are never pruned.
    |
    */

    'retention' => [
        'contacts_inactive_days' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit
    |--------------------------------------------------------------------------
    |
    | refactor-circus/keen records every change.
    |
    | enabled: true by default (CALLSHEET_AUDIT_ENABLED). False keeps
    |          Callsheet out of the audit log.
    | pii:     'redact' (default): entries about contacts, addresses and
    |          contact points record ids, kinds and which fields changed,
    |          never names, addresses or contact values. The redaction is
    |          scoped to Callsheet's models, so other packages' fields of the
    |          same name are unaffected. 'full' records values; use it only
    |          with a lawful basis, since the audit log is append-only and
    |          cannot be erased.
    |
    | With Laravel Pennant, `audit.enabled` is only the starting value of the
    | `callsheet.keen` flag, which then decides, for everyone.
    |
    */

    'audit' => [
        'enabled' => filter_var(env('CALLSHEET_AUDIT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'pii' => 'redact',
    ],

    /*
    |--------------------------------------------------------------------------
    | Spotlight
    |--------------------------------------------------------------------------
    |
    | refactor-circus/spotlight, the suite's analytics, tracks these events
    | for signed-in users when it is installed. Without it, nothing reads
    | this section.
    |
    | enabled: On by default (CALLSHEET_SPOTLIGHT_ENABLED). With Laravel Pennant
    |          this is only the starting value of `callsheet.spotlight`.
    | events:  The events to track, by class, and the name of each in your
    |          analytics. Each stores the keys of its models and its enums,
    |          numbers and booleans, never text. Remove a line to stop
    |          tracking it, or add any other event of Callsheet's, such as a
    |          failed one (`...FailedActionEvent`). `spotlight.events` in
    |          Spotlight's own config wins over this list.
    |
    */

    'spotlight' => [
        'enabled' => filter_var(env('CALLSHEET_SPOTLIGHT_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'events' => [
            ContactCreatedActionEvent::class => 'Contact Created',
            ContactUpdatedActionEvent::class => 'Contact Updated',
            ContactDeletedActionEvent::class => 'Contact Deleted',
            ContactCopiedActionEvent::class => 'Contact Copied',
            ContactsMergedActionEvent::class => 'Contacts Merged',
            ContactPointAddedActionEvent::class => 'Contact Point Added',
            ContactPointUpdatedActionEvent::class => 'Contact Point Updated',
            ContactPointRemovedActionEvent::class => 'Contact Point Removed',
            AddressCreatedActionEvent::class => 'Address Created',
            AddressUpdatedActionEvent::class => 'Address Updated',
            AddressDeletedActionEvent::class => 'Address Deleted',
            AddressVerifiedActionEvent::class => 'Address Verified',
            AddressSuggestionAppliedActionEvent::class => 'Address Suggestion Applied',
            DefaultAddressSetActionEvent::class => 'Default Address Set',
            DefaultAddressClearedActionEvent::class => 'Default Address Cleared',
            VCardImportedActionEvent::class => 'vCard Imported',
            ContactsExportedActionEvent::class => 'Contacts Exported',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Keen history
    |--------------------------------------------------------------------------
    |
    | Where Callsheet serves its audit history, read by Keen. Each flag is
    | read strictly: only the boolean true serves. The host's
    | keen.history.enabled switches every package's history off.
    |
    | history.routes: true by default (CALLSHEET_KEEN_HISTORY_ROUTES).
    |                 GET {prefix}/history (callsheet.history.index), behind
    |                 routes.middleware, so keep auth:api there.
    | history.mcp:    true by default (CALLSHEET_KEEN_HISTORY_MCP). The
    |                 list-callsheet-history-tool on Callsheet's MCP server,
    |                 while audit.enabled is on.
    |
    | Security: one record's history needs view on it, the whole history
    | the callsheet.audit.view ability; guests are always refused.
    |
    */

    'keen' => [
        'history' => [
            'routes' => filter_var(env('CALLSHEET_KEEN_HISTORY_ROUTES', true), FILTER_VALIDATE_BOOLEAN),
            'mcp' => filter_var(env('CALLSHEET_KEEN_HISTORY_MCP', true), FILTER_VALIDATE_BOOLEAN),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cortex
    |--------------------------------------------------------------------------
    |
    | When refactor-circus/cortex is installed it pulls Callsheet's MCP
    | server into its registry, with tools named callsheet__{tool}.
    | Callsheet calls nothing of Cortex's; Cortex reads this section.
    |
    | enabled: true by default (CALLSHEET_CORTEX_ENABLED).
    | server:  the server's name in Cortex.
    | tools:   null offers every tool; a list of tool names offers only those.
    | tags:    the tags the tools are grouped under.
    |
    */

    'cortex' => [
        'enabled' => filter_var(env('CALLSHEET_CORTEX_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'server' => 'callsheet',
        'tools' => null,
        'tags' => ['callsheet'],
    ],

];
