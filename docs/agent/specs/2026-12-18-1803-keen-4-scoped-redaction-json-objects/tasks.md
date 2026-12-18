# Tasks: Keen 4, scoped redaction, JSON objects

## Group 1: Keen 4 adoption (redaction and history)
depends on: none
files: composer.json, src/CallsheetServiceProvider.php, src/Mcp/CallsheetServer.php, config/callsheet.php, tests/Feature/KeenTest.php, tests/Feature/Mcp/McpTest.php, tests/Feature/OpenApiTest.php, tests/ArchTest.php, tests/TestCase.php, docs/privacy.md, README.md, docs/agent/standards-feedback.md
criteria: 1, 2, 3, 4, 5, 6, 7, 10, 11

- [ ] 1.1 Write tests: scoped redactedFor per model and none for another package's model; values recorded under `pii: full`; merge leaves no personal data; history route present/absent/strict per flag and guest 401; history tool offered per flag and audit, once across two contexts
- [ ] 1.2 Bump composer constraints, drop Cortex; `redactFor()` per model; history flags in config; `historyRoutes()` in the provider; `historyTools()` in `createContext()`; ArchTest boundary; `Http::preventStrayRequests()`; docs
- [ ] 1.3 Run composer test:unit; all green

## Group 2: Keyed maps as JSON objects
depends on: 1
files: src/Domains/Address/Resources/AddressCheckResource.php, src/Domains/Address/Resources/AddressFormatResource.php, src/Domains/Book/Resources/StatsResource.php, src/Domains/Privacy/Http/Requests/EraseContactsMatchingRequest.php, src/Domains/Privacy/Mcp/Requests/EraseContactsMatchingMcpRequest.php, src/Domains/Book/Http/Requests/MergeContactsRequest.php, src/Domains/Book/Mcp/Requests/MergeContactsMcpRequest.php, tests/Feature/Http/*, tests/Feature/Mcp/McpTest.php, docs/agent/standards-feedback.md, openapi.json, client/*, dist/atrium/*
criteria: 8, 9

- [ ] 2.1 Write tests: empty maps answer `{}` over HTTP and MCP (check-address errors, stats counts, erase erased), and MCP outputs pass their schemas
- [ ] 2.2 Wrap the maps in `(object)`; close the standards-feedback row; regenerate openapi.json, the TS client and the Atrium build if they change
- [ ] 2.3 Run composer test:unit and the Atrium checks; all green
