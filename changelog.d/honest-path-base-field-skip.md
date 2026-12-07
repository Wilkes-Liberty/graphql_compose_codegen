---
section: Changed
---
`path` is skipped only when listed in `base_type_fields`, not as a hard-coded inspector skip. Install default still lists it, so Article/Page output is unchanged. Removing it from Configuration → Development → GraphQL Compose Codegen now includes a stored `path` field in inspect/generate. Drupal's computed Path module field stays skipped as computed.
