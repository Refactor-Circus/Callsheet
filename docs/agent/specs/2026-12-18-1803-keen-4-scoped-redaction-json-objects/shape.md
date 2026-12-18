# Keen 4, scoped redaction, JSON objects — Shaping Notes

## Scope

A follow-up to the v1 address book (`2026-12-18-1308-callsheet-v1-address-book`) and its surfaces spec (`2026-12-18-1407-callsheet-surfaces-atrium-openapi-typesc`), branched from the latter. The owner needs no backwards compatibility.

1. **Scoped redaction.** Keen 4 removes `AuditHooks::redact()`. `CallsheetServiceProvider::registerAuditHooks()` redacts per model with `redactFor()`: `ContactModel` (names, organization, organization_unit, job_title, note), `AddressModel` (address lines, dependent_locality, postal_code, sorting_code, recipient, organization, latitude, longitude, verification_suggestion), `ContactPointModel` (value, raw_value, comparison_key). `redactEverywhere()` only with exact dotted paths, and only if Callsheet copies personal data into the context of entries about other subjects. `docs/privacy.md` no longer says the list "applies across the log".
2. **Keen 4 history opt-in.** `callsheet.keen.history.routes` / `callsheet.keen.history.mcp` config flags (strict booleans, default `true`), `Keen::historyRoutes('callsheet')` inside Callsheet's API route group, `Keen::historyTools('callsheet')` in `CallsheetServer::createContext()`.
3. **JSON objects for keyed maps.** Keyed maps that may be empty (`labels`, `errors`, `readiness`, `fields`, the stats counts, `erased`) answer `(object) $map`, so `{}` on HTTP and MCP. Keystone's MCP schema check now accepts JSON objects; the `[]` workaround (v1 decision D-B14) goes and its standards-feedback row is closed. Regenerate `openapi.json`, the TS client and the Atrium build if shapes change.
4. **Tests make no real HTTP calls.** `Http::preventStrayRequests()` in the test base.

Upstreams (unmerged, linked locally through the gitignored `composer.local.json`): Keen 4.0 (`Keen--2026-12-18-1750-history-is-opt-in-per-package`), Keystone with JSON-object schemas (`Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects`, released as 3.0.4 here).

## Decisions

All decided during build, pending owner review (owner unavailable).

- **K-1: Require `refactor-circus/keen ^4.0` and `refactor-circus/keystone ^3.0.4`.** Keen 4 is the API this spec adopts; Keystone 3.0.4 is the first release whose `McpTools`/`StructuredSchema` accept `stdClass` for `object`. Locally the path repositories are pinned to those versions (`options.versions`).
- **K-2: Drop `refactor-circus/cortex` from `require-dev`.** Nothing in `src/`, `tests/` or the workbench uses it (the ArchTest forbids the namespace; Cortex reads `callsheet.cortex` itself), and Cortex 3 requires `keen ^3.0`, so it blocks Keen 4 from resolving.
- **K-3: History flags live at `callsheet.keen.history.{routes,mcp}`, on by default.** Keen's upgrade guide puts them there and says on by default for signed-in surfaces; Callsheet's API and MCP server sit behind `auth:api`. This departs from `architecture/configuration` ("opt-in flags default false"); recorded in standards feedback. Env: `CALLSHEET_KEEN_HISTORY_ROUTES`, `CALLSHEET_KEEN_HISTORY_MCP`.
- **K-4: The history route registers from `CallsheetServiceProvider` through `loadApiRoutesFrom(fn () => Keen::historyRoutes('callsheet'))`.** Callsheet's routes are per domain; history belongs to none of them, and the provider already owns Keen wiring, so the ArchTest's Keen boundary stays as narrow as possible. `CallsheetServer` joins the boundary for `Keen::historyTools()`.
- **K-5: Redacted fields are constants per model** (`CallsheetServiceProvider::REDACTED_FIELDS`, keyed by model class), replacing the flat list. `AddressModel` also lists `organization` and `dependent_locality`, which are address-level personal data.
- **K-6: No `redactEverywhere()` unless a test proves personal data reaches another subject's context.** Determined in the build against the KeenTest seed (create, update, merge, delete): context carries only ids, so none was added.
- **K-7: Keyed maps answered as objects** are those that may be empty: `AddressCheckResource.errors`, `.readiness`, `.fields`; `AddressFormatResource.labels`; `StatsResource.addresses_by_country`, `.addresses_by_verification`, `.contact_points_by_kind`; erase `data.erased`; merge `meta.id_map` (for consistency, as it is a map). Lists stay arrays.

## Context

- Keen 4 `UPGRADE.md` "Upgrading to 4.0 from 3.x" and `CHANGELOG.md` (removed `redact()`, `redactFor()`, `redactEverywhere()`, `historyRoutes()`, `historyTools()`, strict flags).
- Keystone README "Keyed maps": emit `(object) $map`; `McpTools::call()` judges the JSON form.
- v1 shape D-B14 and the `mcp / resources` row in `docs/agent/standards-feedback.md`.
- No UI change: Atrium already reads `labels` as a record and treats `{}`/`[]` alike.

## Standards

- `architecture/configuration`: new config flags, banner, env, boolean coercion (departs on the default, K-3).
- `architecture/service-providers`: audit hooks and the history route are wired in the provider.
- `http/resources`: keyed maps in resources and MCP structured output.
- `http/routes`: the history route sits in Callsheet's named, prefixed group.
- `testing/arch-tests`: the Keen boundary in the ArchTest gains `CallsheetServer`.
- `testing/test-layers`: redaction and history at the feature layer; no stray HTTP.
