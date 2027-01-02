<div align="center">
    <h1>Callsheet</h1>
</div>

<p align="center">
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/v/refactor-circus/callsheet.svg?style=flat-square" alt="Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/php-v/refactor-circus/callsheet.svg?style=flat-square" alt="PHP from Packagist"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://badge.laravel.cloud/badge/refactor-circus/callsheet?style=flat" alt="Laravel versions"></a>
    <a href="https://github.com/refactor-circus/callsheet/actions"><img alt="GitHub Workflow Status (main)" src="https://img.shields.io/github/actions/workflow/status/refactor-circus/callsheet/tests.yml?branch=main&label=Tests&style=flat-square"></a>
    <a href="https://packagist.org/packages/refactor-circus/callsheet"><img src="https://img.shields.io/packagist/dt/refactor-circus/callsheet.svg?style=flat-square" alt="Total Downloads"></a>
</p>

Address book for Laravel: contacts, international postal addresses and contact points, with vCard interchange, duplicates and privacy tooling

Callsheet is a Laravel address book: contacts (people and organizations) with postal addresses in any country, and phones, emails, URLs and handles. Each owner (a user) keeps a private book and can share contacts with a scope such as a team. Addresses are validated and formatted per country from CLDR and Google's address metadata, phones are stored as E.164, and every write goes through one action that the PHP API, the JSON API and the MCP server share.

- **International addresses:** per-country required fields, subdivisions (states, prefectures, provinces with their ISO 3166-2 codes), postal code patterns and postal labels.
- **Contact points:** phones parsed and stored as E.164 with their type, emails normalised (IDNA), URLs and handles, one primary per kind and purpose.
- **Default addresses and resolution:** a default per purpose (shipping, billing...) per owner or scope, and a flat, versioned snapshot to copy onto an order.
- **Sharing:** contacts shared with a scope are readable by its members and copied before they are changed.
- **Duplicates and merge**, **vCard 3.0/4.0 import and vCard 4.0 / jCard export**, **privacy tooling** (subject export, erasure, retention) and **advisory verification** through a driver you choose.

## API + MCP

Every use case is an action in `src/Domains/*/Actions`. The JSON API (`/callsheet/...`) and the MCP server (`callsheet`) call the same actions with the same Data objects, answer in the same shape, and are checked for parity in the test suite.

## Installation

```bash
composer require refactor-circus/callsheet
php artisan vendor:publish --tag="callsheet-config"
php artisan vendor:publish --tag="callsheet-migrations"
php artisan migrate
```

Publish the translations with `--tag="callsheet-lang"`, or everything at once with `--tag="callsheet"`.

Callsheet depends on `refactor-circus/keystone` (actions, data, authorization, MCP plumbing) and `refactor-circus/keen` (the audit log), plus `commerceguys/addressing`, `giggsey/libphonenumber-for-php-lite` and `sabre/vobject`, which it reaches only through its own contracts.

### Owners and scopes

Add `HasAddressBook` to the models that own contacts, usually your `User`, and `HasSharedAddressBook` to the models contacts are shared with, such as `Team`:

```php
use RefactorCircus\Callsheet\Domains\Contact\Concerns\HasAddressBook;

class User extends Authenticatable
{
    use HasAddressBook;
}
```

List them in `callsheet.owners` and `callsheet.scopes` under the aliases API callers use (`owner_type: user`, `scope_type: team`). Tell Callsheet which scopes a user belongs to by binding `AddressBookScopes`:

```php
use RefactorCircus\Callsheet\Domains\Book\Contracts\AddressBookScopes;

$this->app->scoped(AddressBookScopes::class, TeamAddressBookScopes::class);
```

`scopesFor($user)` answers the scopes whose shared contacts the user sees; `defaultScope($user)` the scope a contact is shared with when a caller asks to share without naming one. With Roster installed, answer `Roster::organization($user)` and `Roster::team($user)`.

