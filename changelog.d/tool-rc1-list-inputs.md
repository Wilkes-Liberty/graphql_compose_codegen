---
section: Fixed
---
MCP schema tools declare bundle and field selectors as `ListInputDefinition`. Tool API 1.0.0-rc1 removed `InputDefinition`'s `multiple` argument, so the previous `multiple: TRUE` declarations stopped plugin discovery on the Drupal 11 ceiling. The named arguments used here exist from Tool 1.0.0-beta9 through 1.0.0-rc1, and the selectors stay lists of strings.
