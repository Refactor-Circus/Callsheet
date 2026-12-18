# Release Notes

## [Unreleased](https://github.com/refactor-circus/callsheet/compare/v1.0.0...1.x)

- Stats: `contacts_by_scope`, `recent_contacts`, `addresses_needing_attention` and `attention_addresses` (API, MCP).
- `openapi.json`: the OpenAPI 3.1 document of the JSON API, exported from the workbench.
- `@refactor-circus/callsheet-client`: a typed openapi-fetch client generated from it (`client/`).
- Atrium module: contacts, addresses, import and export screens, three dashboard widgets and a contact search source, built into `dist/atrium` and declared in `extra.atrium`.

## [v1.0.0](https://github.com/refactor-circus/callsheet/releases/tag/v1.0.0) - 2026-12-18

Initial release.

- Contacts (people and organizations) in owner books, shared with scopes, with a self card per owner.
- International addresses: per-country validation, subdivisions with ISO 3166-2 codes, formatting and postal labels, readiness per purpose, fingerprints.
- Contact points: phones as E.164, normalised emails, URLs and handles, primaries, masking, recorded verification.
- Default addresses per purpose and holder, address resolution into versioned snapshots, on-file address providers.
- Bulk lookups, duplicate detection and merge, stats.
- Advisory address verification through a driver contract (null driver shipped).
- vCard 3.0/4.0 import, vCard 4.0 and jCard export, idempotent row import for Impex.
- Privacy: subject export, owner erasure, erasure by identifier, retention pruning, PII redaction in the audit log.
- JSON API and MCP server over every action; Keen history; Cortex configuration.
