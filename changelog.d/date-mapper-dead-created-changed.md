---
section: Changed
---
Drop unreachable `created` and `changed` field types from DateMapper. Those are node/paragraph base field names that SchemaInspector hard-skips; datetime, timestamp, and smartdate remain. Unit tests cover scalar `string` vs `SmartDate` and multi-value `[]`.
