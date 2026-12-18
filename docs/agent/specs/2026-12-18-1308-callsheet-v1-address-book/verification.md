# Verification: Callsheet v1 address book

Date: 2026-12-18 · Result: PASS

Deviations found while building are recorded in `shape.md` (D-B1 to D-B14) and `docs/agent/standards-feedback.md`; all are pending owner review.

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: six domain modules with their providers | pass | `src/Domains/{Contact,Address,ContactPoint,Book,Interchange,Privacy}`; tests/Feature/ProviderTest.php "binds a default for every contract" |
| Criterion 2: composer requirements | pass | `composer.json`; tests/ArchTest.php "the address library is reached only through its adapters" (and phone, vCard) |
| Criterion 3: no sibling class names | pass | tests/ArchTest.php "the package names no sibling it does not depend on" |
| Criterion 4: exceptions descend from CallsheetException | pass | `src/Exceptions/CallsheetException.php`; library exceptions caught in `Support` adapters (tests/Feature/InterchangeActionsTest.php "limits cards and refuses unreadable files") |
| Criterion 5: models, tables, ULIDs, policies | pass | tests/Feature/ModelsTest.php "reads its tables from config"; tests/ArchTest.php "every model has a policy in the config" |
| Criterion 6: three migrations | pass | `database/migrations/*`; tests/ArchTest.php "tables are named through Tables, never as literals" |
| Criterion 7: tenant isolation | pass | tests/Feature/AddressActionsTest.php "stores the same address in two books as two rows, verified independently" |
| Criterion 8: address fingerprint | pass | tests/Unit/AddressFingerprintTest.php (5 tests) |
| Criterion 9: HasAddressBook / HasSharedAddressBook | pass | tests/Feature/BookActionsTest.php "lets a scope hold defaults"; workbench models |
| Criterion 10: one self card per owner | pass | tests/Feature/ModelsTest.php "keeps one self card per owner with a unique index…", "returns the winning row when another request makes the self card first" |
| Criterion 11: actions, events, transactions | pass | tests/ArchTest.php "actions are final, run through execute() and keep handle() protected", "every action dispatches a starting and a finished event", "actions write inside a transaction" |
| Criterion 12: create never reuses a contact | pass | tests/Feature/ContactActionsTest.php "always inserts, suggesting possible duplicates in the same book only" |
| Criterion 13: idempotent addresses | pass | tests/Feature/AddressActionsTest.php "returns the existing address for the same fingerprint, unioning purposes" |
| Criterion 14: update edits in place | pass | tests/Feature/AddressActionsTest.php "edits in place, clearing verification…", "refuses an update that collides with a sibling address" |
| Criterion 15: deletes clear defaults first | pass | tests/Feature/AddressActionsTest.php "clears the defaults pointing at a deleted address…"; ContactActionsTest "clears defaults before deleting a contact, and keeps the self card" |
| Criterion 16: SetDefaultAddressAction guards | pass | tests/Feature/BookActionsTest.php "refuses a default the holder cannot view, or marked for other purposes" |
| Criterion 17: copy without verification | pass | tests/Feature/ContactActionsTest.php "copies a contact into the actor's book without verification state" |
| Criterion 18: resolution order | pass | tests/Feature/BookActionsTest.php "resolves an explicit address, the default, then the address on file, then nothing", "falls through a stale default", "snapshots the address…, versioned" |
| Criterion 19: readiness | pass | tests/Unit/ReadinessTest.php (3 tests) |
| Criterion 20: contact-point normalisation | pass | tests/Unit/ContactPointNormalisationTest.php (8 tests); tests/Feature/ContactPointActionsTest.php |
| Criterion 21: formatting | pass | tests/Unit/FormattingTest.php "formats an address the way its country writes it" (US, DE, JP local and Latin, GB) |
| Criterion 22: one verification writer | pass | tests/ArchTest.php "only RecordContactPointVerificationAction writes contact-point verification"; ContactPointActionsTest "records verification, and clears it when the value changes" |
| Criterion 23: ImportContactAction | pass | tests/Feature/InterchangeActionsTest.php "imports a row leniently…", "writes nothing when the same row is imported again", "validates a raw row like an Impex batch item" |
| Criterion 24: vCard | pass | tests/Feature/InterchangeActionsTest.php "exports vCard 4.0 and jCard", "round-trips vCards apart from REV", "reads vCard 3.0…", "limits cards…" |
| Criterion 25: verification modes | pass | tests/Feature/AddressActionsTest.php "never calls the driver while verification is off", "queues verification after commit", "verifies inline…", "stores an error and keeps the write…" (inline result in `verification`, D-B9) |
| Criterion 26: duplicates and merge | pass | tests/Unit/DuplicateScoringTest.php; tests/Feature/BookActionsTest.php "merges contacts, collapsing identical records and repointing defaults", "refuses to merge across books" |
| Criterion 27: privacy | pass | tests/Feature/PrivacyActionsTest.php (5 tests) |
| Criterion 28: routes in the package group | pass | tests/Feature/Http/*ApiTest.php use every `callsheet.*` route name |
| Criterion 29: FormRequests, one-line controllers, resources, pagination | pass | tests/ArchTest.php "requests build their Data from what they validated"; ContactApiTest "lists the self card first, then by name, paginated" |
| Criterion 30: GET /addresses ordering and meta.on_file | pass | tests/Feature/Http/AddressApiTest.php "lists addresses for a purpose with the default first and on-file rows in meta" |
| Criterion 31: lookups | pass | tests/Feature/Http/BookApiTest.php "looks up many ids in order, once each", "limits a lookup" |
| Criterion 32: countries | pass | tests/Feature/Http/AddressApiTest.php "lists countries and shows a country's format", "serves a host country over HTTP" |
| Criterion 33: check and verify | pass | tests/Feature/Http/AddressApiTest.php "checks fields without saving", "answers 409 for verify without a driver, and verifies with one" |
| Criterion 34: 401 / 404 / 403 copy_to_edit / history | pass | tests/Feature/Http/ContactApiTest.php "asks a guest to sign in", "hides another book's contact behind a 404", "tells a member to copy a shared contact before changing it"; InterchangeApiTest "serves Keen history of a contact to those who may view it" |
| Criterion 35: OpenAPI and client | deferred | shape.md B-10 (follow-up spec) |
| Criterion 36: MCP server and parity | pass | tests/Feature/Mcp/McpTest.php "offers every tool, verify-address only with a driver"; OutputSchemaTest "declares an output schema on every tool", "reaches every action from both surfaces, bar the listed exceptions" (D-B7, D-B8) |
| Criterion 37: tool descriptions | pass | `src/Domains/*/Mcp/Tools/*Tool.php` descriptions (ids, on_file read-only, show-country first, ISO codes); `Mcp\Schemas::addressFields` |
| Criterion 38: masking; erase never echoes | pass | tests/Feature/Mcp/McpTest.php "masks contact points the actor may not change", "erases matching contacts without echoing the identifier"; ContactApiTest "masks contact points a viewer may not change" |
| Criterion 39: config shape | pass | tests/Feature/ProviderTest.php "follows the suite config pattern" |
| Criterion 40: language lines | pass | tests/Feature/ProviderTest.php "publishes config, language lines and migrations under their tags", "lets a host override a language line" |
| Criterion 41: contracts with defaults | pass | tests/Feature/ProviderTest.php "binds a default for every contract" (D-B4 for `subdivisions`) |
| Criterion 42: swapping the data source | pass | tests/Feature/ContractsTest.php (3 tests); AddressApiTest "serves a host country over HTTP" |
| Criterion 43: Keen hooks and redaction | pass | tests/Feature/KeenTest.php "records the address book without personal data", "labels records without names", "stays out of the log while auditing is off" (D-B1, D-B11) |
| Criterion 44: abilities | pass | tests/Feature/ProviderTest.php "declares its abilities with default roles"; BookApiTest "shows stats to those granted them"; InterchangeApiTest "erases a subject's contacts only with the ability…" |
| Criterion 45: Roster documented | pass | README.md "Owners and scopes" |
| Criterion 46: Guardian documented | pass | README.md "Verification (what is, and isn't, the address book's job)" |
| Criterion 47: Polycart documented | pass | README.md "Default addresses and resolution" |
| Criterion 48: Impex | pass | tests/Feature/InterchangeActionsTest.php "validates a raw row like an Impex batch item" (raw-array `execute()`); docs/importing.md |
| Criterion 49: Cortex | pass | `config/callsheet.php` `cortex` section; README.md "Cortex" |
| Criterion 50: Atrium module | deferred | shape.md B-10 (follow-up spec) |
| Criterion 51: docs | pass | README.md, docs/{addresses-and-countries,contact-points,verification-drivers,sharing-and-visibility,privacy,importing,events}.md, resources/boost/skills/callsheet-development/SKILL.md, CHANGELOG.md (1.0.0) |
| Criterion 52: test layers | pass | tests/Unit, tests/Feature/*ActionsTest.php, tests/Feature/Http, tests/Feature/Mcp, tests/Feature/ContractsTest.php, tests/Feature/KeenTest.php |
| Criterion 53: arch rules | pass | tests/ArchTest.php (20 rules) |
| Criterion 54: composer test | pass | Pint, PHPStan max (0 errors), type coverage 100%, Pest 181 passed (CI client/ui jobs deferred, B-10) |
| Tasks | pass | every box in tasks.md is ticked |
| Full gate | pass | `composer test` exit 0 |
| Standards drift | pass | `vendor/bin/ringside check` passed |

## Failures

None.

## Tasks to reopen

None.