### Authentication (Laravel Passport)

The routes use `['api', 'auth:api']` by default (`callsheet.routes.middleware`). Callsheet does not install Passport; any guard that resolves a user works.

## Using the address book

```php
use RefactorCircus\Callsheet\Domains\Contact\Actions\CreateContactAction;
use RefactorCircus\Callsheet\Domains\Contact\Data\CreateContactData;

$contact = app(CreateContactAction::class)->execute($user, CreateContactData::from([
    'given_name' => 'Grace',
    'family_name' => 'Hopper',
    'addresses' => [[
        'country_code' => 'US',
        'address_line1' => '1600 Amphitheatre Pkwy',
        'locality' => 'Mountain View',
        'administrative_area' => 'CA',
        'postal_code' => '94043',
        'purposes' => ['shipping'],
    ]],
    'contact_points' => [['kind' => 'phone', 'value' => '(650) 253-0000', 'country' => 'US', 'purposes' => ['work']]],
]));
```

Every action validates through its Data object (`Data::from()` throws a field-keyed `ValidationException`), writes in one transaction on Callsheet's connection, and fires a starting and a finished event. `$user->selfContact()` (or `Callsheet::selfContact($user)`) returns the owner's own card, created on first use.

## International addresses

Addresses use the generic field set of `commerceguys/addressing`: `country_code` (ISO 3166-1 alpha-2), `administrative_area`, `locality`, `dependent_locality`, `postal_code`, `sorting_code`, `address_line1..3`, `organization`, `recipient` and `locale`. Which fields a country uses and requires, what its subdivision field is called and the postal code pattern come from the country data, so clients build forms from `GET /countries/{code}` (or `show-country`) rather than hard-coding them.

- Subdivisions are stored as the country's code (`CA`, `東京都` or its Latin `Tokyo` with `locale: ja-Latn`), and answered with `iso_3166_2` (`US-CA`, `JP-13`).
- A field the country does not use is rejected (`validation.unused_fields: reject`) or dropped (`drop`).
- `callsheet.countries.allowed` limits the countries accepted.
- `Callsheet::format($fields)` and every address resource answer a single line, lines and the postal label, uppercased where the country's post wants it.
- `AddressReadiness` checks an address is complete for a purpose (`readiness.purposes.shipping.require`), for checkout.

Read [docs/addresses-and-countries.md](docs/addresses-and-countries.md) for the details and for swapping the country data.

## Contact points

Phones are parsed with the contact's country (or `contact_points.phone.default_region`), stored as E.164 with their number type, and compared by that value; emails are lower-cased and their domain IDNA-encoded; URLs keep only http(s). Adding a point the contact already has returns the existing one. A shared contact's values are masked (`m***@example.com`, `+1 ••• ••• 0123`) for viewers who may not edit it. See [docs/contact-points.md](docs/contact-points.md).

## Default addresses and resolution

An owner, or a scope, keeps one default address per purpose (`PUT /defaults/{purpose}`). `ResolveAddressAction` picks the address to use for a purpose: the one asked for (if the user may see it), else the user's default, else the scope's, else a read-only address on file elsewhere from an `AddressOnFileProvider` you bind (an ERP, for example). It answers a flat `AddressSnapshotData` (`v: 1`, with the formatted label) to copy onto an order, and stamps the contact's `last_used_at`.

With Polycart, keep `{address_id}` in cart `meta.callsheet.{purpose}`; at checkout resolve it, call `AddressReadiness::assertReady($resolved, $purpose)` and freeze `AddressSnapshotData::fromResolved($resolved)` onto the order. Listen for `ContactsMergedActionEvent` to repoint carts at the survivor's addresses.

## Verification (what is, and isn't, the address book's job)

