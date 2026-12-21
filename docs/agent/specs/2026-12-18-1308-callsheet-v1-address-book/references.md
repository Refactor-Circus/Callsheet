# References

## Sibling packages (the packages workspace)

- **Polycart** (`Polycart/`): the closest precedent. Requires only Keystone and Keen; owners and scopes by configured morph aliases (`Support\Morphs`); `Support\Tables` on Keystone's `Database\Tables`; `PolycartServiceProvider` on `PackageServiceProvider` (`definition()`, `registerPolicies()`, `registerMcpServer()`, `registerNotFoundResponses()`, `Keen::authorizeHistory()`); `Support\Authorization\PolycartAbilities`; resources with `schema()` and `toStructuredResponse()`; MCP requests on Keystone's; `tests/TestCase.php` wiring Passport, MCP and Keen; `tests/Pest.php` helpers (`mcpTool()`, `parityGaps()`); `tests/ArchTest.php` using Keystone `Testing\Arch`. Tooling (pint, phpstan, CI, `bin/composer-local.php`) is copied from it.
- **Guardian** (`Guardian/`): the newest package; actions extend Keystone `Actions\Action` with a protected `handle()`, the form the `actions-events` standard asks for (Polycart predates it).
- **Keystone** (`vendor/refactor-circus/keystone`): `Action`, `Data`/`Missing`/`ListOf`, `Http\Requests\Request`, `Mcp\{Server,Tool,Requests\Request}`, `Http\Resources\JsonResource`, `Pagination`, `Policies\Policy`, `Authorization\{Abilities,Contracts\Scope,ScopeChain}`, `Testing\{Arch,ConfigShape,Parity,McpTools}`, `Support\Surface`.
- **Keen** (`vendor/refactor-circus/keen`): `AuditHooks` (`label()`, `redact()`), `Auditable`, `UnauditedActionEvent`, `Keen::authorizeHistory()`, `Keen::audits()`.


Revision 2: the legacy app is a source of requirements, not a contract. The legacy app entries below show what was learned from each file. Where the package now differs (shared rows, copy-on-write, US/CA-only rules, NANP phones, SMS number of record), shape.md "Revision 2" says why.

## Parity sweep (the host app)

- `docs/agent/product/parity/README.md`: §3, "Callsheet: contacts, addresses, channels. Could live in Roster instead"; §1 Guardian `OneTimeCodeChannel` generalisation; Keystone `/lookup` convention; PennantPlus kill switches.
- `docs/agent/product/parity/03-identity.md`: "Contact and Address" (all MISSING); Authorization rows for SMS channel, `ChannelResolver`, `DestinationMask`, `SmsNumber`; User rows for `set-sms-number`/`verify-sms-number`, `sms_channel_id`, `default_shipping_contact`.
- `docs/agent/product/parity/checklist.md`: lines 109–113 (Contact / Address), 87, 166–168.
- `inventory/legacy-routes.tsv` (`api/v1/addresses*`) and `inventory/legacy-tools.txt` (Address and SMS tools).

## The legacy app (`<legacy-app>`)

### Contact domain

- `app/Domains/Contact/Models/ContactModel.php`: `user_id`, `team_id`, `name_id`, `label`; morph class `Legacy\Contacts\Models\Contact`.
- `app/Domains/Contact/Models/AddressModel.php`: md5 `hash` over 9 fields including lat/lng, set in `creating`/`updating`; `scopeByHash`; `contacts()` pivot columns.
- `app/Domains/Contact/Models/ChannelModel.php`: `channel` unique by value; type on the pivot.
- `app/Domains/Contact/Models/NameModel.php`: `names` deduplicated on `(first_name, last_name, title, company)`.
- `app/Domains/Contact/Models/{MorphPivotBaseModel,AddressableModel,ChannelableModel,ContactableModel}.php`: the pivot stamps `user_id` from `Auth`; `type` integer enums.
- `app/Domains/Contact/Enums/AddressRegionEnum.php`: US/CA regions and postal regexes. `AddressTypeEnum` (0 none, 1 billing, 2 shipping, 3 dropship), `ChannelTypeEnum` (0–11), `ContactTypeEnum`.
- `app/Domains/Contact/Policies/ContactPolicy.php`: view = owner or current teammate; update/delete owner-only; why not `ownsOrCan()`.
- `app/Domains/Contact/Resources/AddressBookEntryResource.php`: the flat entry shape, `is_team_address`, `is_default`, `is_address_on_file`.
- `app/Support/Models/Concerns/{HasAddresses,HasChannels,MorphsContacts}.php`.

### Address domain

