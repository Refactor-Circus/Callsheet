# Verification: Callsheet surfaces: Atrium, OpenAPI, TypeScript client

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: stats by scope, recent, attention | pass | tests/Feature/BookActionsTest.php "counts contacts by scope, most first, with unshared contacts under a null scope", "lists the five contacts changed most recently", "counts and lists the addresses that need attention" (each also creates another user's contact or address that must not appear) |
| Criterion 2: StatsResource, API and MCP | pass | tests/Feature/Http/BookApiTest.php "shows stats to those granted them"; tests/Feature/Mcp/McpTest.php "answers the stats the Atrium widgets read"; tests/Feature/Mcp/OutputSchemaTest.php "declares an output schema on every tool"; tests/Feature/OpenApiTest.php "documents the stats the Atrium widgets read" |
| Criterion 3: OpenAPI 3.1 document, server, format | pass | OpenApiTest "is an OpenAPI 3.1 document of the Callsheet API 1.0.0, served under the route prefix", "is pretty-printed with sorted keys", "holds no machine-specific value" |
| Criterion 4: one operation per route, summaries | pass | OpenApiTest "documents every callsheet API route once, under its route name", "names a summary for every operation", "documents no history or MCP operation, though both sit beside the API" |
| Criterion 5: resource components, typed bodies, 204s | pass | OpenApiTest "describes every resource with the fields its schema() declares", "answers one resource, a list of them or a page of them", "answers every operation with a typed body, or no content", "lists the addresses on file beside the page" |
| Criterion 6: vCard media types, multipart, path params | pass | OpenApiTest "serves vCard and jCard from the export, and a vCard from a contact", "imports one file as a multipart upload", "documents a path parameter only in the path" |
| Criterion 7: workbench:openapi, deterministic, fresh | pass | OpenApiTest "matches a fresh export of the workbench", "exports byte-identical documents twice in a row, from a clean in-memory database" |
| Criterion 8: client package | pass | OpenApiTest "publishes @refactor-circus/callsheet-client 1.0.0 as an esm package built into dist", "depends on openapi-fetch only and pins its generators exactly", "generates the schema from openapi.json, builds with tsc and type-checks", "commits the generated schema and the built client" |
| Criterion 9: client exports | pass | OpenApiTest "exports createCallsheetClient, CallsheetClient and the schema types", "builds createCallsheetClient on openapi-fetch" |
| Criterion 10: stamp and schema freshness | pass | OpenApiTest "stamps the client with the committed openapi.json", "writes the stamp with bin/client-stamp.php", "generates the schema from every documented path" |
| Criterion 11: client:generate, git and dist | pass | OpenApiTest "regenerates through composer client:generate, with Scramble for the workbench only", "ships openapi.json and the client, and keeps client dependencies out of git" |
| Criterion 12: extra.atrium and committed dist | pass | tests/Feature/AtriumModuleTest.php "declares the built script and stylesheet in extra.atrium, and both are committed", "declares its Atrium integration in the committed manifest the build writes" |
| Criterion 13: manifest | pass | atrium/test/integration.test.ts "declares seven screens, two nav links, three widgets and one search source", "reads the purposes from the host's config through screen options" (`expectIntegrationManifest` runs the SDK's checks) |
| Criterion 14: atrium.ts mapping, "Not ported" | pass | integration.test.ts "has a screens entry in src/atrium.ts for every screen key, and nothing else", "has a page for every screen, at the path the manifest declares", "resolves each path to its page", "registers a component for each widget and a resolver for each search source, and nothing else", "lists what it does not port at the top of src/atrium.ts (S-13)" |
| Criterion 15: contacts list | pass | atrium/test/contacts.test.ts "the contacts list" (load and links, search and kind in query, opens filtered, pages, empty and retry, 403 notice, header links) |
| Criterion 16: new contact | pass | contacts.test.ts "the new contact form" (creates and opens, lists possible duplicates, 422 under its field, labels every field) |
| Criterion 17: contact detail | pass | atrium/test/contact.test.ts "loading", "editing and deleting", "addresses and defaults", "contact points", "duplicates" |
| Criterion 18: country-driven address form | pass | atrium/test/address.test.ts "the new address form" (countries, fields/labels/required per format, subdivision select, example, store, 422) and "the address screen" (update, verify 409, suggestion, validation issues, delete) |
| Criterion 19: addresses list | pass | atrium/test/addresses.test.ts "lists each address with its country, contact, verification and attention badge", "lists the addresses on file elsewhere apart, labelled read-only", "filters by the configured purposes and the search" |
| Criterion 20: import and export | pass | atrium/test/interchange.test.ts "downloads contacts.export as vCard by default, then as jCard matching a search, only the user's own", "uploads the chosen file as multipart and reports the counts and issues in a live region", "shows a 422 on the file field" |
| Criterion 21: widgets | pass | atrium/test/widgets.test.ts (one shared /stats request; each widget's rows and links; reasons in text; 403 no-access; error card) |
| Criterion 22: search source | pass | atrium/test/search.test.ts (q and per_page, title/subtitle/link, kind subtitle, 403 dropped, nothing while inactive) |
| Criterion 23: WCAG 2.2 AA | pass | atrium/test/accessibility.test.ts, every page: "labels every form control", "names every icon-only button and link", "gives every verification and attention badge its meaning in text"; "marks the address format's required fields and says what the mark means"; "puts each change's outcome in a status region and its failure in an alert region"; atrium/test/nuxt-ui-guard.test.ts "composes Nuxt UI, with no raw HTML controls" |
| Criterion 24: locale keys | pass | integration.test.ts "uses only t() keys its locale file holds", "words every verification status, attention reason, point kind and configured purpose" |
| Criterion 25: pnpm checks, build.json, AtriumModuleTest | pass | `pnpm typecheck` exit 0; `pnpm test` 10 files, 88 tests passed; `pnpm build` exit 0 with no diff in dist/atrium; AtriumModuleTest "was built for the callsheet key and Atrium's shared API 2.0", "was built from the module's sources as they are now", "ships dist/atrium and leaves the module's sources out of the Composer dist", "pins the Atrium SDK as a development dependency of the module only, with nothing it brings itself" |
| Criterion 26: CI client and ui jobs | pass | OpenApiTest "checks the document and the client in CI"; AtriumModuleTest "builds, type-checks and tests the module in the ui job and fails on a stale build" |
| Criterion 27: README and CHANGELOG | pass | README.md "## OpenAPI and TypeScript client", "## Atrium module" (regenerate commands, `createCallsheetClient` example, screens table, widgets, `callsheet.atrium`); CHANGELOG.md Unreleased entry |
| Criterion 28: composer test | pass | see Full gate |
| Tasks | pass | every box in tasks.md ticked |
| Full gate | pass | `composer test` exit 0: PHPStan 0 errors, Pint passed, type coverage 100.0 %, Pest 249 passed (1128 assertions) |
| Standards drift | pass | `vendor/bin/ringside check`: "ringside: check passed." |

## Failures

None.

## Tasks to reopen

None.

## As built

- The CI `client` job landed with group 2 and the `ui` job with group 3, because OpenApiTest and AtriumModuleTest assert them; group 4 kept the docs.
- `meta.on_file` is a list of read-only resolved addresses (no id), not a count: the addresses screen lists them in a separate card labelled read-only.
- Default purposes: an address offers "make default" for each configured purpose it carries (AC 17), so an address with no purposes offers none.
- The search source subtitles a contact with its organization, else its kind (AC 22).
- Required fields: Nuxt UI marks a required `UFormField` label with a CSS `*`, so each form with required fields says in text that "Fields marked * are required", and the controls carry `required`.
- The accessibility suite resolves names from the mounted page's own root (the test mount is detached from `document`) and skips Reka UI's fully hidden `data-hidden` mirror inputs; the export format is a `URadioGroup` with its own `legend`, since a `UFormField` label does not name a radio group.

## Atrium fixture

No Atrium change is needed for the module to work: Atrium discovers Callsheet from `composer.json` `extra.atrium` and reads `dist/atrium/integration.json`; the module's own suite checks the manifest with `expectIntegrationManifest()` and builds screen payloads locally (Polycart's pattern). Atrium was not modified.

Follow-up (optional, in the Atrium repo, for contract coverage in Atrium's own suite as its other suite packages have):

1. Add `tests/Fixtures/Manifests/callsheet/integration.json`, a copy of Callsheet's `atrium/src/integration.json`.
2. Add `tests/Feature/Integrations/CallsheetIntegrationTest.php` on the pattern of `PolycartIntegrationTest.php`: `IntegrationFixture::installed('callsheet')`, `IntegrationFixture::serveApi('callsheet')`, `IntegrationFixture::register()`, asserting the `callsheet.atrium` feature, the two nav items, the three widgets, the `callsheet` search source and the seven screens with their paths and `$config` options (`callsheet.purposes.addresses`, `callsheet.purposes.contact_points`), then `assertMatchesFixture()`.
3. Run it with `UPDATE_FIXTURES=1 vendor/bin/pest` to write `ui/sdk/test/fixtures/integrations/callsheet.json`.

Standards retrospective: no changes. The work followed http/resources (the OpenAPI components are the resources' `schema()`), actions-events (stats stays a read action), test-layers, arch-tests and dependencies (no PHP reference to Atrium) without deviation, and invented no new PHP pattern; the OpenAPI, client and Atrium module layouts copy Guardian's and Polycart's.