Callsheet validates addresses against country rules itself. Checking that an address exists, or geocoding it, is a provider's job: set `verification.driver` to a class implementing `AddressVerifier` and `verification.mode` to `after_commit` (a queued job after each write) or `inline`. Results are advisory: they are stored with their provider and never block or change a write; `apply-address-suggestion` adopts a suggested correction. With no driver, `POST /addresses/{address}/verify` answers 409. Callsheet ships only the null driver; see [docs/verification-drivers.md](docs/verification-drivers.md) for writing one and for provider terms.

Contact-point verification is recorded, not performed: `RecordContactPointVerificationAction` is the only writer of `verified_at` and `verification_source`. To mirror Guardian, listen for its verified-destination confirmation and call that action with `source: 'guardian'` on the self card's matching point; Guardian stays authoritative for approval destinations, so bind its `ApprovalDestinations` to read nothing from the address book, or, if you choose, a verified self-card point.

## Teams, organizations and sharing

A contact belongs to its owner's book. Giving it a `scope_type` and `scope_id` shares it with that scope's members, who can read it and copy it (`POST /contacts/{contact}/copy`) into their own book; changing it answers 403 with "copy it to your own address book" unless `sharing.members_can_edit` is on. A contact in a book the user cannot see answers 404. See [docs/sharing-and-visibility.md](docs/sharing-and-visibility.md).

## Duplicates

Creating a contact never merges it, but answers `possible_duplicates` (`duplicates.on_create: suggest`). `GET /contacts/duplicates` scores pairs on name (or organization), email, phone and address; `POST /contacts/merge` moves addresses and contact points onto the survivor (identical ones collapse, verified data wins), repoints defaults and answers an id map.

## vCard

`GET /contacts/export` answers vCard 4.0 (`text/vcard`) or jCard (`format=jcard`, `application/vcard+json`); `GET /contacts/{contact}` with `Accept: text/vcard` answers one card. `POST /contacts/import` reads a vCard 3.0 or 4.0 file (up to `vcard.max_cards` cards and `vcard.max_bytes`), keyed by each card's UID so importing twice changes nothing, and counts the properties it does not keep. See [docs/importing.md](docs/importing.md) for vCard and for `ImportContactAction`, which an Impex flow calls row by row:

```php
Flow::batch($rows)->using(ImportContactAction::class);
```

## Privacy

- `GET /self/export` (`export-my-data`) answers everything the book holds about the user, as JSON and vCard.
- `EraseOwnerDataAction` and `php artisan callsheet:erase-owner {type} {id}` erase an owner's data in one transaction; call it from account deletion.
- `POST /privacy/erase-matching` erases, in the books named, the contacts carrying a data subject's email or phone; it needs `callsheet.privacy.erase` in each book and never echoes the identifier.
- `php artisan callsheet:prune` deletes contacts unused for `retention.contacts_inactive_days` and clears verification results past their retention.
- `callsheet.fields.note` is off by default, and the audit log never records names, addresses or contact values while `audit.pii` is `redact`.

See [docs/privacy.md](docs/privacy.md).

## JSON API

All routes sit under `callsheet.routes.prefix` (`/callsheet`) with names `callsheet.*`; set `callsheet.routes.enabled` to false to drop them.