- `app/Domains/Address/Actions/Concerns/ResolvesAddressBookEntry.php`: name/address resolution, the race fallback, `syncEntryAddress` ordering, `pivotAttributes` (omitted vs null vs false).
- `app/Domains/Address/Actions/{Create,Update,Delete,Index,Show,SetDefaultShipping}AddressAction.php`: copy-on-write update; `clearDanglingDefaults`; default-first ordering; `has('addresses')`; LIKE escaping.
- `app/Domains/Address/Actions/ResolveErpAddressOnFileAction.php`: the D365 on-file read (stays in the host app).
- `app/Domains/Address/Data/CustomerAddressData.php`: the canonical entry shape; `fromPostalAddress`, `normalizeCountry`, `sanitizeString` (the last two stay in the host app).
- `app/Domains/Address/Support/AssertsAddressComplete.php`: required `address, city, state, zip`; message text; the note on `country`.
- `app/Domains/Address/Support/{ValidatesAddressInput,DescribesAddressSchema}.php`: the country-aware rules shared by HTTP and MCP.
- `app/Domains/Address/Http/Requests/LookupAddressesRequest.php`, `config.php` (`lookup.max_ids` 25), `routes.php`, `Mcp/Tools/*` (e.g. the `ListAddressesTool` description).
- `app/Domains/Order/Support/ResolvesCheckoutAddresses.php`: explicit pair, default, ERP fallback; authorization through `view`.
- `app/Domains/Order/Data/OrderMeta.php` (`shipping_address_id`, `shipping_address_contact_id`, billing pair), `Order/Actions/SubmitOrderAction.php` (completeness before pricing).

### SMS number

- `app/Domains/User/Actions/SetSmsNumberAction.php`: firstOrCreate the channel by display value, repoint `users.sms_channel_id`.
- `app/Domains/User/Rules/NewSmsNumber.php`: error wording.
- `app/Domains/User/Support/SmsNumberOfRecord.php`: `display()`.
- `app/Domains/User/Authorization/{SetSmsNumberDefinition,VerifySmsNumberDefinition}.php`: code to an unproven number; staff cannot skip.
- `app/Domains/Authorization/Support/{SmsNumber,ChannelResolver,DestinationMask}.php`.
- `app/Domains/Authorization/Actions/RecordVerifiedSmsNumberAction.php`, `Models/AuthorizationChannelPreferenceModel.php`.

### Migrations (`database/core/migrations`)

- `2023_03_09_203853_create_addresses_table.php` … `203859_create_contactables_table.php`
- `2023_08_17_12051300_update_addressables_label_size.php`
- `2023_08_23_14461300_add_default_shipping_contact_to_users_table.php`
- `2023_09_29_14461300_add_sms_channel_id_to_users_table.php`
- `2025_07_12_6_update_addresses_table_add_lat_long_columns.php`
- `2026_11_03_000030_create_authorization_channel_preferences_table.php`

### Permissions

- `app/Domains/Role/Models/RoleCatalog.php`: the `addresses`/`contacts`/`names` groups; the CUSTOMER set (lines ~192–257) withholds update/delete on `addresses` and `names`.

## Industry standards and libraries (primary sources, checked 2026-12-18)

### Addresses

- ISO 3166-1 alpha-2 country codes: https://www.iso.org/iso-3166-country-codes.html
- ISO 3166-2 subdivision codes: https://www.iso.org/standard/72483.html
- UPU S42, international postal address components and templates: https://www.upu.int/en/postal-solutions/programmes-services/addressing-solutions
- Google libaddressinput metadata (`fmt`, `require`, `upper`, `zip`, `zipex`, `sub_keys`, `sub_names`, `state_name_type`; field letters N/O/A/D/C/S/Z/X): https://github.com/google/libaddressinput/wiki/AddressValidationMetadata. The data is served at https://chromium-i18n.appspot.com/ssl-address.
- `commerceguys/addressing` v2.4.0 (2026-12-13, MIT, PHP >=8.0, requires doctrine/collections, suggests symfony/validator): https://github.com/commerceguys/addressing, https://packagist.org/packages/commerceguys/addressing.
  - `AddressInterface` getters: countryCode, administrativeArea, locality, dependentLocality, postalCode, sortingCode, addressLine1–3, organization, givenName, additionalName, familyName, locale.
  - Formats for 200+ countries, subdivisions for 66 countries, `DefaultFormatter` and `PostalLabelFormatter`.

### Phones and email

- ITU-T E.164: https://www.itu.int/rec/T-REC-E.164
- Google libphonenumber: https://github.com/google/libphonenumber. PHP port `giggsey/libphonenumber-for-php` 9.0.45 (2026-12-04, Apache-2.0, PHP ^8.1). A lite variant, `giggsey/libphonenumber-for-php-lite`, exists: https://packagist.org/packages/giggsey/libphonenumber-for-php
- RFC 5321 §2.4 (local-part case sensitivity): https://www.rfc-editor.org/rfc/rfc5321
- RFC 5322 §3.4.1: https://www.rfc-editor.org/rfc/rfc5322
- RFC 5891 (IDNA2008): https://www.rfc-editor.org/rfc/rfc5891
- RFC 6531 (SMTPUTF8): https://www.rfc-editor.org/rfc/rfc6531
- UTS #46: https://www.unicode.org/reports/tr46/

### Contacts and names

