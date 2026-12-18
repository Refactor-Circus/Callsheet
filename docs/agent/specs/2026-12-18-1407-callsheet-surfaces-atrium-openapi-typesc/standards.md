# Standards for Callsheet surfaces: Atrium, OpenAPI, TypeScript client

| Standard | File | Source | Why it applies |
| --- | --- | --- | --- |
| http/resources | vendor/refactor-circus/standards/standards/http/resources.md | refactor-circus/standards@dev-main | Stats fields go through `StatsResource`; OpenAPI components are the resources' own `schema()` |
| actions/actions-events | vendor/refactor-circus/standards/standards/actions/actions-events.md | refactor-circus/standards@dev-main | `ShowStatsAction` gains output; stays a read action with its event pair |
| testing/test-layers | vendor/refactor-circus/standards/standards/testing/test-layers.md | refactor-circus/standards@dev-main | Stats tested at the action; HTTP/MCP wiring only; packaging tests for the document and build |
| testing/arch-tests | vendor/refactor-circus/standards/standards/testing/arch-tests.md | refactor-circus/standards@dev-main | ArchTest keeps `src/` free of Atrium references |
| architecture/dependencies | vendor/refactor-circus/standards/standards/architecture/dependencies.md | refactor-circus/standards@dev-main | Atrium reached only through `extra.atrium` and a JS module |