| Method | Path | Does |
|---|---|---|
| GET, POST | `/contacts` | List (`q`, `kind`, `owner=me`, `scope_type`+`scope_id`, paginated) or create |
| GET, PATCH, DELETE | `/contacts/{contact}` | Show (also as vCard), update, delete |
| POST | `/contacts/{contact}/copy` | Copy into your book |
| POST | `/contacts/lookup`, `/addresses/lookup` | One row per id: `ok`, `not_found` or `forbidden` |
| GET | `/contacts/duplicates` | Likely duplicates |
| POST | `/contacts/merge` | Merge into a survivor |
| GET, POST | `/contacts/export`, `/contacts/import` | vCard / jCard |
| GET, POST | `/contacts/{contact}/contact-points` | List, add |
| PATCH, DELETE | `/contact-points/{point}` | Update, remove |
| GET | `/addresses` | Addresses you may use (`purpose`, `q`), default first, `meta.on_file` |
| POST | `/contacts/{contact}/addresses` | Add an address |
| GET, PATCH, DELETE | `/addresses/{address}` | Show, update, delete |
| POST | `/addresses/check` | Validate without saving |
| POST | `/addresses/{address}/verify`, `/apply-suggestion` | Verify now (409 without a driver), adopt the suggestion |
| GET | `/defaults` | Your defaults (or a holder's) |
| PUT, DELETE | `/defaults/{purpose}` | Set, clear |
| GET | `/resolve/{purpose}` | The snapshot to use |
| GET | `/self`, `/self/export` | Your card, your data |
| POST | `/privacy/erase-matching` | Erasure by identifier |
| GET | `/countries`, `/countries/{code}` | Countries, a country's format |
| GET | `/stats` | Counts, contacts by scope, recent contacts, addresses needing attention (`callsheet.stats.view`) |
| GET | `/history` | The audit log (Keen), while `keen.history.routes` is on |

### Authorization

With `callsheet.authorization.enabled` on (the default) a guest gets 401, a record in another book 404, and a refused change 403. Policies live in `callsheet.policies` and can be swapped. Own-book use needs no ability; these reach further:

| Ability | Allows | Granted to |
|---|---|---|
| `callsheet.contacts.view` | View others' contacts in a scope or everywhere | admin |
| `callsheet.contacts.update` | Edit others' contacts, addresses and contact points | admin |
| `callsheet.contacts.delete` | Delete others' contacts | admin |
| `callsheet.defaults.manage` | Set or clear another holder's defaults | admin |
| `callsheet.contacts.merge` | Merge contacts in a shared book you don't own | admin |
| `callsheet.privacy.erase` | Erase matching contacts in a book | admin |
| `callsheet.stats.view` | `GET /stats` | admin, member |
| `callsheet.audit.view` | The whole history | admin |

## MCP server

`Mcp\CallsheetServer` serves a tool per routed action over the web at `callsheet.mcp.web.route` and locally with `php artisan mcp:start callsheet`: `list-contacts`, `show-contact`, `create-contact`, `update-contact`, `delete-contact`, `copy-contact`, `lookup-contacts`, `find-duplicate-contacts`, `merge-contacts`, `list-addresses`, `show-address`, `lookup-addresses`, `create-address`, `update-address`, `delete-address`, `check-address`, `verify-address` (only while a driver is set), `apply-address-suggestion`, `list-countries`, `show-country`, `list-defaults`, `set-default-address`, `clear-default-address`, `resolve-address`, `list-contact-points`, `add-contact-point`, `update-contact-point`, `remove-contact-point`, `show-self`, `export-my-data`, `export-contacts`, `erase-contacts-matching` and `callsheet-stats`. `list-callsheet-history-tool` (Keen's) joins them while `keen.history.mcp` is on and Callsheet audits. Every tool declares its output schema and answers in the JSON API's shape.

## Cortex

With `refactor-circus/cortex` installed, the `cortex` config section lets Cortex pull the server as `callsheet`, with tools named `callsheet__{tool}`.

## OpenAPI and TypeScript client

`openapi.json`, committed at the package root, is the OpenAPI 3.1 document of the JSON API (version 1.0.0, one operation per `callsheet.*` API route, `operationId` = route name; Keen's `callsheet.history.index` and the MCP server are not in it). Its paths are relative to your `routes.prefix` (the document's server is `/callsheet`).

`client/` is `@refactor-circus/callsheet-client`, a typed [openapi-fetch](https://openapi-ts.dev/openapi-fetch/) client generated from it:

```ts
import { createCallsheetClient } from '@refactor-circus/callsheet-client';

const callsheet = createCallsheetClient({ baseUrl: 'https://app.test/callsheet', credentials: 'include' });

const { data } = await callsheet.GET('/contacts', { params: { query: { q: 'grace', per_page: 10 } } });
await callsheet.PUT('/defaults/{purpose}', { params: { path: { purpose: 'shipping' } }, body: { address_id: '01j…' } });
```

It exports `createCallsheetClient`, `CallsheetClient`, `CallsheetClientOptions`, `CallsheetSchemas` and the generated `paths` and `components` types. Contributors regenerate the document and the client with `composer client:generate` (Node required); `client/openapi.sha256` stamps the document the client was generated from, and `composer test` fails, without Node, when either is stale.

## Atrium module

Callsheet ships its Atrium front end as a JavaScript module, built into `dist/atrium/` (committed, so hosts never run Node) and declared in `composer.json`:

```json
"extra": {
    "atrium": {
        "key": "callsheet",
        "scripts": ["dist/atrium/atrium.js"],
        "styles": ["dist/atrium/atrium.css"],
        "integration": "dist/atrium/integration.json"
    }
}
```

With Atrium v2 installed (2.1 or later: the module is built against the Atrium SDK's shared module API `2.0`), `php artisan atrium:discover` finds it and Atrium injects the script and stylesheet while the `callsheet` integration is active. Callsheet has no Composer dependency on Atrium. Its pages call the JSON API, so `callsheet.routes.enabled` must stay on.

The manifest, `atrium/src/integration.json` (validated against Atrium's schema and copied to `dist/atrium/integration.json` by the build), declares the `callsheet.atrium` feature, two nav items in a *Contacts* group, and:

| Screen | Path | Shows |
|---|---|---|
| `callsheet.contacts` | `/callsheet/contacts` | The contacts you may view, searched and filtered by kind |
| `callsheet.contact-new` | `/callsheet/contacts/new` | A new contact, with likely duplicates listed |
| `callsheet.contact` | `/callsheet/contacts/:contact` | A contact: details, addresses and defaults, contact points (masked as the API masks them), duplicates and merge |
| `callsheet.address-new` | `/callsheet/contacts/:contact/addresses/new` | The country-driven address form |
| `callsheet.address` | `/callsheet/addresses/:address` | An address: postal label, verification, suggestion, edit |
| `callsheet.addresses` | `/callsheet/addresses` | Addresses by purpose, with the read-only addresses on file |
| `callsheet.interchange` | `/callsheet/interchange` | vCard / jCard export and vCard import |

The address form renders only the fields the chosen country uses (from `/countries/{code}`), labelled and required as the country's format says. The purposes offered come from `callsheet.purposes.addresses` and `callsheet.purposes.contact_points`, read through the screens' options.

Its widgets, `callsheet.contacts-by-scope`, `callsheet.recent-changes` and `callsheet.addresses-needing-attention`, share one `/stats` request per dashboard load (so need `callsheet.stats.view`); the `callsheet` search source finds contacts in ⌘K. The screens target WCAG 2.2 AA: every control is labelled, required fields are marked, statuses are words as well as colours, and outcomes are announced in `status` and `alert` regions.

Contributors edit the Vue sources in `atrium/` (not in the dist archive) and rebuild with pnpm:

```bash
cd atrium
pnpm install
pnpm typecheck && pnpm test && pnpm build
```

`dist/atrium/build.json` records a hash of the sources; `composer test` fails when `dist/atrium` is older than them, and CI rebuilds and diffs.

## Sources and history

Keen records each change with the surface it came through (`web`, `api`, `mcp`, `cortex`, `import`, `cli`, `code`). Records are named without personal data (a contact by its label or kind and short id, an address by label or purpose and country). Callsheet serves its history through Keen at `GET /callsheet/history` and `list-callsheet-history-tool`: one record's history to whoever may view it, the whole log with `callsheet.audit.view`, never to a guest. `keen.history.routes` and `keen.history.mcp` (on by default; only the boolean `true` serves) turn each off, and the host's `keen.history.enabled` turns all packages' history off. `audit.enabled: false` keeps Callsheet out of the log. While `audit.pii` is `redact`, Keen redacts Callsheet's personal fields in entries about its contacts, addresses and contact points only.

## Events

Each action fires a `...ingActionEvent` before and a `...edActionEvent` after it commits; each model fires one class per Eloquent hook. See [docs/events.md](docs/events.md).

## Package layout

```
src/
  Domains/
    Contact/       contacts, the self card, sharing
    Address/       addresses, countries, formatting, verification
    ContactPoint/  phones, emails, URLs, handles
    Book/          defaults, resolution, lookups, duplicates, merge, stats
    Interchange/   vCard / jCard, row import
    Privacy/       subject export, erasure, retention commands
  Support/         adapters for the address, phone and vCard libraries
  Mcp/             the server and shared MCP request
```

## Features

Each of these can be turned on and off. With [Laravel Pennant](https://laravel.com/docs/pennant) installed the flag decides, for everyone or for one user, and the config switch is only its starting value: once Pennant has stored a flag, change the flag and not the config. Without Pennant the config switch decides.

| Flag | Config switch in `config/callsheet.php` | Default | What it covers |
|---|---|---|---|
| `callsheet.api` | `routes.enabled` | on | The JSON API |
| `callsheet.mcp` | `mcp.web.enabled` | on | The web MCP server |
| `callsheet.history.api` | `keen.history.routes` | on | The route that lists this package's history, served through Keen |
| `callsheet.history.mcp` | `keen.history.mcp` | on | The history tool on the MCP server |
| `callsheet.cortex` | `cortex.enabled` | on | Offering the MCP server and its tools to agents, with Cortex installed. One value for everyone |
| `callsheet.vcard` | `vcard.enabled` | on | vCard import and export |
| `callsheet.keen` | `audit.enabled` | on | Keen recording this package's changes, and serving their history. One value for everyone |
| `callsheet.spotlight` | `spotlight.enabled` | on | Tracking this package's events with Spotlight, when it is installed |

`Feature::for(null)->activate('callsheet.api')` sets a flag for everyone, and `Feature::for($user)->activate(...)` for one user. Pennant's own `database` store keeps what it has already given each user, so there also call `Feature::activateForEveryone('callsheet.api')`. With Pennant every route is registered and answers 404 while its flag is off. A flag says whether a feature exists; permissions still decide who may use it.

## Failed actions and analytics

Every action that fires an event when it starts and when it finishes also fires one when it fails: `...FailedActionEvent`, named after the starting event. It carries the exception first, then what the starting event carried, and the exception still reaches the caller. Failed events fire at once, not after a commit, since the action's own work was rolled back.

```php
use RefactorCircus\Callsheet\Domains\Address\Events\AddressCreatingFailedActionEvent;

Event::listen(function (AddressCreatingFailedActionEvent $event): void {
    report_to_ops($event->exception);
});
```

An exception often cannot be serialized, so in a queued listener copy what you need from it first. Listen for every failure in the suite with `RefactorCircus\Keystone\Contracts\ActionFailedEvent`.

With `keen.failures` on, [Keen](https://github.com/Refactor-Circus/Keen) records failed actions in the audit log too, without the message or the input.

With [Spotlight](https://github.com/Refactor-Circus/Spotlight) installed, the events named in `callsheet.spotlight.events` are tracked for signed-in users. Set `CALLSHEET_SPOTLIGHT_ENABLED=false`, or turn off the `callsheet.spotlight` flag, to stop. Callsheet does not require Spotlight.

## Testing

```bash
composer test
```

runs Pint, PHPStan at level max, type coverage and Pest.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Thank you for considering contributing to Callsheet! Please review our [contributing guide](.github/CONTRIBUTING.md) to get started.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Jay Fletcher](https://github.com/refactor-circus)
- [All Contributors](../../contributors)

## License

Callsheet is open-sourced software licensed under the [MIT license](LICENSE.md).