- vCard 4.0, RFC 6350: https://www.rfc-editor.org/rfc/rfc6350
- jCard, RFC 7095: https://www.rfc-editor.org/rfc/rfc7095
- CardDAV, RFC 6352 (out of scope): https://www.rfc-editor.org/rfc/rfc6352
- `sabre/vobject` 5.0.0 (2026-07-07, BSD-3-Clause, PHP ^8.2): https://packagist.org/packages/sabre/vobject
- W3C, Personal names around the world: https://www.w3.org/International/questions/qa-personal-names

### Verification and geocoding providers

- USPS: Web Tools APIs retired 2026-01-25, and the Addresses API (OAuth 2.0) replaces Address Validation. USPS restricts it to shipping-label validation, with no bulk use. https://www.usps.com/business/web-tools-apis/welcome.htm
- Google Address Validation API (component validation, geocode, USPS CASS for US/PR when enabled; Service Specific Terms apply): https://developers.google.com/maps/documentation/address-validation/overview
- Loqate (https://www.loqate.com) and Smarty (https://www.smarty.com): commercial alternatives, assessed in Q-6.

### Security and privacy

- NIST SP 800-63B, out-of-band authenticators: https://pages.nist.gov/800-63-4/sp800-63b.html
- GDPR (Regulation (EU) 2016/679), Art. 5, 15, 17, 20, 25: https://eur-lex.europa.eu/eli/reg/2016/679/oj
- OWASP Logging Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html

## Suite packages (the packages workspace, read only)

- **Polycart:**
  - `composer.json`: requires only Keystone and Keen among the suite packages, and does not require Roster (the precedent for D-002).
  - `config/polycart.php`: `owners`/`scopes`/`purchasables` morph aliases, `tables`, `routes`, `mcp`, `authorization`, `policies`, `audit`, `cortex` banners.
  - `README.md`: the API + MCP, Atrium module, OpenAPI client, Cortex, history and permissions sections.
  - `database/migrations/2026_01_01_000001_create_polycart_tables.php`: ULID keys, string morph columns.
  - `src/Domains/Scope/Contracts/{CartScope,CartParticipant}.php`.
- **Keystone:**
  - `src/Authorization/Contracts/{Scope,Permissions,Roles}.php`, `src/Authorization/{Abilities,ScopeChain}.php`.
  - `src/Mcp/{Server,Tool}.php`, `src/Actions/Action.php`, `src/Pagination/Pagination.php`, `src/Support/Surface.php`, `src/Contracts/ReadActionEvent.php`.
- **Guardian:**
  - Action approvals spec: `Guardian--2026-12-18-1224-action-approvals/docs/agent/specs/2026-12-18-1224-action-approvals/shape.md`.
    - D-003: reuse code primitives.
    - D-004: a verified SMS destination is Guardian's confirmed `sms` method. Guardian registers one without enabling 2FA. The host may bind `ApprovalDestinations`.
    - The basis for this spec's D-013.
  - `src/Domains/TwoFactor/Contracts/OneTimeCodeChannel.php`: `supports()`, `send()`.
  - `Events/OneTimeCodeConfirmedActionEvent.php`: what host glue can mirror from.
  - `Services/OneTimeCodes.php`: 6 digits, HMAC, 5 attempts, 60-second resend.
  - `Actions/StartOneTimeCodeEnrolmentAction.php`: the destination is stored on `TwoFactorMethodModel`.
- **Roster:**
  - `src/Roster.php`: `organization()`, `team()`, `preload()`.
  - `src/Domains/Organization/Models/OrganizationModel.php`, `Team/Models/TeamModel.php`: both implement Keystone `Scope`.
  - `src/Domains/User/Models/ProfileModel.php`: `current_organization_id`, `current_team_id`.
- **Keen:** `README.md`:
  - "How packages shape their entries" (`AuditHooks`, including `redact()`; `Auditable`; `UnauditedActionEvent`);
  - "Package history";
  - append-only, with `keen:prune` by age only (relevant to D-018 and Q-5).
- **Impex:** `README.md` "Writing a flow" and "Fanning out" (`batch()->using()`); `src/Domains/Batch/Contracts/BatchSource.php`.
- **Atrium:** the spec folder layout, `docs/agent/specs/2026-12-09-2222-atrium-v3-move-to-keystone-3-keen-3-and/`.
- **Standards:** `Standards/standards/**` (see standards.md). `architecture/dependencies.md` covers sibling `require` plus `{package}.{integration}.enabled`, no `class_exists()` guards, and never requiring a feature-flag package.

## The host app (`<host-app>`)

- `app/Domains/User/Flows/ImportUsersFlow.php`, `Actions/SyncUsersAction.php`: the `core:users` flow, `users.core_id`, core team → customer reference → organization link.
- `app/Models/Core/*`: read models on the `core` connection (`Model::getConnectionName()`).
- `config/impex.php` (`flows`), `config/polycart.php` (`owners` and `scopes` still commented out).
- `database/migrations/2026_10_14_142057_add_core_id_to_users_table.php`.
