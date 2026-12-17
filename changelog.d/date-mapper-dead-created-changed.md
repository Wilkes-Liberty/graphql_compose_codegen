---
section: Changed
---
Drop unreachable `created` and `changed` field types from DateMapper. Those are node/paragraph base field names that SchemaInspector hard-skips; datetime, timestamp, and smartdate remain. Unit tests cover scalar `string` vs `SmartDate` and multi-value `[]`.

MCP schema tools declare bundle and field selectors as `ListInputDefinition`. Tool API 1.0.0-rc1 removed `InputDefinition`'s `multiple` argument, so the previous declarations stopped plugin discovery on the Drupal 11 ceiling. Selectors stay lists of strings.
