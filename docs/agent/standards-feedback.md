# Standards Feedback

Every time work has to break a standard, add a row. `/ring-master-discover-standards` reads this log, so changes to the shared standards are based on evidence.

| Date | Spec | Standard | Deviation | Why |
| --- | --- | --- | --- | --- |
| 2026-12-18 | 2026-12-18-1308-callsheet-v1-address-book | actions-events | Read actions (list, show, lookup, export) fire a starting/finished pair implementing Keystone `ReadActionEvent` | The spec lists them and Guardian/Dromedary already do it; Keen skips `ReadActionEvent`. The standard should say reads may fire marked pairs. |
| 2026-12-18 | 2026-12-18-1308-callsheet-v1-address-book | mcp / resources | Keyed maps in resources are plain arrays, so an empty map serialises as `[]` not `{}` | `Keystone\Testing\McpTools` schema check reports `(object)` values as "expected object, got stdClass". Keystone should accept `stdClass` for object types. **Closed 2026-12-18 by 2026-12-18-1803-keen-4-scoped-redaction-json-objects:** Keystone 3.0.4 judges the JSON form, so Callsheet answers keyed maps as `(object) $map` (`{}` when empty). |
| 2026-12-18 | 2026-12-18-1803-keen-4-scoped-redaction-json-objects | architecture/configuration | `callsheet.keen.history.routes` / `.mcp` default to `true`, not `false` | Keen 4's upgrade guide keeps history on by default for signed-in surfaces, and Callsheet's API and MCP server sit behind `auth:api`; the history was on under Keen 3. The standard could name surfaces that keep an existing behaviour as an exception to opt-in. |

