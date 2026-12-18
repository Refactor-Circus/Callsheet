# Tasks: Callsheet v1 address book

## Group 1: Foundation
depends on: none
files: config/callsheet.php, lang/en/*.php, database/migrations/*, src/CallsheetServiceProvider.php, src/Callsheet.php, src/Facades/Callsheet.php, src/Exceptions/*, src/Support/*, src/Domains/DomainServiceProvider.php, src/Domains/*/{Models,Events/*Event (lifecycle),Policies,Contracts,Concerns,Enums}/*, src/Domains/*/*ServiceProvider.php, src/Testing/FakeAddressVerifier.php, tests/TestCase.php, tests/Pest.php, tests/Fixtures/*, tests/Unit/AddressFingerprintTest.php, tests/Feature/ProviderTest.php, tests/Feature/ModelsTest.php
criteria: 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 39, 40, 41, 42, 44

- [x] 1.1 Write tests: fingerprint digests (incl. non-Latin), config shape, publish tags, lifecycle events per hook, self card uniqueness, language override
- [x] 1.2 Implement config, language lines, Tables, Morphs, Visibility, policies, abilities, exceptions
- [x] 1.3 Implement the three migrations and the four models with lifecycle events
- [x] 1.4 Implement contracts with default bindings and the library adapters (CountryData, AddressFormatter, PhoneNumbers)
- [x] 1.5 Run composer test:unit; all green

## Group 2: Contact and Book actions
depends on: 1
files: src/Domains/Contact/{Actions,Data,Events,Resources}/*, src/Domains/Book/{Actions,Data,Events,Resources,Services}/*, tests/Feature/ContactActionsTest.php, tests/Feature/BookActionsTest.php, tests/Unit/DuplicateScoringTest.php
criteria: 11, 12, 15, 16, 17, 18, 26

- [x] 2.1 Write tests for create (duplicates suggested), update, delete (defaults cleared), copy, self card, defaults, resolve, lookup, duplicates (never across books) and merge (id map)
- [x] 2.2 Implement the actions, Data and event pairs
- [x] 2.3 Run composer test:unit; all green

## Group 3: Address actions and services
depends on: 1
files: src/Domains/Address/{Actions,Data,Events,Resources,Services,Rules,Jobs}/*, tests/Feature/AddressActionsTest.php, tests/Unit/ReadinessTest.php, tests/Unit/FormattingTest.php, tests/Feature/ContractsTest.php
criteria: 7, 13, 14, 19, 21, 25, 42

- [x] 3.1 Write tests: tenant isolation, idempotent create, in-place update and collision, readiness (US, GB, JP, HK), formatting (US, DE, JP local/Latin, GB), verification modes and a throwing driver, stub CountryData
- [x] 3.2 Implement validation, readiness, formatting, fingerprinting and verification
- [x] 3.3 Run composer test:unit; all green

## Group 4: Contact point actions
depends on: 1
files: src/Domains/ContactPoint/{Actions,Data,Events,Resources,Services}/*, tests/Feature/ContactPointActionsTest.php, tests/Unit/ContactPointNormalisationTest.php, tests/Unit/MaskingTest.php
criteria: 20, 22, 38

- [x] 4.1 Write tests: phone parse regions and refusal, email local-part preservation and IDNA, url, handle, duplicate add unions purposes, one primary per purpose, verification recorded and cleared on change, masking
- [x] 4.2 Implement normalisation, masking and the actions
- [x] 4.3 Run composer test:unit; all green

## Group 5: Interchange and Privacy
depends on: 2, 3, 4
files: src/Domains/Interchange/*, src/Domains/Privacy/*, src/Support/VCard/*, tests/Feature/InterchangeActionsTest.php, tests/Feature/PrivacyActionsTest.php
criteria: 23, 24, 27, 48

- [ ] 5.1 Write tests: idempotent import (query count), lenient import, Impex-style array input, vCard round trip, limits, subject export, erasure, prune
- [ ] 5.2 Implement import, vCard/jCard, privacy actions and commands
- [ ] 5.3 Run composer test:unit; all green

## Group 6: JSON API
depends on: 2, 3, 4, 5
files: src/Domains/*/Http/*, src/Domains/*/routes.php, src/Http/*, tests/Feature/Http/*
criteria: 28, 29, 30, 31, 32, 33, 34

- [ ] 6.1 Write HTTP tests: status codes, validation keys, 401/403/404, ordering, meta.on_file, lookup rows, countries, check/verify, vCard media types
- [ ] 6.2 Implement requests, controllers and routes
- [ ] 6.3 Run composer test:unit; all green

## Group 7: MCP server
depends on: 6
files: src/Mcp/*, src/Domains/*/Mcp/*, tests/Feature/Mcp/*
criteria: 36, 37, 38

- [ ] 7.1 Write MCP tests: wiring, output schemas, masking, erase never echoes the identifier, parity
- [ ] 7.2 Implement the server, tools and MCP requests
- [ ] 7.3 Run composer test:unit; all green

## Group 8: Keen, Cortex and docs
depends on: 7
files: src/CallsheetServiceProvider.php, tests/Feature/KeenTest.php, README.md, CHANGELOG.md, AGENTS.md, docs/*.md, resources/boost/skills/callsheet-development/SKILL.md
criteria: 43, 45, 46, 47, 49, 51

- [ ] 8.1 Write the Keen redaction and history tests
- [ ] 8.2 Register Keen hooks; write README, docs, Boost skill and CHANGELOG
- [ ] 8.3 Run composer test:unit; all green

## Group 9: Architecture and the gate
depends on: 8
files: tests/ArchTest.php
criteria: 52, 53, 54

- [ ] 9.1 Write the arch rules (dependencies, adapter confinement, naming, handle() protected, policies, lifecycle classes, parity, verification writer)
- [ ] 9.2 Run composer test; all green
