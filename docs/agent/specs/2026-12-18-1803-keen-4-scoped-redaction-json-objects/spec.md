# Keen 4, scoped redaction, JSON objects

## Goal

Move Callsheet onto Keen 4 (scoped redaction, package-owned history) and Keystone's JSON-object schemas, so Callsheet's redaction stops hiding other packages' fields, its history is served only behind its own flags, and every keyed map answers `{}` when empty.

## Acceptance criteria

1. `composer.json` requires `refactor-circus/keen ^4.0` and `refactor-circus/keystone ^3.0.4`, and no longer requires `refactor-circus/cortex`.
2. While `callsheet.audit.pii` is `redact`, the audit log holds no contact name, organization, job title, note, address line, postal code, sorting code, recipient, coordinates, verification suggestion or contact-point value, for create, update, delete and merge.
3. Callsheet's redaction is scoped: `AuditHooks::redactedFor()` lists Callsheet's fields for `ContactModel`, `AddressModel` and `ContactPointModel` (each only its own), and none of them for a model of another package. No `redact()` call remains.
4. While `callsheet.audit.pii` is `full`, the log records the values.
5. `config/callsheet.php` has `keen.history.routes` and `keen.history.mcp`, both `true` by default, boolean-coerced from `CALLSHEET_KEEN_HISTORY_ROUTES` / `CALLSHEET_KEEN_HISTORY_MCP`, with a banner.
6. With `callsheet.keen.history.routes` true, `GET {prefix}/history` is the route `callsheet.history.index` behind Callsheet's middleware (a guest gets 401); with it false, the route does not exist. (Keen reads the flag strictly; Callsheet's config coerces the env value to a boolean.)
7. With `callsheet.keen.history.mcp` true and auditing on, the server offers `list-callsheet-history-tool`; with the flag false, or `callsheet.audit.enabled` false, it does not. Building the context twice offers the tool once.
8. Keyed maps that may be empty answer a JSON object, `{}` when empty, on HTTP and MCP: `check-address` `errors`, `readiness`, `fields`; `show-country` `labels`; `callsheet-stats` `addresses_by_country`, `addresses_by_verification`, `contact_points_by_kind`; `erase-contacts-matching` `erased`; `merge-contacts` `meta.id_map`. Every MCP tool's structured output still passes its declared schema.
9. The v1 `[]` decision is retired: the `mcp / resources` row in `docs/agent/standards-feedback.md` is closed, and `openapi.json`, the TS client and the Atrium build are current (`OpenApiTest` and the Atrium checks pass).
10. Tests cannot make real HTTP calls: the test base calls `Http::preventStrayRequests()`.
11. `docs/privacy.md`, `README.md` and the config banner describe scoped redaction and the history flags; none says Callsheet's list applies across the log.

## Design

- `CallsheetServiceProvider::REDACTED_FIELDS` becomes `array<class-string<Model>, list<string>>`; `registerAuditHooks()` calls `$hooks->redactFor($class, ...$fields)` for each entry while `audit.pii` is `redact`. `redactEverywhere()` is added only with exact dotted paths if a test shows personal data in the context of an entry about another subject.
- The provider loads `Keen::historyRoutes('callsheet')` through `loadApiRoutesFrom()`, so the route sits in Callsheet's prefix, middleware and `callsheet.` name group, and is frozen by `route:cache`.
- `CallsheetServer::createContext()` sets `$this->tools = [...self::TOOLS, ...Keen::historyTools('callsheet')]`. The ArchTest's Keen boundary admits `CallsheetServer`.
- Resources and the erase/merge responses wrap the listed maps in `(object)`. Schemas already declare `object`.
- `tests/TestCase::setUp()` calls `Http::preventStrayRequests()`.

Departures: `architecture/configuration` says opt-in flags default to `false`; the history flags default to `true` (Keen's guide: on for signed-in surfaces; Callsheet's are behind `auth:api`). Logged in standards feedback.

## Out of scope

- Changes to Keen, Keystone or Cortex (their own specs). Cortex re-joins `require-dev` once it supports Keen 4, if wanted.
- Rewriting entries already in the log.
- Atrium UI changes (it reads maps as records already).

## Risks and open questions

- Keen 4 and Keystone 3.0.4 are unreleased; CI cannot resolve `composer.json` until they are tagged. Locally they are path repositories pinned with `options.versions`.
- Dropping Cortex from `require-dev` is pending owner review (K-2).
