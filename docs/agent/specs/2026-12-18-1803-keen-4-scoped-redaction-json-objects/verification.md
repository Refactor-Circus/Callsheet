# Verification: Keen 4, scoped redaction, JSON objects

Date: 2026-12-18 · Result: PASS

| Check | Result | Detail |
| --- | --- | --- |
| Criterion 1: Keen ^4.0, Keystone ^3.0.4, no Cortex | pass | `composer.json` `require` / `require-dev` / `repositories` |
| Criterion 2: no personal data in the log | pass | tests/Feature/KeenTest.php "records the address book without personal data" (create, update, merge, delete; names, organization, job title, street, postal code, recipient, phone, emails) |
| Criterion 3: scoped redaction, no `redact()` | pass | tests/Feature/KeenTest.php "redacts each model's own fields only, leaving other packages' fields of the same name"; `src/CallsheetServiceProvider.php` `registerAuditHooks()` calls `redactFor()` only |
| Criterion 4: values recorded under `pii: full` | pass | tests/Feature/KeenTest.php "records the values while audit.pii is full" |
| Criterion 5: history flags in config | pass | `config/callsheet.php` "Keen history" banner and `keen.history.{routes,mcp}` (`filter_var(env(...), FILTER_VALIDATE_BOOLEAN)`, default `true`); tests/Feature/ProviderTest.php "follows the suite config pattern" |
| Criterion 6: history route per flag | pass | tests/Feature/KeenTest.php "serves its history route in its own group while the flag is on" (route `/callsheet/history`, guest 401), "serves no history route while the flag is off" |
| Criterion 7: history tool per flag and audit, once | pass | tests/Feature/Mcp/McpTest.php "offers the history tool once, only while its flag is on and Callsheet audits"; "offers every tool, verify-address only with a driver" |
| Criterion 8: keyed maps as JSON objects | pass | tests/Feature/Http/AddressApiTest.php "answers empty keyed maps as JSON objects"; tests/Feature/Http/BookApiTest.php "answers empty stats counts as JSON objects"; tests/Feature/Mcp/McpTest.php "answers empty keyed maps as JSON objects that pass the output schema" (`McpTools::call()` checks every output schema); erase and merge wrap `erased` / `id_map` in `(object)` (tests/Feature/Http/InterchangeApiTest.php erase test, tests/Feature/Mcp/McpTest.php erase test still green) |
| Criterion 9: `[]` decision retired, artefacts current | pass | `docs/agent/standards-feedback.md` row closed; `workbench:openapi` output identical to `openapi.json` (no shape change, so the TS client is unchanged); tests/Feature/OpenApiTest.php green; `npm --prefix client run typecheck` exit 0; Atrium `pnpm typecheck` exit 0, `pnpm test` 10 files / 88 tests passed, `pnpm build` exit 0 with no diff in `dist/atrium` |
| Criterion 10: no stray HTTP | pass | `tests/TestCase.php` `prepareApplication()` calls `Http::preventStrayRequests()` in `setUp()` and after `rebootWith()`; full suite green with it |
| Criterion 11: docs | pass | `docs/privacy.md` "Data minimisation" (scoped, no "applies across the log"); `README.md` "Sources and history", routes table, MCP section; `config/callsheet.php` Audit and Keen history banners; `CHANGELOG.md` Unreleased |
| Tasks | pass | every box in tasks.md ticked |
| Full gate | pass | `composer test` exit 0: PHPStan 0 errors, Pint passed, type coverage 100.0 %, Pest 257 passed (1198 assertions) |
| Standards drift | pass | `vendor/bin/ringside check`: check passed |

## As built

- K-6 resolved: the seeded log (create, update, merge, delete) carries only ids, `contactId`, `existing`, `postalChanged` and `idMap` (ids) in context, so no `redactEverywhere()` rule was added.
- Tests gained `TestCase::rebootWith(array $config)`, which reloads the application (database included) with config set before the providers boot, for boot-time wiring (history route, audit hooks).
- Local install: `composer.local.json` (gitignored) points `refactor-circus/keen` at `../Keen--2026-12-18-1750-history-is-opt-in-per-package` (as 4.0.0) and `refactor-circus/keystone` at `../Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects` (as 3.0.4); `composer.local.lock` holds the bump. CI cannot resolve `composer.json` until Keen 4.0.0 and Keystone 3.0.4 are tagged.

## Failures

None.
