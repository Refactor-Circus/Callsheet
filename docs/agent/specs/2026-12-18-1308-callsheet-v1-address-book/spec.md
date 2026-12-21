# Callsheet v1 address book

Contacts, international postal addresses and contact points for the suite. Derived from the approved draft (revision 2, working name "Addressbook"); see shape.md for the decisions taken during the build (B-1 to B-10). The legacy app supplied requirements only.

## Goal

Ship `refactor-circus/callsheet` v1.0.0 (shape.md B-1). It is a standalone suite package on Keystone 3 and Keen 3 that owns:
- contacts with vCard-aligned names;
- international postal addresses validated and formatted per country;
- phone, email, URL and handle contact points, normalised to their standards;
- ownership, sharing and per-purpose defaults, isolated per tenant book;
- readiness checks, an advisory address verification and geocoding seam, and recorded (not performed) contact-point verification;
- duplicate finding and merge within a book;
- vCard and jCard import and export;
- subject export, erasure and retention.

It exposes all of this as a JSON API, an MCP server and a PHP API. The Atrium module and the TypeScript client follow in their own spec (B-10).

Namespace `RefactorCircus\Callsheet`. Facade and entry point `Callsheet`. Config `config/callsheet.php`. Route prefix and MCP handle `callsheet`. Ability prefix `callsheet.`. Language namespace `callsheet::`.

## Acceptance criteria

### Domains and package shape

1. `src/Domains/` holds six domain modules ([[domain-modules]]), each with its own provider and only the folders it uses. `Domains\DomainServiceProvider` registers them.
   - `Contact`: contacts, names, the self card, copy.
   - `Address`: addresses, country data, validation, formatting, readiness, the verification seam.
   - `ContactPoint`: phones, emails, URLs, handles; normalisation; recorded verification.
   - `Book`: visibility, defaults, resolution, on-file, lookup, duplicates and merge, stats.
   - `Interchange`: `ImportContactAction`, vCard and jCard import and export.
   - `Privacy`: subject export, erasure, retention.
2. `composer.json` requires:
   - PHP `^8.5`, `laravel/framework` `^13.46`, `laravel/mcp`, `laravel/passport`;
   - `refactor-circus/keystone ^3.0`, `refactor-circus/keen ^3.0`;
   - `commerceguys/addressing ^2.4`, `giggsey/libphonenumber-for-php-lite ^9.0` and `sabre/vobject ^4.5 || ^5.0` (approved, shape.md B-2).
   
   No other suite package appears in `require` ([[dependencies]]). The ArchTest asserts that "callsheet requires only keystone and keen among the suite packages".
