# References

| Location | Relevance | Pattern to borrow |
| --- | --- | --- |
| `../Keen--2026-12-18-1750-history-is-opt-in-per-package/UPGRADE.md` "Upgrading to 4.0 from 3.x" | The API this spec adopts | Config flags with `filter_var(env(...), FILTER_VALIDATE_BOOLEAN)`; `Keen::historyRoutes()` in the package's API group; `$this->tools = [...self::TOOLS, ...Keen::historyTools()]` in `createContext()`; `redactFor()` per model |
| `../Keen--2026-12-18-1750-history-is-opt-in-per-package/src/Keen.php` | `servesHistory()` reads `{key}.keen.history.{surface}` strictly | Only the boolean `true` serves |
| `../Keystone--2026-12-18-1414-mcp-schemas-accept-json-objects/README.md` "Keyed maps" | MCP schema checks accept JSON objects | `(object) $map` for maps that may be empty |
| `src/CallsheetServiceProvider.php` | Existing audit hooks and history rule | Keep labels and the history rule; swap the redaction |
| `tests/Feature/KeenTest.php` | Proves no personal data reaches the log | Extend with scoping and history flag tests |
