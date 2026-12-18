# Callsheet v1 address book — Shaping Notes

Shaped on 2026-12-18 from the approved draft spec, revision 2 (`<host-app>/docs/agent/product/parity/new-packages/addressbook/`, working name "Addressbook"). The draft is the requirements baseline; its shaping notes follow below unchanged apart from the rename (`addressbook` → `callsheet` in package, config, route, ability, language and MCP names). `host-glue.md` is host work for the host app and is not part of this spec.

## Scope

As the draft's "Scope" below, built as the standalone package `refactor-circus/callsheet` (namespace `RefactorCircus\Callsheet`, config `config/callsheet.php`, tables `callsheet_*`, abilities `callsheet.*`, language namespace `callsheet::`, MCP handle `callsheet`), at v1.0.0, on Keystone 3 and Keen 3.

## Decisions taken during the build (product owner delegated; pending owner review)

| # | Question | Decision |
|---|---|---|
| B-1 | Q-1 name | **Callsheet** (the draft's recommendation). |
| B-2 | Q-2 dependencies | Approved: `commerceguys/addressing ^2.4`, `giggsey/libphonenumber-for-php-lite ^9.0` (lite), `sabre/vobject ^4.5 \|\| ^5.0` as a hard `require`, with `callsheet.vcard.enabled` switching the vCard surface. |
| B-3 | Q-3 Guardian handshake | Host glue in v1. Guardian is the authority for verifying contact points; Callsheet only records `verified_at`/`verification_source` through the PHP-only `RecordContactPointVerificationAction`. No Guardian integration in the package. |
| B-4 | Q-4 Roster resolver | No Roster adapter in the package; the README documents the host `AddressBookScopes` binding. |
| B-5 | Q-5 Keen and erasure | Redact PII in Keen by default (`callsheet.audit.pii = redact`). |
| B-6 | Q-6 verification driver | Null driver only in v1 (plus the `FakeAddressVerifier` test double). |
| B-7 | Q-7 members editing | `sharing.members_can_edit` defaults to false. |
| B-8 | Q-8, Q-9 | Later (no contact links table; no Atrium "needs attention" queue in v1). Q-10 is host-app-only. |
| B-9 | Suite consumption | Keystone and Keen are required exactly as Polycart requires them (`^3.0.1` / `^3.0`, VCS repositories in `composer.json`, `bin/composer-local.php` for local path repositories). |
| B-10 | Build scope | The Atrium module (draft AC 50), the committed `openapi.json` with the TypeScript client (draft AC 35) and the CI `client`/`ui` jobs (part of draft AC 54) are split into a follow-up spec in this package. The JSON API, MCP server, PHP API, Keen, abilities and Cortex config ship here. Reason: they are separate build pipelines (Node, pnpm, the Atrium SDK) that sit on top of a stable API; shipping them in the same job would hold the API back. |

### Deviations from the draft found during implementation (pending owner review)

| # | Draft said | Built | Why |
|---|---|---|---|
| D-B1 | Address, contact-point and default events audit the contact as subject (`auditSubject()`) | Keen's subject is the record itself; `contact_id` rides in the context | Keen derives created/deleted diffs from the subject; with the contact as subject a new address would log the contact's fields as created |
| D-B2 | Reads have no events (standard) | Read actions fire `...ing/...ed` pairs implementing `ReadActionEvent` | AC 11 lists them, and Guardian/Dromedary do the same; Keen ignores them |
| D-B3 | One primary per (contact, purpose) | One primary per (contact, kind, purpose) | A primary phone and a primary email for `work` must coexist |
| D-B4 | `CountryData::subdivisions(string, ?string $parent, ...)` | `subdivisions(string, array $parents = [], ...)` | The library addresses nested subdivisions by the full parent path |
| D-B5 | Lookups answer `forbidden` for records the user cannot use | `not_found` for records in books the user cannot see; `forbidden` only when visible but refused | Same rule as AC 34 (another book is 404), so ids do not leak |
| D-B6 | Mask URLs and handles | Only emails and phones are masked | URLs and handles are public identifiers |
| D-B7 | `show-address` takes `ids` | Separate `lookup-contacts` and `lookup-addresses` tools, twins of the lookup routes | Keeps one action per tool and lets parity hold |
| D-B8 | Parity exceptions: `RecordContactPointVerificationAction`, `EraseOwnerDataAction`, vCard import | Also `ImportContactAction` (PHP/Impex), `PruneContactsAction` (Artisan) and `FormatAddressAction` (facade) | They have no route by design |
| D-B9 | Inline verification result in `meta.verification` | The stored result is in the address resource's `verification` | Same data, one place |
| D-B10 | `callsheet.vcard.enabled=false` | vCard routes answer 404 | As the config banner says |
| D-B11 | Redact list | Adds `job_title` and `verification_suggestion` (a suggested address) | Both are personal data |
| D-B12 | Verifier timeout enforced by Callsheet | Drivers enforce `timeout_seconds` (documented) | PHP cannot interrupt a blocking call portably |
| D-B13 | Snapshot shape | `AddressSnapshotData::toArray()` carries `v: 1`; merge `idMap` is flat (contacts, addresses, points) | Versioned for consumers freezing it |
| D-B14 | Object maps (`labels`, `errors`, stats, `erased`) | Serialised as JSON objects when filled, `[]` when empty | Keystone's MCP schema check rejects `stdClass`; see standards feedback |

Standards retrospective: two feedback rows added to `docs/agent/standards-feedback.md` (read-action events; object maps in MCP output). No standards changed.

## Draft shaping notes (revision 2)

### Revision 2 (2026-12-18)

The product owner's direction applies to the whole spec: "Don't worry about full parity with the legacy app, improve where you can. Treat these as agnostic packages. Follow industry best standards and practices." Revision 1 was a faithful port of the legacy app. Revision 2 treats the legacy app as a list of requirements and designs a generic address book to current practice. What changed, and why:

| # | Change | Why |
|---|---|---|
| R2-1 | **No cross-tenant dedupe.** Each address and contact point belongs to one contact. The shared, hash-keyed `addresses` and `channels` pools and the copy-on-write repointing are gone (old D-004, D-006, D-009). | The legacy app deduplicated across every owner. In a multi-tenant package that leaks information: a reused id or an already-set geocode tells one tenant another holds the same address. It also blocks erasure, because a shared row cannot be deleted while another tenant references it. It made enrichment visible across books too. Storage savings are negligible. D-004. |
| R2-2 | **Addresses are edited in place**, with a fingerprint for idempotency and duplicate finding. Orders freeze a versioned snapshot. | Copy-on-write existed so orders could point at rows that never change. A snapshot at use is the standard pattern (Shopify, Stripe, Polycart's own snapshotting) and simpler. D-008. |
| R2-3 | **International address model.** Country is required (ISO 3166-1 alpha-2). Fields follow libaddressinput / `commerceguys/addressing`. Per-country required fields, subdivisions (ISO 3166-2) and postal-code patterns come from that library's data, covering 200+ countries. Display and label formatting are per country. | The legacy app hard-coded US/CA regions and did not require a country (ticket). Neither is acceptable in a generic package. D-006, D-007. |
| R2-4 | **Phones via libphonenumber**: E.164 storage, type detection, national and international display. This replaces the NANP-only port. | The NANP port rejects every non-US/CA number. D-011. |
| R2-5 | **Emails per RFC 5321**: the local part is preserved, the domain is lower-cased and converted to IDNA ASCII, and comparison uses a case-folded key. | The legacy app lower-cased the whole address. RFC 5321 says the local part may be case-sensitive. D-012. |
| R2-6 | **Possession verification moves to Guardian.** The package no longer sends codes, stores code hashes or owns the "SMS number of record". It records a contact point's verification state and source when something verifies it. `SetSelfSmsNumberAction`, `ChannelCodeSender`, `VerifiedChannels` and the verifications table are removed. | A verified OTP destination is an authenticator (NIST SP 800-63B). Guardian already owns codes, delivery, masking, caps, and (action-approvals D-004) verified SMS destinations. Two code stacks would drift. D-013. |
| R2-7 | **Address verification and geocoding** run after commit by default, never block a write, and store status, provider, time and granularity. `enforce` mode is removed. | Best practice for USPS, Google, Loqate and Smarty is to advise, not reject: those services return false negatives (new builds, rural routes). D-014. |
| R2-8 | **Explicit duplicate finding and merge**, within one book. Create no longer silently reuses a contact that has matching names (old D-004). | Silent reuse surprises users and is wrong for common names. D-015. |
| R2-9 | **vCard 4.0 / jCard import and export.** | Interoperability with every contacts app. CardDAV is noted but out of scope. D-017. |
| R2-10 | **Privacy actions**: subject export, erasure and retention. Keen entries redact PII by default. | GDPR Art. 5(1)(c), 5(1)(e), 15, 17, 20 and 25. D-018. |
| R2-11 | **Purposes become a set per address**, so one address can be both shipping and billing. Defaults stay one per holder and purpose. | This matches vCard `ADR;TYPE=` (multi-valued) and avoids duplicate rows. D-009. |
| R2-12 | **Readiness replaces the legacy port.** "Is this address usable for this purpose" combines the country's required fields with configured per-purpose extras. Messages come from translatable language lines, so the host app overrides them with the legacy app's wording. | It must be generic, but the host app still needs the legacy app's text. D-010. |
| R2-13 | **Lookup cap** goes from 25 to `lookup.max_ids` 100, the Keystone page maximum. | 25 was a legacy-app product limit, not a technical one. D-021. |
| R2-14 | **Dependencies**: three maintained third-party libraries are proposed and need approval. There are still no sibling requires. Per the suite dependencies standard, any future sibling integration is `require` plus `callsheet.{integration}.enabled`. | D-002, D-016. |
| R2-15 | **Moved to host-glue.md**: US/CA-only countries, the legacy app message text (language overrides), legacy integer purpose codes, legacy region spellings, the core-table migration, the D365 address on file, ERP sanitising, and the SMS number of record (to Guardian). | These are host compatibility concerns. |
| R2-16 | PHP `^8.5` and Laravel `^13.46`, matching the suite's `composer.json` files (revision 1 said 8.4). | Consistency with Polycart, Guardian and Roster. |

Old Q-3, Q-4 and Q-6 are resolved (D-013, D-011, D-022). See Open questions for the new list.

### Scope

This is a new package, `refactor-circus/callsheet` (working name, Q-1), at v1.0.0, built on Keystone 3 and Keen 3. It is a generic address book for any suite app. It covers the requirements the legacy app's `app/Domains/Contact/**`, `app/Domains/Address/**` and the `HasAddresses`/`HasChannels` concerns meet, without being bound to their shapes.

### In

1. **Contacts.** A `person` or `organization` with vCard-aligned names, a label, an optional note (off by default, D-018), an owner, an optional sharing scope, and an optional external reference `(source, id)`. Each owner has exactly one **self card**.
2. **Addresses.** They belong to a contact and are edited in place. The country is required. Fields are structured per D-006, with a set of purposes, a label, an optional recipient and organization override, and verification and geocode results (D-014).
3. **Contact points.** Kind `phone`, `email`, `url` or `handle`, belonging to a contact, with a purpose set, a label, a primary flag per purpose, a phone extension, and a verification state and source (D-013).
4. **Country data.** Formats, required and used fields, subdivisions and postal patterns, from `commerceguys/addressing` (D-007). `countries.allowed` restricts the list.
5. **Formatting.** Single-line, multi-line display and postal label, per country and locale.
6. **Visibility and sharing.** The owner, plus the scopes an `AddressBookScopes` resolver returns for the user, plus Keystone abilities. Owner-only edit by default (`sharing.members_can_edit`).
7. **Defaults.** One address per holder and purpose. The holder is any configured owner or scope.
8. **Resolution.** "The address for this purpose" (an explicit address, else the default, else on-file, else null), returned in one flat shape, plus a versioned snapshot for freezing onto orders.
9. **Readiness.** Usable-for-purpose checks with translatable messages (D-010).
10. **Address verification and geocoding seam** (D-014).
11. **On-file provider seam.** Read-only rows from another system of record.
12. **Bulk lookup and search.**
13. **Duplicates and merge** within one book (D-015).
14. **Import.** An idempotent `ImportContactAction` (usable as an Impex `using()` target without requiring Impex) and vCard/jCard import. **Export** as vCard/jCard (D-017).
15. **Privacy.** Subject export, erasure, retention pruning, and PII redaction in audit (D-018).
16. **Surfaces.** JSON API, MCP server, OpenAPI and TS client, Atrium module, Keen audit and history, Keystone abilities, Cortex registration.

### Out

- **Possession proof (OTP) for phones and emails.** That is Guardian (D-013).
- **The D365 address on file, ERP country mapping and ERP string sanitising.** The host app.
- **Concrete verification and geocoding drivers.** v1 ships the contract, the null driver and a `fake` for tests. Drivers are v1.1 candidates (Q-6).
- **CardDAV (RFC 6352) server or sync.** Noted as a possible later package (D-017).
- **Typed contact relationships** (the legacy app `contactables`). v1.1 if needed (Q-8).
- **Carrier or line-type lookup for phones** (for example Twilio Lookup). Possible later seam (D-011).
- **Address autocomplete UI.** The Atrium form uses country-driven fields only. An autocomplete driver is a later seam.

### Decisions

- **D-001: Standalone package, not a Roster domain.** Addresses and contact points are not identity. Carts, orders, quotes, vendors and manufacturers all use them, and an app without Roster still wants an address book. Roster's scope is people and membership. The coupling Roster needs is "which scopes does this user's book include", and that sits behind one contract (D-003).
- **D-002: Suite dependencies are Keystone and Keen only. Third-party dependencies are listed in D-016.**
  - Roster is reached through Keystone's `Scope` and a host-bound resolver. Polycart does the same without requiring Roster.
  - Guardian is not needed (D-013).
  - Impex drives a plain action.
  - Cortex pulls the server from Keystone's registry.
  - Atrium reads `extra.atrium`.
  
  Per `architecture/dependencies`, a later sibling integration (for example a shipped Roster resolver, Q-4) would be a `require` plus `callsheet.{integration}.enabled`, checked strictly. There are no `class_exists()` guards, and Pennant is never required.
- **D-003: Scopes come from Keystone's `Scope`, membership from a resolver.** `AddressBookScopes::scopesFor($user)` and `defaultScope($user)` are bound by the host. The default returns none. `sharing.include_parent_scopes` (default false) walks `ScopeChain` parents.
- **D-004: Tenant isolation over storage savings.** Every address and contact point row belongs to exactly one contact, and every contact to exactly one owner's book. No id, row or enrichment result is shared between books. The cost is duplicate storage of identical addresses across tenants. That is negligible, and it is what every multi-tenant CRM does. This replaces the legacy app's global dedupe.
- **D-005: Names follow vCard.**
  - Columns: `full_name` (vCard `FN`, derived when blank), `honorific_prefix`, `given_name`, `additional_name`, `family_name`, `honorific_suffix`, `nickname`, `organization`, `organization_unit`, `job_title`.
  - There is no separate names table: the legacy app's deduplicated `names` bought nothing.
  - `full_name` is not split by heuristics. Many cultures don't order or split names the way Western forms assume (W3C "Personal names around the world").
- **D-006: The address model is libaddressinput's, through `commerceguys/addressing`'s `AddressInterface`.**
  - Columns: `country_code` (required, ISO 3166-1 alpha-2), `administrative_area`, `locality`, `dependent_locality`, `postal_code`, `sorting_code`, `address_line1`, `address_line2`, `address_line3`, `organization`, `recipient` and `locale`, plus `is_residential` (nullable, for carrier surcharges).
  - `recipient` is a single free-text name, falling back to the contact's names when formatting.
  - Structured fields, not one free-text block, so that per-country validation, formatting and carrier hand-off work. These are the same concepts UPU S42 standardises.
  - `locale` selects Latin vs local script formats (for example `ja` vs `ja-Latn`).
- **D-007: Country rules come from the library's data, enforced through a Laravel rule.**
  - `AddressFormat` gives required, used and uppercase fields and the postal pattern. `SubdivisionRepository` gives valid administrative areas (and localities where defined).
  - The package wraps these in its own `ValidAddress` Laravel rule. It does not pull `symfony/validator`, which the library only suggests.
  - The administrative area is stored as the library's subdivision code (for the US, the ISO 3166-2 suffix, `CA`). The resource also exposes the full `iso_3166_2` code (`US-CA`) where the library knows it.
  - HTTP and MCP writes are strict: an unknown subdivision, a postal code failing the pattern, a missing required field or a filled unused field all fail with field-keyed 422s.
  - Imports are lenient. Issues are stored on the row as `validation_issues` and surfaced by readiness (D-010).
- **D-008: Addresses are edited in place. Consumers freeze snapshots.**
  - An update changes the row, clears its verification and geocode results (D-014), and recomputes its `fingerprint`.
  - The fingerprint is SHA-256 over the normalised postal fields: trimmed, whitespace collapsed, case-folded, with country and subdivision codes upper-cased.
  - It is unique per `(contact_id, fingerprint)`. Creating the same address twice on one contact is idempotent and merges the purposes. It also feeds duplicate finding (D-015).
  - Anything that must not change (an order) stores `AddressSnapshotData` (versioned `v: 1`).
  - Keen history keeps the before and after, with PII redacted per D-018.
- **D-009: Purposes.**
  - An address carries a set of purposes from `purposes.addresses` (default `shipping`, `billing`). An empty set means "general".
  - A contact point carries a set from `purposes.contact_points` (default `home`, `work`, `mobile`, `fax`, `sms`, `main`), mirroring vCard `TYPE` parameters.
  - Purposes are config strings. Hosts add their own, for example `dropship`.
  - Defaults are one row per `(holder, purpose)`. With `defaults.require_matching_purpose` (default true), a default for `billing` must have `billing` in its set or have an empty set.
- **D-010: Readiness is separate from write validation.**
  - `AddressReadiness::issues($address, $purpose)` returns machine codes (`missing:postal_code`, `invalid:administrative_area`, `unverified`, …).
  - Its inputs are the country's required fields, `readiness.purposes.{purpose}.require` (extra fields, or `verified`), and any stored `validation_issues`.
  - `assertReady()` throws a `ValidationException` keyed `{purpose}_address`. The message comes from `callsheet::readiness.*` language lines, so hosts can override the wording.
- **D-011: Phones via libphonenumber.**
  - Input is parsed with a default region: the explicit `country`, else the contact's first address country, else `contact_points.phone.default_region`.
  - A row stores `value` (E.164), `country_code` (region), `number_type` (`mobile`, `fixed_line`, `fixed_line_or_mobile`, `voip`, `toll_free`, `premium_rate`, `shared_cost`, `personal_number`, `pager`, `uan`, `voicemail`, `unknown`) and `extension`.
  - Writes require `isValidNumber`. Imports keep unparseable input in `raw_value` with `value` null, flagged `invalid`.
  - `sms_capable` is a hint (`yes` for mobile, `maybe` for fixed-line-or-mobile, which covers all US/CA numbers, else `no`). Definitive line type needs a carrier lookup, which is out of scope.
  - Display gives national and international formats.
  - `contact_points.phone.allowed_regions` (null = any) restricts countries.
- **D-012: Emails per RFC 5321/5322.**
  - The `value` keeps the local part as written. The domain is lower-cased and stored in IDNA ASCII form (UTS #46).
  - A `comparison_key` (fully case-folded) is used for search, duplicates and uniqueness per contact. Nearly every mailbox provider treats the local part case-insensitively; RFC 5321 permits either.
  - No provider-specific canonicalisation (Gmail dots, `+tags`): it is wrong for other domains and changes the user's data.
  - Validation is Laravel's `email:rfc` (egulias). `email:dns` is opt-in through `contact_points.email.validation`.
- **D-013: The address book records verification. Guardian performs it.**
  - Proving someone holds a phone or mailbox is authenticator binding (NIST SP 800-63B). Guardian owns codes, delivery (`OneTimeCodeChannel`), masking, rate limits, send caps and, per its action-approvals D-004, the verified SMS destination for one-time codes. A second code stack in the address book would duplicate all of that, and its security properties would drift.
  - The package stores `verified_at` and `verification_source` (for example `guardian`, `import`, `email-link`, `host`) on a contact point. Only `RecordContactPointVerificationAction` sets them. It is a PHP-only action, not exposed over HTTP or MCP, so a caller cannot self-certify.
  - Changing a contact point's value clears its verification.
  - A host that wants the two in step listens for Guardian's confirmation events and calls the action (host-glue §4). Equally, Guardian's `ApprovalDestinations` can read a verified self-card point. The package needs neither Guardian nor a contract for it.
  - Third-party contacts (a ship-to's phone) cannot be possession-verified at all. The state just stays null.
- **D-014: Address verification and geocoding: advisory, after commit, with provenance.**
  - The `AddressVerifier` contract returns `AddressVerificationData`:
    - `status`: `verified`, `corrected`, `partial`, `unverifiable` or `error`;
    - `suggestion?`: fields;
    - `granularity`: `premise`, `street`, `locality` or `none`;
    - `is_residential?` (for example the USPS residential delivery indicator);
    - `latitude`, `longitude`;
    - `provider`, `reference?`;
    - `messages`;
    - `retain_until?`.
  - `verification.mode`:
    - `off` (default);
    - `after_commit`: a queued `VerifyAddressJob` after create and update;
    - `inline`: synchronous with a timeout, results attached to the response `meta.verification`.
  - Every mode stores the result. None rejects or changes the user's input. A suggestion is applied only by an explicit `ApplyAddressSuggestionAction`.
  - Driver failures store `status: error` and are reported. They never fail the write.
  - Drivers declare `retain_until`, because some provider terms restrict how long results are stored. `callsheet:prune` clears expired results (Q-6).
- **D-015: Duplicates and merge are explicit and within one book.**
  - `FindDuplicateContactsAction` scores pairs in one owner's book (or one scope's shared book):
    - exact E.164 match;
    - exact email comparison key;
    - address fingerprint;
    - normalised-name similarity.
  - It returns candidates with scores and reasons. It never crosses books.
  - `MergeContactsAction(survivor, merged[])` moves addresses and contact points, collapses identical fingerprints and comparison keys, repoints defaults, and deletes the merged contacts. Its finished event carries the id map so hosts can repoint references (carts).
  - Create never silently reuses a contact. With `duplicates.on_create: suggest` (default), the create response's `meta.possible_duplicates` lists candidates.
- **D-016: Third-party dependencies (need approval, Q-2).**
  - `commerceguys/addressing` ^2.4: MIT, maintained, v2.4.0 released 2026-12-13. Address formats for 200+ countries, subdivisions, CLDR country names, and the default and postal-label formatters.
  - `giggsey/libphonenumber-for-php-lite` ^9.0: Apache-2.0, the PHP port of Google's libphonenumber. The lite build drops the offline geocoder, carrier and timezone data, which the package doesn't use.
  - `sabre/vobject` ^4.5 || ^5.0: BSD-3-Clause, the reference PHP vCard parser and serialiser (used by Nextcloud and Baïkal).
  
  Writing any of these in-house would mean maintaining international data by hand.
- **D-017: vCard 4.0 is the interchange format.**
  - Export writes vCard 4.0 (`text/vcard`, RFC 6350) or jCard (`application/vcard+json`, RFC 7095).
  - Import reads vCard 3.0 and 4.0. A card's `UID` becomes `external_id` under source `vcard`, so a re-import updates the contact instead of duplicating it.
  - Field mapping: `N`/`FN`/`ORG`/`TITLE`/`NICKNAME` to names; `ADR` to addresses, with `TYPE` to purposes; `TEL`/`EMAIL`/`URL`/`IMPP` to contact points.
  - Unmapped properties are dropped and counted, not stored (minimisation, D-018).
  - CardDAV (RFC 6352) sync is out of scope. The `UID`, `REV` and stable ids keep it possible later.
- **D-018: Privacy by design.**
  - **Minimisation.** There are no birthday, gender, photo or free-form custom-field columns. `note` exists but is off unless `fields.note` is true. `meta` is for host references, not personal data (documented).
  - **Subject export.** `ExportSubjectDataAction(owner)` returns the owner's self card and book as JSON plus vCard (Art. 15 and 20).
  - **Erasure.**
    - `EraseOwnerDataAction(owner)` deletes an owner's book, self card and defaults (Art. 17).
    - `EraseContactsMatchingAction(identifier, books)` finds contacts by email comparison key or E.164 across the books the actor administers (needs `callsheet.privacy.erase`) and deletes them. This is for a third party who asks to be forgotten.
    - Both fire events that hosts use to erase their copies.
  - **Retention.**
    - `retention.contacts_inactive_days` (null = keep): `callsheet:prune` deletes contacts not updated or used within the window.
    - Verification results expire per D-014.
  - **Audit without PII.**
    - By default (`audit.pii: redact`), Keen entries record ids, kinds and which fields changed. Keen's `redact()` covers names, address lines, postal code, contact-point values and note.
    - Labels use the contact's `label`, or `{kind} {short id}`, never a name.
    - `audit.pii: full` is opt-in for hosts with a lawful basis.
    - Keen is append-only with time-based pruning, so erasure cannot reach existing entries. That is why redaction is the default (Q-5).
- **D-019: ULID keys and hard deletes.** Records are user data with no slug: the stated stored-identifiers exception, as Polycart's carts. Deletes are hard. History lives in Keen, redacted.
- **D-020: One flat resolved shape for every surface.**
  - `ResolvedAddressData` / `ResolvedAddressResource` carry the address fields, the contact's display names, flags `is_shared`, `is_default`, `is_on_file`, `on_file_source`, and `formatted` (single line and label).
  - On-file rows have `id: null`.
  - `AddressSnapshotData::fromResolved()` freezes one onto an order.
- **D-021: Bulk lookup.** `ids` 1..`lookup.max_ids` (default 100). The answer is one row per id: `ok`, `not_found` or `forbidden`. It adopts Keystone's `/lookup` convention when that ships.
- **D-022: No feature flags of our own.** Routes, the MCP web route, audit and Cortex are config flags, checked strictly. Per-route and per-tool kill switches are the host's (PennantPlus or middleware). Pennant is never required. This resolves revision 1's Q-6.

### Industry standards

| Topic | Standard or source | How the package applies it |
|---|---|---|
| Country codes | ISO 3166-1 alpha-2 ([iso.org/iso-3166-country-codes](https://www.iso.org/iso-3166-country-codes.html)) | `country_code` is required and validated (D-006) |
| Subdivisions | ISO 3166-2 ([iso.org/standard/72483](https://www.iso.org/standard/72483.html)) | `administrative_area` code plus exposed `iso_3166_2` (D-007) |
| Address components and templates | UPU S42, *International postal address components and templates* ([upu.int, S42](https://www.upu.int/en/postal-solutions/programmes-services/addressing-solutions)) | Structured components and per-country templates (D-006) |
| Per-country formats, required fields, postal patterns | Google libaddressinput metadata, served by `chromium-i18n.appspot.com/ssl-address` ([AddressValidationMetadata](https://github.com/google/libaddressinput/wiki/AddressValidationMetadata)): `fmt`, `require`, `upper`, `zip`, `sub_keys`; fields N/O/A/D/C/S/Z/X | Through `commerceguys/addressing`, whose data was generated from Google's Address Data Service and is now maintained by the library ([github.com/commerceguys/addressing](https://github.com/commerceguys/addressing)) (D-007, D-016) |
| Address formatting | The same metadata's `fmt`/`upper`, and the library's `DefaultFormatter`/`PostalLabelFormatter` | `formatted.single_line`, `formatted.lines`, `formatted.label` (spec AC 21) |
| Phone numbers | ITU-T E.164 ([itu.int, E.164](https://www.itu.int/rec/T-REC-E.164)); Google libphonenumber ([github.com/google/libphonenumber](https://github.com/google/libphonenumber)), PHP port [giggsey/libphonenumber-for-php](https://github.com/giggsey/libphonenumber-for-php) | E.164 storage, type detection, display (D-011) |
| Email syntax and case | RFC 5321 §2.4 (local part may be case-sensitive; domains are not) ([rfc-editor.org/rfc/rfc5321](https://www.rfc-editor.org/rfc/rfc5321)); RFC 5322 §3.4.1 addr-spec ([rfc5322](https://www.rfc-editor.org/rfc/rfc5322)); IDNA2008 RFC 5891 and UTS #46 ([unicode.org/reports/tr46](https://www.unicode.org/reports/tr46/)); SMTPUTF8 RFC 6531 | D-012 |
| Contact interchange | vCard 4.0, RFC 6350 ([rfc6350](https://www.rfc-editor.org/rfc/rfc6350)); jCard, RFC 7095 ([rfc7095](https://www.rfc-editor.org/rfc/rfc7095)); CardDAV, RFC 6352 (out of scope) | D-005, D-017 |
| Name handling | W3C, *Personal names around the world* ([w3.org/International/questions/qa-personal-names](https://www.w3.org/International/questions/qa-personal-names)) | No name splitting, `full_name` kept (D-005) |
| Out-of-band verification | NIST SP 800-63B §5.1.3 (out-of-band authenticators; PSTN restricted) ([pages.nist.gov/800-63-4](https://pages.nist.gov/800-63-4/sp800-63b.html)) | Possession proof is Guardian's (D-013) |
| Address verification providers | USPS Addresses API v3 (Web Tools retired 2026-01-25; for shipping validation only, not bulk) ([usps.com/business/web-tools-apis](https://www.usps.com/business/web-tools-apis/welcome.htm)); Google Address Validation API ([developers.google.com/maps/documentation/address-validation](https://developers.google.com/maps/documentation/address-validation/overview)); Loqate; Smarty | Driver contract with provenance and `retain_until`; advisory only (D-014, Q-6) |
| Privacy | GDPR Art. 5(1)(c) minimisation, 5(1)(e) storage limitation, 15 access, 17 erasure, 20 portability, 25 by design ([eur-lex.europa.eu, 2016/679](https://eur-lex.europa.eu/eli/reg/2016/679/oj)); OWASP Logging Cheat Sheet, data to exclude ([cheatsheetseries.owasp.org](https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html)) | D-018 |

Verified on 2026-12-18:
- the `commerceguys/addressing` 2.4.0 release and its `AddressInterface` field list;
- libphonenumber-for-php 9.0.45 and its lite variant;
- sabre/vobject 5.0.0;
- the USPS Web Tools retirement;
- the libaddressinput metadata keys.

### Context

- **Visuals:** none. The Atrium module follows Polycart's. The address form renders fields and labels from `GET /countries/{code}` (the format's used fields, required fields, labels such as "State" or "Prefecture", and subdivisions).
- **References:** references.md.
- **Product alignment:** parity README §3 names "Addressbook … could live in Roster instead". D-001 settles that. Guardian action-approvals D-004 names this package as a possible source of verified destinations. D-013 keeps the authority in Guardian and offers the self card's verification state as a read-only input.

### Standards Applied

See standards.md: architecture (dependencies, domain-modules, naming, configuration, container-bindings, service-providers, public-api), actions (actions-events, domain-guards), data (data-objects, value-objects), models (models, migrations, lifecycle-events, stored-identifiers), http (authorization, request-persist, resources, routes), errors (exceptions), testing (test-layers, arch-tests).

### Open questions

- **Q-1: Name.** `callsheet` is the working name. Suite names are short and a little playful (Polycart, Keen, Tarmac, Roster). Proposals: **Callsheet** (recommended), Whereabouts, Waypoint. Avoid "Rolodex", which is a trademark.
- **Q-2: Approve the three dependencies (D-016).**
  - Lite or full libphonenumber? The recommendation is lite, since the full build's offline carrier data is unreliable after number porting.
  - Should sabre/vobject be a hard `require`, or `suggest` with vCard routes off when absent? The suite standard prefers `require` plus a flag (`callsheet.vcard.enabled`). The recommendation is `require`.
- **Q-3: Guardian handshake for verified destinations (D-013).**
  - Guardian action-approvals D-004 makes Guardian's confirmed SMS method the source of truth, and says Guardian "offers a way to register a verified SMS number without turning on two-factor".
  - Confirm that Guardian's write-spec includes that registration, and an event the host can mirror from.
  - Should the address book later ship a `guardian` integration (require Guardian plus `callsheet.guardian.enabled`) that mirrors it automatically, instead of host glue? The recommendation is host glue in v1.
- **Q-4: Ship a Roster scope resolver?**
  - The suite standard allows a `require` on Roster plus `callsheet.roster.enabled`. That would make every install pull Roster, which Polycart avoided.
  - The recommendation is no: keep the roughly 15-line host binding documented in the README.
- **Q-5: Keen and erasure.**
  - Keen is append-only and only prunes by age. With `audit.pii: redact` there is nothing personal to erase.
  - Is redaction-by-default acceptable to product (history shows "address line 1 changed" but not the values)?
  - Or should Keen gain per-subject redaction, a Keen spec?
- **Q-6: First verification and geocoding driver.**
  - Which provider does the host want first?
  - USPS Addresses v3 is US only, restricted to shipping-label validation, and rate-limited.
  - Google Address Validation's terms restrict storing results.
  - Smarty and Loqate are commercial.
  - Ship drivers in the package (v1.1) or in the host app?
- **Q-7: Members editing shared contacts.** `sharing.members_can_edit` defaults to false (owner edits, members copy). Is that right for a generic package? Many CRMs let a shared book be edited by its scope. The alternative default is true, with the owner-only rule kept in the host app's config.
- **Q-8: Contact relationships.** Does anything need typed links (contact person of an organization, vendor contact)? vCard 4.0 has `RELATED` and `MEMBER`. If so, add `callsheet_contact_links` in v1.1.
- **Q-9: Lenient-import visibility.** Imported addresses with `validation_issues` are kept and blocked at readiness. Should the Atrium module show a "needs attention" queue in v1, or later?
- **Q-10: Coexistence with the legacy site** (host-app-only, see host-glue.md §6). Can the legacy app's address book be frozen at cutover, or is write-back needed?

## Context

- References: references.md (sibling packages first, then the draft's legacy-app and standards references).
- Visuals: none; the Atrium module is deferred (B-10).
- Product alignment: there is no `docs/agent/product/` yet in this package; the host app's parity sweep is the product context.

## Standards

See standards.md: the 22 `refactor-circus/standards` standards all apply (architecture, actions, data, models, http, errors, testing), with the draft's stated exception for stored identifiers (ULID route keys, D-019).