3. No file under `src/` names a class from Roster, Guardian, Polycart, Impex, Cortex or Atrium, and there are no `class_exists()` guards. The ArchTest forbids those namespaces, and forbids the Keen namespace outside `CallsheetServiceProvider` and the action events that implement Keen's `Auditable` or `UnauditedActionEvent` (decided during build: the draft's AC 11 and Events section need those markers on the events). Third-party library classes appear only in the `Support\` adapters that wrap them (`Support\Addressing`, `Support\PhoneNumbers`, `Support\VCard`). Domains depend on the package's own contracts and Data.
4. Every exception descends from `CallsheetException` ([[exceptions]]). Library exceptions (`NumberParseException`, sabre parse errors) are caught in the adapters and rethrown or turned into field-keyed `ValidationException`s ([[domain-guards]]).

### Models and migrations

5. These models exist ([[models]]). Each resolves its table through `Support\Tables` from `callsheet.tables`, uses ULID keys, has a policy registered from `callsheet.policies`, and fires `{Entity}{Hook}Event` lifecycle events ([[lifecycle-events]]). None uses soft deletes (D-019).
   - `ContactModel`
   - `AddressModel`
   - `ContactPointModel`
   - `DefaultAddressModel`
6. There are three migrations ([[migrations]]), with table names from `Tables` and connection from `Tables::connection()`:
   - `2026_01_01_000001_create_callsheet_contacts_table.php`
   - `2026_01_01_000002_create_callsheet_address_tables.php` (addresses, defaults)
   - `2026_01_01_000003_create_callsheet_contact_points_table.php`
   
   Columns are as in Design → Data model. They are publishable under `callsheet-migrations`, and under `callsheet` together with the config and language files.
7. **Tenant isolation (D-004).** Every address and contact point has a non-null `contact_id` with `cascadeOnDelete`. No table is keyed or unique on postal fields or values across contacts. An Actions test creates the same address in two owners' books and asserts two rows, distinct ids, and that verifying or geocoding one leaves the other untouched.
8. `AddressFingerprint::of(AddressFieldsData): string` is SHA-256 over:
   - `country_code`, `administrative_area`, `locality`, `dependent_locality`, `postal_code`, `sorting_code`, `address_line1`, `address_line2`, `address_line3`, in that order;
   - each field NFC-normalised, trimmed, with internal whitespace collapsed and case-folded;
   - with `''` and null hashing alike.
   
   `recipient`, `organization`, `locale`, purposes and geocodes are excluded. A unit test pins known digests, including a non-Latin address. `(contact_id, fingerprint)` is unique.
9. `HasAddressBook` (a trait for owner models) gives `contacts()`, `selfContact()` (firstOrCreate) and `addressBookDefaults()`. `HasSharedAddressBook` (for scope models) gives `sharedContacts()`.
10. One self card per owner: a nullable `self_key` (`'self'`) with a unique index on `(owner_type, owner_id, self_key)`. Concurrent `selfContact()` calls return the same row, by catching `UniqueConstraintViolationException` and re-reading.

### Actions and events

11. Every mutating operation is an action ([[actions-events]]). `execute()` calls a protected `handle()`. Input is a `final readonly` `{Action}Data` with static `rules()` ([[data-objects]]). There is a start/finish event pair, and the finish event fires after commit.

    | Domain | Action | Data | Events |
    |---|---|---|---|
    | Contact | `CreateContactAction` | `CreateContactData` (names, kind, label, scope, nested addresses and contact points) | `ContactCreating/Created…` |
    | Contact | `UpdateContactAction` | `UpdateContactData` (`T\|Missing`) | `ContactUpdating/Updated…` |
    | Contact | `DeleteContactAction` | — | `ContactDeleting/Deleted…` |
    | Contact | `CopyContactAction` | `CopyContactData` (`scope?`, `label?`) | `ContactCopying/Copied…` |
    | Address | `CreateAddressAction` | `CreateAddressData` (`contact_id`, `AddressFieldsData`, `purposes`, `label`, `recipient`, `organization`) | `AddressCreating/Created…` |
    | Address | `UpdateAddressAction` | `UpdateAddressData` (`T\|Missing`) | `AddressUpdating/Updated…` |
    | Address | `DeleteAddressAction` | — | `AddressDeleting/Deleted…` |
    | Address | `VerifyAddressAction` | — (an address) | `AddressVerifying/Verified…` |
    | Address | `ApplyAddressSuggestionAction` | — (the stored suggestion) | `AddressSuggestionApplying/Applied…` |
    | ContactPoint | `AddContactPointAction` | `AddContactPointData` (`kind`, `value`, `country?`, `extension?`, `purposes`, `label`, `primary`) | `ContactPointAdding/Added…` |
    | ContactPoint | `UpdateContactPointAction` | `UpdateContactPointData` | `ContactPointUpdating/Updated…` |
    | ContactPoint | `RemoveContactPointAction` | — | `ContactPointRemoving/Removed…` |
    | ContactPoint | `RecordContactPointVerificationAction` | `RecordContactPointVerificationData` (`verified_at`, `source`) or a clear | `ContactPointVerificationRecording/Recorded…` |
    | Book | `SetDefaultAddressAction` | `SetDefaultAddressData` (`purpose`, `address_id`, `holder_type?`, `holder_id?`) | `DefaultAddressSetting/Set…` |
    | Book | `ClearDefaultAddressAction` | `ClearDefaultAddressData` | `DefaultAddressClearing/Cleared…` |
    | Book | `MergeContactsAction` | `MergeContactsData` (`survivor_id`, `merged_ids`, field picks) | `ContactsMerging/Merged…` (finished carries the id map) |
    | Interchange | `ImportContactAction` | `ImportContactData` (nested) | `ContactImporting/Imported…`, both `UnauditedActionEvent` |
    | Interchange | `ImportVCardAction` | `ImportVCardData` (`file`, `scope?`) | `VCardImporting/Imported…` (one audited batch) |
    | Privacy | `EraseOwnerDataAction` | `EraseOwnerData` (`owner_type`, `owner_id`) | `OwnerDataErasing/Erased…` |
    | Privacy | `EraseContactsMatchingAction` | `EraseContactsMatchingData` (`email?`, `phone?`, `books`) | `ContactsMatchingErasing/Erased…` |

    Read actions fire Keystone `ReadActionEvent`s and are never audited: `ListContactsAction`, `ShowContactAction`, `ListAddressesAction`, `ShowAddressAction`, `LookupContactsAction`, `LookupAddressesAction`, `ResolveAddressAction`, `CheckAddressAction`, `FormatAddressAction`, `ListDefaultsAction`, `ShowSelfAction`, `FindDuplicateContactsAction`, `ExportContactsAction`, `ExportSubjectDataAction`, `ListCountriesAction`, `ShowCountryAction`, `ShowStatsAction`.
12. **Create never silently reuses a contact (D-015).** `CreateContactAction` always inserts. With `duplicates.on_create` = `suggest` (default), the result carries up to five `possible_duplicates` (id, score, reasons) from `FindDuplicateContactsAction` within the target book. With `off` it skips the search.
13. **Addresses are idempotent per contact (D-008).** `CreateAddressAction` on a contact that already has the same fingerprint returns that row and unions the purposes. `label`, `recipient` and `organization` are updated only when sent. A concurrent insert is resolved by catching the unique violation.
14. **`UpdateAddressAction` edits in place.**
    - Omitted fields keep their values, and explicit `null` clears nullable ones.
    - A change to any fingerprinted field recomputes the fingerprint, clears `verification_*`, `latitude`, `longitude`, `geocode_*` and `validation_issues`, and re-runs verification per `verification.mode`.
    - If the new fingerprint collides with a sibling address on the same contact, it answers 422 on `address` with `callsheet::validation.duplicate_address` and does not merge implicitly.
15. **Deletes clear defaults first.** `DeleteAddressAction` and `DeleteContactAction` delete every `DefaultAddressModel` pointing at the removed addresses, holder by holder, each firing `DefaultAddressCleared…`. The FK `cascadeOnDelete` is a backstop.
16. `SetDefaultAddressAction` refuses, with a `ValidationException` on `address_id`:
    - an address the holder's user cannot `view`;
    - while `defaults.require_matching_purpose` is true, an address whose purposes are non-empty and exclude the default's purpose.
    
    The holder defaults to the acting user. Another holder needs `update` on that holder through the Gate, or `callsheet.defaults.manage`.
17. `CopyContactAction` copies a contact with its addresses and contact points into the actor's book, or one of the actor's scopes. Verification state and geocodes are not copied: the copy is a new record in a new book (D-004).
18. `ResolveAddressAction($user, $purpose, ?$addressId, ?$holder)` returns `?ResolvedAddressData`, trying in order:
    - an explicit address the user may `view`. Otherwise it throws a `ValidationException` on `{purpose}_address_id` with `callsheet::validation.address_not_in_book`;
    - the holder's default for the purpose, while it exists and is viewable;
    - the first `AddressOnFileProvider` row for the purpose;
    - null.
    
    A stale default falls through.
19. **Readiness (D-010).** `AddressReadiness::issues(AddressFieldsData|AddressModel|ResolvedAddressData $address, string $purpose): list<ReadinessIssueData>` returns `{code, field?}` in a stable order:
    - `missing:{field}` for the country's required fields plus `readiness.purposes.{purpose}.require`;
    - `invalid:{field}` from the country rules and stored `validation_issues`;
    - `unverified` when the purpose requires `verified` and the status is not `verified` or `corrected`;
    - `country_not_allowed`.
    
    `assertReady($address, $purpose)` throws a `ValidationException` keyed `{purpose}_address` with `callsheet::readiness.incomplete` (`:purpose`, `:fields`). A unit test covers a US, a GB (no administrative area required), a JP and an HK (no postal code) address.
20. **`AddContactPointAction` normalises by kind (D-011, D-012).**
    - **phone:**
      - It parses with region `country`, else the contact's first address country, else `contact_points.phone.default_region`.
      - It refuses with 422 on `value` (`callsheet::validation.phone_invalid`) when the number is not `isValidNumber`, or its region is outside `contact_points.phone.allowed_regions`.
      - It stores E.164, `country_code`, `number_type` and `extension` (from input or the parsed extension).
    - **email:**
      - It validates with `contact_points.email.validation` (default `['rfc']`).
      - It stores the local part as given and the domain lower-cased and in IDNA ASCII form, with a `comparison_key` of the case-folded value.
    - **url:** It requires `http`/`https` and lower-cases the scheme and host.
    - **handle:** It stores `service` (from `contact_points.handle.services`) and the handle, trimmed, with a leading `@` removed.
    
    Values are unique per `(contact_id, kind, comparison_key)`. A duplicate add unions purposes and returns the existing row. At most one `is_primary` per `(contact_id, purpose)`, kept by the actions.
21. **Formatting.** `AddressFormatter` (default `LibraryAddressFormatter`) returns `FormattedAddressData`:
    - `single_line`;
    - `lines` (display, `DefaultFormatter`, with the country name in the requested locale);
    - `label` (`PostalLabelFormatter`, with uppercase fields and a destination prefix per the format, from `formatting.origin_country`).
    
    `ResolvedAddressResource` includes `formatted` while `?include=formatted` is set or the request is MCP. A unit test pins US, DE, JP (local and Latin) and GB outputs.
22. **Recorded verification (D-013).** `RecordContactPointVerificationAction` is the only writer of `verified_at` and `verification_source`.
    - It is not routed and not an MCP tool. The ArchTest asserts that no FormRequest or Tool references it, and that no other class writes those columns.
    - `UpdateContactPointAction` clears both when `value` changes.
    - `ImportContactAction` may carry them, and calls the record action.
23. **`ImportContactAction` (Interchange).**
    - It upserts by `(external_source, external_id)` within the target owner.
    - Its addresses are idempotent by fingerprint, its contact points by `(kind, comparison_key)`, and its defaults by `(holder, purpose)`.
    - Running it twice with the same data writes nothing the second time. An Actions test counts queries.
    - It runs under Keystone `Surface` `import`.
    - It is **lenient**:
      - an address failing country rules is stored with `validation_issues`;
      - a phone that cannot be parsed is stored with `value` null, `raw_value` set and `is_valid` false;
      - the result lists each under `issues`.
    - `execute(ImportContactData|array $row)` validates an array through `ImportContactData::from()`, so it works as an Impex `batch()->using()` target.
24. **vCard (D-017).**
    - `ExportContactsAction` returns vCard 4.0 (`text/vcard;charset=utf-8`) or jCard (`application/vcard+json`), chosen by the `format` parameter or `Accept`. Each card has `UID` = `urn:uuid:` (from the ULID), `REV` = `updated_at`, `FN`, `N`, `ORG`, `TITLE`, `ADR` (with `TYPE` from purposes and `LABEL` from the formatter), `TEL` (`tel:` URI, with `TYPE`), `EMAIL` and `URL`.
    - `ImportVCardAction` accepts vCard 3.0 and 4.0, up to `vcard.max_cards` (default 1000) and `vcard.max_bytes` (default 5 MB). It maps each card through `ImportContactData` with `external_source: 'vcard'`, `external_id: UID` (or a content hash when `UID` is absent), and reports counts of created, updated, skipped and dropped properties.
    - A round-trip test (export, import into an empty book, export) gives equal cards apart from `REV`.
25. **Verification and geocoding (D-014).** With `verification.mode`:
    - `off`: the driver is never called.
    - `after_commit`: `VerifyAddressJob` is queued on `verification.queue` after `AddressCreated`/`AddressUpdated` finish. It calls `VerifyAddressAction`, which stores `verification_status`, `verification_provider`, `verification_reference`, `verified_at`, `verification_retain_until`, the suggestion (`verification_suggestion` json), `latitude`/`longitude` and `geocode_granularity`.
    - `inline`: as `after_commit`, but synchronous with `verification.timeout_seconds` (default 3), and the result also in the response `meta.verification`.
    
    In every mode, a driver exception or timeout stores `verification_status: error`, logs a warning, and never fails or rolls back the write. Nothing changes the user's fields except `ApplyAddressSuggestionAction`. A test binds a throwing driver and asserts the create still answers 201.
26. **Duplicates and merge (D-015).**
    - `FindDuplicateContactsAction(book, ?contact)` scores contacts in one book only (an owner's own contacts, or one scope's shared contacts):
      - +0.6 for an exact E.164 match;
      - +0.6 for an exact email comparison key;
      - +0.4 for a shared address fingerprint;
      - +0.3 × the name similarity (Jaro-Winkler over case-folded, accent-stripped `full_name`/`organization`).
      
      The score is capped at 1. It returns pairs above `duplicates.threshold` (default 0.6) with reasons. A test asserts that a contact in another owner's book is never returned.
    - `MergeContactsAction`:
      - It requires `update` on every contact, and all contacts in one book.
      - It moves addresses and contact points to the survivor, collapsing identical fingerprints and comparison keys (union of purposes; a verified state wins over unverified).
      - It repoints defaults and deletes the merged contacts.
      - `ContactsMergedActionEvent` exposes `idMap` (`merged contact id → survivor id`, `address id → surviving address id`).
27. **Privacy (D-018).**
    - `ExportSubjectDataAction(owner)` returns `{self, contacts, defaults}` as JSON, plus a vCard file of the book.
    - `EraseOwnerDataAction` deletes the owner's contacts (self card included), addresses, contact points and defaults in one transaction.
    - `EraseContactsMatchingAction` finds contacts in the given books by email comparison key or E.164, deletes them, and returns the count per book. It needs `callsheet.privacy.erase` in each book's scope, or everywhere.
    - Each finished event carries only ids and counts.
    - `callsheet:prune` deletes contacts untouched for `retention.contacts_inactive_days` (null = never; "touched" = updated, or resolved for use, which stamps `last_used_at`), and clears verification results past `verification_retain_until`.

### HTTP routes

28. Every route in Design → Routes exists inside Keystone's package group ([[routes]]):
    - prefix `callsheet.routes.prefix`;
    - middleware `callsheet.routes.middleware` (default `['api', 'auth:api']`);
    - names `callsheet.*`.
    
    Routes are skipped when `callsheet.routes.enabled` is false.
29. Each operation is a FormRequest with `authorize()` (policy) and `persist()` (action). Controllers are one-liners ([[request-persist]], [[authorization]]). Payloads use the Resources in Design ([[resources]]). Lists use Keystone `Pagination` (`page`, `per_page` ≤ 100).
30. `GET /addresses` returns the addresses the actor may view, optionally filtered by `purpose`:
    - the actor's default for `purpose` first, then `updated_at` descending;
    - `meta.on_file` carries the provider rows for the purpose (read-only, `id: null`) or `[]`;
    - `q` matches names, organization, label, `address_line1`, locality and postal code, with `%`/`_` escaped.
31. `POST /contacts/lookup` and `POST /addresses/lookup` take `ids` (1..`lookup.max_ids`, default 100). They answer one row per id in the order sent, `{id, status: ok|not_found|forbidden, data?}`, with duplicate ids resolved once.
32. `GET /countries` lists the allowed countries (code, CLDR name in the request locale). `GET /countries/{code}` returns the address format:
    - used and required fields in order, with labels such as "State", "Prefecture" or "Eircode";
    - uppercase fields;
    - the postal pattern and an example;
    - subdivisions (code, name, `iso_3166_2`, local name, and children where defined).
    
    Clients build forms from this. It is cached per locale.
33. `POST /addresses/check` validates fields against the country rules and returns `{errors, readiness: issues per purpose?, formatted}` without writing. `POST /addresses/{address}/verify` runs `VerifyAddressAction` now. It answers 409 while `verification.driver` is null, and is the only HTTP path that calls the driver synchronously regardless of mode.
34. With `callsheet.authorization.enabled` on (the default):
    - a guest gets 401;
    - another book's contact answers 404, not 403;
    - a non-owner `PATCH`/`DELETE` on a visible shared contact answers 403 with `callsheet::authorization.copy_to_edit` (unless `sharing.members_can_edit`);
    - `GET /history` needs `callsheet.audit.view`, or `view` on the contact for one contact's history.
35. *(Deferred to the follow-up client spec, shape.md B-10: `openapi.json`, `client/` and `OpenApiTest`.)*

### MCP tools

36. `Mcp\CallsheetServer` (a Keystone `Server`) serves every tool in Design → MCP tools, over the web at `callsheet.mcp.web.route` and locally as `php artisan mcp:start callsheet`. Each tool calls the same action and Data as its HTTP twin, declares an output schema, and answers in the JSON API's shape. Keystone `Testing\Parity` fails if any routed action is missing from either surface. The PHP-only actions (`RecordContactPointVerificationAction`, `EraseOwnerDataAction`) are listed as intentional exceptions.
37. Tool descriptions:
    - say which id the next tool takes (`contact_id`, `address_id`);
    - say that `on_file` rows are read-only;
    - tell agents to call `show-country` before `create-address` for a non-US country, and to pass ISO 3166-1 alpha-2 codes.
    
    `create-address`'s input schema lists the generic fields and states that the required set depends on the country.
38. Tools that return contact-point values return them masked (`m***@example.com`, `+1 ••• ••• 0123`) unless the actor may `update` the contact. `erase-contacts-matching` accepts the identifier but never echoes it.

### Config

39. `config/callsheet.php` has one documented section per key ([[configuration]]). `ConfigShape::assertFollowsSuitePattern('callsheet', …)` passes.
    - `owners`, `scopes`: morph aliases.
    - `tables`, `database.connection`.
    - `routes`, `mcp`, `authorization`, `policies`. The banners name the auth middleware to keep.
    - `sharing.include_parent_scopes` (false), `sharing.members_can_edit` (false, Q-7).
    - `purposes.addresses` (`['shipping', 'billing']`), `purposes.contact_points` (`['home', 'work', 'mobile', 'fax', 'sms', 'main']`).
    - `defaults.require_matching_purpose` (true).
    - `countries.allowed` (null = all the library knows), `countries.default` (null).
    - `validation.unused_fields` (`reject` | `drop`, default `reject`).
    - `readiness.purposes` (default `shipping` → `[]`, `billing` → `[]`).
    - `formatting.origin_country` (null), `formatting.locale` (null = app locale).
    - `contact_points.phone.{default_region, allowed_regions}`, `contact_points.email.validation`, `contact_points.handle.services`.
    - `fields.note` (false).
    - `verification.{driver (null), mode (off), queue, timeout_seconds}`.
    - `duplicates.{on_create (suggest), threshold (0.6)}`.
    - `lookup.max_ids` (100).
    - `vcard.{enabled (true), max_cards, max_bytes}`.
    - `retention.contacts_inactive_days` (null).
    - `audit.{enabled (true), pii (redact)}`.
    - `cortex.{enabled, server, tools, tags}`.
40. Every user-facing message and field label is a language line under `lang/en/{validation,readiness,authorization,fields}.php`, published under `callsheet-lang`. No message text is hard-coded in actions. A test overrides one line and asserts the new text.

### Contracts

41. `src/Domains/*/Contracts/` holds these contracts ([[container-bindings]]), each with a default bound in `register()`:

    | Contract | Method(s) | Default | Lifetime |
    |---|---|---|---|
    | `Book\Contracts\AddressBookScopes` | `scopesFor(Authenticatable): iterable<Model&Scope>`, `defaultScope(Authenticatable): (Model&Scope)\|null` | `NoAddressBookScopes` | scoped |
    | `Book\Contracts\AddressOnFileProvider` | `for(Authenticatable, string $purpose): list<ResolvedAddressData>` | `NoAddressOnFile` | scoped |
    | `Address\Contracts\AddressVerifier` | `verify(AddressFieldsData, ?string $locale): AddressVerificationData`, `name(): string` | `NullAddressVerifier` (`unverifiable`, never called while `driver` is null) | singleton |
    | `Address\Contracts\CountryData` | `allowed(): list<string>`, `format(string $country, ?string $locale): AddressFormatData`, `subdivisions(string $country, ?string $parent, ?string $locale): list<SubdivisionData>`, `name(string $country, ?string $locale): string` | `LibraryCountryData` (commerceguys) | singleton |
    | `Address\Contracts\AddressFormatter` | `format(AddressFieldsData, FormatOptionsData): FormattedAddressData` | `LibraryAddressFormatter` | singleton |
    | `ContactPoint\Contracts\PhoneNumbers` | `parse(string, ?string $region): ?ParsedPhoneData`, `format(string $e164, PhoneFormat): string` | `LibPhoneNumbers` | singleton |

    A `FakeAddressVerifier` ships under `Testing\` and returns scripted results.
42. **Swapping the data source.** `CountryData` and `AddressFormatter` are the only classes that touch `commerceguys/addressing`. A Contracts test binds a stub `CountryData` (one invented country) and asserts that validation, readiness and `/countries/{code}` follow it. A host can restrict or extend rules (for example a stricter postal rule) without forking.

### Integrations

43. **Keen.** `CallsheetServiceProvider::boot()` registers `AuditHooks`:
    - labels: contact → `label` or `{kind} {short id}`; address → `{label or purpose} ({country_code})`;
    - with `audit.pii: redact`: `redact()` of every name column, `address_line1..3`, `dependent_locality`, `postal_code`, `sorting_code`, `recipient`, `organization`, `note`, `value`, `raw_value`, `comparison_key`, `latitude` and `longitude`;
    - `Keen::authorizeHistory('callsheet', …)`.
    
    An Integration test asserts that no recorded entry contains a seeded name, street, postal code, phone or email. `audit.enabled=false` keeps Addressbook out of the log.
44. **Abilities** (Keystone `Abilities`). Own-book use needs none.

    | Ability | Allows | Granted to |
    |---|---|---|
    | `callsheet.contacts.view` | View others' contacts in a scope or everywhere | `admin` |
    | `callsheet.contacts.update` | Edit others' contacts, addresses and contact points | `admin` |
    | `callsheet.contacts.delete` | Delete others' contacts | `admin` |
    | `callsheet.defaults.manage` | Set or clear another holder's defaults | `admin` |
    | `callsheet.contacts.merge` | Merge contacts in a shared book the actor doesn't own | `admin` |
    | `callsheet.privacy.erase` | `EraseContactsMatchingAction` in a book | `admin` |
    | `callsheet.stats.view` | `GET /stats`, Atrium widgets | `admin`, `member` |
    | `callsheet.audit.view` | The whole history | `admin` |

45. **Roster** (no code reference, shape.md Q-4). The README documents a host `AddressBookScopes` binding on `Roster::organization($user)` and `Roster::team($user)`.
46. **Guardian** (no code reference, D-013). The README documents:
    - listening for Guardian's verified-destination confirmation and calling `RecordContactPointVerificationAction` with `source: 'guardian'` on the self card's matching point;
    - binding Guardian's `ApprovalDestinations` to read nothing from the address book (Guardian stays authoritative), or optionally a verified self-card point, at the host's choice.
47. **Polycart** (no code reference). Store `{address_id}` in cart `meta.callsheet.{purpose}`. At checkout, call `ResolveAddressAction` and `AddressReadiness::assertReady`, then freeze `AddressSnapshotData::fromResolved()` (`v: 1`, with the formatted label) onto the order. Listen for `ContactsMergedActionEvent` to repoint carts.
48. **Impex.** `ImportContactAction` works as `Flow::batch(...)->using(ImportContactAction::class)`.
49. **Cortex.** The `cortex` section lets Cortex pull the server as `callsheet`, with tools as `callsheet__{tool}`.
50. *(Deferred to the follow-up Atrium spec, shape.md B-10.)*

### Docs

51. `README.md` follows Polycart's section order and adds sections on international addresses, contact points, verification (with what is and isn't the address book's job), duplicates, vCard and privacy. `docs/` has `addresses-and-countries.md`, `contact-points.md`, `verification-drivers.md` (contract, provenance, provider terms), `sharing-and-visibility.md`, `privacy.md`, `importing.md` and `events.md`. There is a Boost skill, `resources/boost/skills/callsheet-development/SKILL.md`. `CHANGELOG.md` starts at 1.0.0.

### Tests

52. These layers exist ([[test-layers]]):
    - Unit: fingerprint, readiness, formatting, phone and email normalisation, masking, duplicate scoring.
    - Actions: `tests/Feature/{Domain}ActionsTest.php`, covering every guard in AC 7–27.
    - HTTP: status codes, validation keys, 401/403/404, ordering, `meta.on_file`, vCard media types.
    - MCP: wiring, output schemas, masking.
    - Contracts: every binding is swappable (AC 42).
    - Integration: Keen redaction (AC 43) and history authorization.
53. `tests/ArchTest.php` enforces:
    - the presets;
    - AC 2–3 dependency rules and adapter confinement;
    - naming;
    - `handle()` protected;
    - a policy and a class per lifecycle hook for every model;
    - surface parity;
    - the AC 22 writer rule.
54. `composer test` (Pint, PHPStan max, type coverage 100%, Pest) passes. (The CI `client` and `ui` jobs come with the follow-up spec, B-10.)

## Design

### Data model

All tables use the configured prefix `callsheet_`, ULID primary keys, `timestamps()` and string morph columns.

**`callsheet_contacts`**

| Column | Type | Notes |
|---|---|---|
| `id` | ulid pk | |
| `owner_type`, `owner_id` | string | `owners` alias; index |
| `scope_type`, `scope_id` | string null | `scopes` alias; shared when set; index |
| `kind` | string(16) | `person` \| `organization` |
| `self_key` | string(8) null | unique `(owner_type, owner_id, self_key)` |
| `full_name` | string(255) null | vCard `FN`; derived when blank |
| `honorific_prefix`, `given_name`, `additional_name`, `family_name`, `honorific_suffix`, `nickname` | string(255) null | vCard `N`, `NICKNAME` |
| `organization`, `organization_unit`, `job_title` | string(255) null | vCard `ORG`, `TITLE` |
| `label` | string(255) null | |
| `note` | text null | only while `fields.note` |
| `external_source` | string(64) null | unique `(owner_type, owner_id, external_source, external_id)` |
| `external_id` | string(191) null | |
| `last_used_at` | timestamp null | stamped by `ResolveAddressAction`; retention |
| `meta` | json null | host references only |

**`callsheet_addresses`**

| Column | Type | Notes |
|---|---|---|
| `id` | ulid pk | the id the API and checkout use |
| `contact_id` | ulid fk → contacts | `cascadeOnDelete`; index |
| `country_code` | char(2) | required; ISO 3166-1 alpha-2 |
| `administrative_area` | string(64) null | subdivision code (D-007) |
| `locality`, `dependent_locality` | string(255) null | |
| `postal_code` | string(32) null | |
| `sorting_code` | string(32) null | |
| `address_line1`, `address_line2`, `address_line3` | string(255) null | |
| `organization`, `recipient` | string(255) null | label overrides |
| `is_residential` | bool null | user input or the verifier's residential indicator (carrier surcharges); not fingerprinted |
| `locale` | string(16) null | BCP 47 |
| `purposes` | json | list of `purposes.addresses`; `[]` = general |
| `label` | string(255) null | |
| `fingerprint` | char(64) | unique `(contact_id, fingerprint)` |
| `validation_issues` | json null | lenient imports only |
| `verification_status` | string(16) null | `verified` \| `corrected` \| `partial` \| `unverifiable` \| `error` |
| `verification_provider`, `verification_reference` | string(64)/(191) null | provenance |
| `verification_suggestion` | json null | |
| `verified_at`, `verification_retain_until` | timestamp null | |
| `latitude`, `longitude` | decimal(10,7) null | |
| `geocode_granularity` | string(16) null | `premise` \| `street` \| `locality` \| `none` |

**`callsheet_defaults`**

| Column | Type | Notes |
|---|---|---|
| `id` | ulid pk | |
| `holder_type`, `holder_id` | string | `owners` or `scopes` alias |
| `purpose` | string(32) | |
| `address_id` | ulid fk → addresses | `cascadeOnDelete` (backstop) |
| | | unique `(holder_type, holder_id, purpose)` |

**`callsheet_contact_points`**

| Column | Type | Notes |
|---|---|---|
| `id` | ulid pk | |
| `contact_id` | ulid fk → contacts | `cascadeOnDelete` |
| `kind` | string(16) | `phone` \| `email` \| `url` \| `handle` |
| `value` | string(320) null | E.164, normalised email, URL, handle; null only for invalid imported phones |
| `raw_value` | string(320) null | imported input that failed to parse |
| `comparison_key` | string(320) | unique `(contact_id, kind, comparison_key)` |
| `is_valid` | bool default true | |
| `country_code` | char(2) null | phone region |
| `number_type` | string(24) null | libphonenumber type |
| `extension` | string(16) null | |
| `service` | string(32) null | handle service |
| `purposes` | json | list of `purposes.contact_points` |
| `label` | string(255) null | |
| `is_primary` | bool default false | per purpose, kept by actions |
| `verified_at` | timestamp null | D-013 |
| `verification_source` | string(32) null | |

### Visibility (Book domain)

`Support\Visibility` drives the policies and the `visibleTo($actor)` query scope:
- **view:** the owner is the actor; or the scope is in `AddressBookScopes::scopesFor($actor)` (plus parents while `include_parent_scopes`); or `callsheet.contacts.view` is granted in that scope or everywhere.
- **update / delete:** the owner; or `members_can_edit` with view through the scope; or the matching ability.
- **Children** (addresses, contact points, defaults) defer to the contact through the Gate.
- **A "book"** for duplicates, merge and erasure is `{owner}` (contacts with that owner and no scope, plus the self card) or `{scope}` (contacts shared with it). Operations never span books.

### Resources

- **`ContactResource`:**
  - id, kind, names, `display_name`, label, owner, scope, `is_self`, `is_shared`;
  - addresses and contact points when loaded;
  - `possible_duplicates` on create;
  - timestamps.
- **`AddressResource`:** id, contact_id, the fields, `iso_3166_2`, purposes, label, `is_default_for` (purposes), `verification` (`status`, `provider`, `verified_at`, `suggestion`), `geocode` (`latitude`, `longitude`, `granularity`), `validation_issues`, `formatted?`.
- **`ResolvedAddressResource`:** the D-020 flat shape.
- **`ContactPointResource`:** id, kind, `value` (masked per AC 38), `display` (national or international for phones), `country_code`, `number_type`, `sms_capable`, extension, service, purposes, label, `is_primary`, `is_valid`, `verification` (`verified_at`, `source`).
- **`CountryResource`**, **`AddressFormatResource`**, **`SubdivisionResource`**, **`DefaultAddressResource`**, **`LookupRowResource`**, **`AddressCheckResource`**, **`DuplicateCandidateResource`**, **`StatsResource`**.

### Routes

All routes sit under `/{callsheet.routes.prefix}` with names `callsheet.{name}`. Route keys are ULIDs.

| Method | Path | Name | Action |
|---|---|---|---|
| GET | `/contacts` | `contacts.index` | `ListContactsAction` (`q`, `kind`, `scope_type`+`scope_id`, `owner=me`) |
| POST | `/contacts` | `contacts.store` | `CreateContactAction` |
| POST | `/contacts/lookup` | `contacts.lookup` | `LookupContactsAction` |
| GET | `/contacts/export` | `contacts.export` | `ExportContactsAction` (`format=vcard\|jcard`, filters) |
| POST | `/contacts/import` | `contacts.import` | `ImportVCardAction` (multipart) |
| GET | `/contacts/duplicates` | `contacts.duplicates` | `FindDuplicateContactsAction` (`book`) |
| POST | `/contacts/merge` | `contacts.merge` | `MergeContactsAction` |
| GET | `/contacts/{contact}` | `contacts.show` | `ShowContactAction` (also `Accept: text/vcard`) |
| PATCH | `/contacts/{contact}` | `contacts.update` | `UpdateContactAction` |
| DELETE | `/contacts/{contact}` | `contacts.destroy` | `DeleteContactAction` |
| POST | `/contacts/{contact}/copy` | `contacts.copy` | `CopyContactAction` |
| GET | `/contacts/{contact}/contact-points` | `contacts.points.index` | `ShowContactAction` (points) |
| POST | `/contacts/{contact}/contact-points` | `contacts.points.store` | `AddContactPointAction` |
| PATCH | `/contact-points/{point}` | `points.update` | `UpdateContactPointAction` |
| DELETE | `/contact-points/{point}` | `points.destroy` | `RemoveContactPointAction` |
| GET | `/addresses` | `addresses.index` | `ListAddressesAction` |
| POST | `/contacts/{contact}/addresses` | `contacts.addresses.store` | `CreateAddressAction` |
| POST | `/addresses/lookup` | `addresses.lookup` | `LookupAddressesAction` |
| POST | `/addresses/check` | `addresses.check` | `CheckAddressAction` |
| GET | `/addresses/{address}` | `addresses.show` | `ShowAddressAction` |
| PATCH | `/addresses/{address}` | `addresses.update` | `UpdateAddressAction` |
| DELETE | `/addresses/{address}` | `addresses.destroy` | `DeleteAddressAction` |
| POST | `/addresses/{address}/verify` | `addresses.verify` | `VerifyAddressAction` |
| POST | `/addresses/{address}/apply-suggestion` | `addresses.apply-suggestion` | `ApplyAddressSuggestionAction` |
| GET | `/defaults` | `defaults.index` | `ListDefaultsAction` |
| PUT | `/defaults/{purpose}` | `defaults.update` | `SetDefaultAddressAction` |
| DELETE | `/defaults/{purpose}` | `defaults.destroy` | `ClearDefaultAddressAction` |
| GET | `/resolve/{purpose}` | `resolve.show` | `ResolveAddressAction` |
| GET | `/self` | `self.show` | `ShowSelfAction` |
| GET | `/self/export` | `self.export` | `ExportSubjectDataAction` (the actor) |
| POST | `/privacy/erase-matching` | `privacy.erase-matching` | `EraseContactsMatchingAction` |
| GET | `/countries` | `countries.index` | `ListCountriesAction` |
| GET | `/countries/{code}` | `countries.show` | `ShowCountryAction` |
| GET | `/stats` | `stats.show` | `ShowStatsAction` |
| GET | `/history` | `history.index` | Keen |

`EraseOwnerDataAction` is PHP and Artisan only (`callsheet:erase-owner {type} {id}`). The host calls it from its account-deletion flow.

### MCP tools

| Tool | Action |
|---|---|
| `list-contacts`, `show-contact`, `create-contact`, `update-contact`, `delete-contact`, `copy-contact` | Contact actions |
| `find-duplicate-contacts`, `merge-contacts` | Book actions |
| `list-addresses`, `show-address` (+ `ids`), `create-address`, `update-address`, `delete-address` | Address actions |
| `check-address`, `verify-address` (offered only while a driver is set), `apply-address-suggestion` | Address actions |
| `list-countries`, `show-country` | country data |
| `list-defaults`, `set-default-address`, `clear-default-address`, `resolve-address` | Book actions |
| `list-contact-points`, `add-contact-point`, `update-contact-point`, `remove-contact-point` | ContactPoint actions |
| `show-self`, `export-my-data` | Contact / Privacy |
| `export-contacts` (returns vCard text) | Interchange |
| `erase-contacts-matching` | Privacy |
| `callsheet-stats`, `list-callsheet-history` | stats, Keen |

vCard import is HTTP and Atrium only (a file upload). It is listed as a parity exception.

### Events

- **Lifecycle:** one class per hook per model (`Contact*`, `Address*`, `ContactPoint*`, `DefaultAddress*`).
- **Actions:** the pairs in AC 11. `Auditable::auditSubject()` returns the contact for address, point and default events, with `auditContext()` limited to ids, kinds, purposes and changed-field names.

### Out of scope

- The Atrium module, `openapi.json`, the TypeScript client and their CI jobs (follow-up spec, B-10).

- Sending verification codes, or storing OTPs (Guardian).
- Concrete verification and geocoding drivers.
- CardDAV.
- Carrier or line-type lookup.
- Autocomplete.
- Typed contact relationships.
- Per-route Pennant switches.
- Writes back to the legacy app.

## Risks

- **Keen redaction is by field name, suite-wide.** `AuditHooks::redact()` takes bare column names, so redacting `value`, `note` or `label`-like names also hides those fields in other packages' entries. Callsheet redacts only PII columns; a Keen-side per-class redaction would remove the side effect (follow-up for Keen).

- **Library data changes.** `commerceguys/addressing` updates formats and subdivisions (for example a country renaming provinces). Stored subdivision codes can stop validating. Mitigations:
  - readiness reports `invalid:administrative_area` rather than failing reads;
  - a `callsheet:audit-addresses` command lists rows that no longer validate after an upgrade;
  - the CHANGELOG notes library bumps.
- **Strict validation friction.** Some real addresses fail the library's rules (new subdivisions, unusual postal codes). Imports stay lenient. Interactive writes are strict by design. If support load appears, `validation.unused_fields: drop` and a per-country override through a custom `CountryData` are the escape hatches.
- **Phone default region.** A national-format number typed without a country is parsed in the default region and can be wrong for foreign contacts. The UI shows the parsed international form before save.
- **Duplicate storage across tenants.** This is intentional (D-004). Analytics that want "unique addresses" use fingerprints across books in host reporting, never through the API.
- **Visibility depends on the host resolver.** The host app needs its own feature test of its `AddressBookScopes` binding.
