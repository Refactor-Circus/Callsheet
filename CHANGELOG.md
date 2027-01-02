# Release Notes

## [Unreleased](https://github.com/refactor-circus/callsheet/commits/main/compare/v0.1.1...HEAD)

### Added

- Keen's audit of Callsheet is behind the `callsheet.keen` feature, on by default: with Pennant the flag decides, without it `callsheet.audit.enabled` (`CALLSHEET_AUDIT_ENABLED`) does, as before.
- Every feature can be turned on and off with a [Laravel Pennant](https://laravel.com/docs/pennant) flag, `callsheet.{feature}`, starting at its config switch. Without Pennant the config switches decide, as before. See "Features" in the README.
- Every action fires a failed event, `...FailedActionEvent`, when it throws. The exception still reaches the caller.
- With Spotlight installed, the events in `callsheet.spotlight.events` are tracked for signed-in users, behind the `callsheet.spotlight` feature (`CALLSHEET_SPOTLIGHT_ENABLED`, on by default).

### Changed

- Requires `refactor-circus/keystone` and `refactor-circus/keen` `^4.1`.
- With Pennant installed, routes are always registered and answer 404 while their flag is off. Rebuild the route cache when upgrading. Without Pennant nothing changes.

## [v0.1.1](https://github.com/refactor-circus/callsheet/commits/main/compare/v0.1.0...v0.1.1) - 2026-12-30

Released as v0.1.1, a patch release with no change for consumers.

### Changed

- Development tooling: the agent workflow plugin and its shared standards package are no longer dev dependencies (`require-dev`, the Composer repositories and plugins, CI, `.gitignore` and the agent hooks), and `AGENTS.md` points only at the package's own standards in `docs/agent/`.
- The old agent spec records under `docs/agent/specs/` are removed; git history keeps them.

## [v0.1.0](https://github.com/refactor-circus/callsheet/commits/main/compare/main...v0.1.0) - 2026-12-21

Released as v0.1.0, the first release. `dev-main` is aliased to `0.1.x-dev`.

### Added

- Contacts (people and organizations) in owner books, shared with scopes, with a self card per owner.
- International addresses: per-country validation, subdivisions with ISO 3166-2 codes, formatting and postal labels, readiness per purpose, fingerprints.
- Contact points: phones as E.164, normalised emails, URLs and handles, primaries, masking, recorded verification.
- Default addresses per purpose and holder, address resolution into versioned snapshots, on-file address providers.
- Bulk lookups, duplicate detection and merge, stats.
- Advisory address verification through a driver contract (null driver shipped).
- vCard 3.0/4.0 import, vCard 4.0 and jCard export, idempotent row import for Impex.
- Privacy: subject export, owner erasure, erasure by identifier, retention pruning, PII redaction in the audit log.
- JSON API and MCP server over every action; Keen history; Cortex configuration.
- Stats: `contacts_by_scope`, `recent_contacts`, `addresses_needing_attention` and `attention_addresses` (API, MCP).
- `openapi.json`: the OpenAPI 3.1 document of the JSON API, exported from the workbench.
- `@refactor-circus/callsheet-client`: a typed openapi-fetch client generated from it (`client/`).
- Atrium module: contacts, addresses, import and export screens, three dashboard widgets and a contact search source, built into `dist/atrium` and declared in `extra.atrium`.
- Requires `refactor-circus/keen` `^4.0` and `refactor-circus/keystone` `^4.0`.
- History is Callsheet's own: `GET {prefix}/history` and `list-callsheet-history-tool` are served behind `callsheet.keen.history.routes` / `callsheet.keen.history.mcp` (on by default; `CALLSHEET_KEEN_HISTORY_ROUTES`, `CALLSHEET_KEEN_HISTORY_MCP`).
- Redaction is scoped: with `audit.pii: redact`, Callsheet's personal fields are redacted only in entries about its contacts, addresses and contact points, no longer in every package's entries. `CallsheetServiceProvider::REDACTED_FIELDS` is keyed by model class.
- Keyed maps answer a JSON object, `{}` when empty, on HTTP and MCP (`errors`, `readiness`, `fields`, `labels`, the stats counts, `erased`, `id_map`), no longer `[]`.
