# Changelog

All notable changes to this project will be documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.0.0/).
This project uses Drupal-style version tags (`1.0.0`, `1.0.1`, etc.).

---

## [Unreleased]

## [2.0.4] - 2026-12-29

### Changed
- Removed duplicate checks from GitHub Actions. Drupal.org runs the shared Drupal checks.
- Drop the deprecated `drush.services.yml` registrar. `CodegenCommands` now uses Drush's AutowireTrait so Drush 13 discovers and instantiates the command class from `src/Drush/Commands/` without a YAML definition. Command names, options, and output are unchanged.
- The optional MCP submodule supports MCP Sentinel 2.22 or later and 3.x
  (`>=2.22.0, <4.0.0`), and CI tests both. The tools
  are unchanged. CI installs
  `drupal/core` in place of `drupal/core-recommended`, which pins a
  `masterminds/html5` version that Composer blocks over security advisories.

### Fixed
- Use standard notice logging for successful generation and validation in Drush 13.

## [2.0.3] - 2026-12-22

### Changed
- Release packages no longer include `CONTRIBUTING.md`. Tests in every
  submodule stay excluded through one recursive rule.

## [2.0.2] - 2026-12-21

### Docs
- Drop leftover estate/NodePlatform editor notes. Generated output and runtime behavior are unchanged.

### Tests
- Drop leftover PHPUnit 9 `@group` and `@runTestsInSeparateProcesses` docblock tags from test classes that already use PHPUnit 11 `#[Group]` / `#[RunTestsInSeparateProcesses]` attributes. Suite membership and process isolation are unchanged.

## [2.0.1] - 2026-12-18

### Docs
- Drop leftover 2.0.0 compatibility comments. Generated output and runtime behavior are unchanged.

## [2.0.0] - 2026-12-17

### Changed
- Drop unreachable `created` and `changed` field types from DateMapper. Those are node/paragraph base field names that SchemaInspector hard-skips; datetime, timestamp, and smartdate remain. Unit tests cover scalar `string` vs `SmartDate` and multi-value `[]`.

  MCP schema tools declare bundle and field selectors as `ListInputDefinition`. Tool API 1.0.0-rc1 removed `InputDefinition`'s `multiple` argument, so the previous declarations stopped plugin discovery on the Drupal 11 ceiling. Selectors stay lists of strings.
- Drop Drush 12 from the support claim. Drupal 11 needs Drush 13; Drush 12's published core constraint is Drupal 10 only, so `^12 || ^13` could never resolve 12 against the 11.4 floor. Composer and README now require Drush 13.
- Drop Drupal 10.6 and 11.3 from the support claim. Drupal 10 is end-of-life ([PSA-2026-12-11](https://www.drupal.org/psa-2026-12-11)) and 11.3 lost security support when 11.5.0 shipped. Floor is Drupal 11.4 / PHP 8.3; the `^11` ceiling still resolves 11.5. Procedural `LegacyHook` / `hook_requirements` bridges and PHPUnit 9.6 `@covers` docblocks went with those legs. GitHub PHPUnit now runs 11.4 and 11 only.

### Tests
- GitHub and GitLab extra deps no longer pin `drupal/webform` as `^6.3@RC`. Webform 6.3.0 has been stable since 2026-07-07, so CI matches `require-dev` and still resolves 6.3.x under `prefer-stable`. Kernel tests that create a `text_with_summary` body field enable core's `text_with_summary` module on Drupal 11.5+, where that field type's config schema left the Text module.

## [1.7.4] - 2026-12-10

### Dependencies
- `require-dev` no longer pins `drupal/webform` as `^6.3@RC`. Webform 6.3.0 has been stable since 2026-07-07, so Composer resolves the same 6.3.x line under `prefer-stable`.

### Tests
- GitHub PHPUnit now fails the job below 75 collected tests (was 30), so a dropped Kernel directory cannot go green. CONTRIBUTING documents the GitHub Actions gate, the MCP test path, and that phpcs uses `phpcs.xml.dist` with coder installed separately. GitLab extra deps no longer pin `graphql_compose` to `^2.1`; Composer already installs the declared `^2.1 || ^3.0` range.

## [1.7.3] - 2026-12-07

### Changed
- `path` is skipped only when listed in `base_type_fields`, not as a hard-coded inspector skip. Install default still lists it, so Article/Page output is unchanged. Removing it from Configuration → Development → GraphQL Compose Codegen now includes a stored `path` field in inspect/generate. Drupal's computed Path module field stays skipped as computed.

### Tests
- GitHub PHPUnit no longer pins `twig/twig` below 3.30. Drupal core shipped the escape-filter fix, so the matrix now resolves Twig 3.30+ the way GitLab CI already did.

## [1.7.2] - 2026-11-04

### Fixed
- `gqcc:generate` no longer replaces `graphql_compose_codegen.last_snapshot` when a mkdir or write fails. `gqcc:diff` and the MCP diff tool keep the last successful baseline.
- The settings form now rejects PathGuard-illegal `output_dir` values (`..`, `/etc`, `/`, paths outside the project) at save time. An empty directory remains valid (stdout / `--output-dir`).

## [1.7.1] - 2026-10-29

### Changed
- Generated fragment banners, `gqcc:inspect` usage, and README examples
  use generic Article/Page and NodeUnion wording instead of the estate
  `NodePlatform` and `platform,service` copy. The MCP README drops the
  shipped #3623734 ticket line. The main README heading is now
  "Deferred ideas".
- Use independent changelog fragments for pull requests and the shared validator for lossless release preparation.

### Fixed
- `gqcc:validate` exits non-zero when leftover files remain under
  `generated/`. Extra paths use the same lexical relative keys as
  missing and stale, so a symlink `generated/` directory no longer
  reports every expected file as extra. Kernel tests cover leftover,
  missing, stale, and symlink cases.
- `gqcc:generate` prints a written/skipped/failed summary instead of an unconditional success banner, and exits non-zero when a mkdir or write fails. A skip-only run without `--overwrite` no longer claims the scaffold was written.

## [1.7.0] — 2026-10-23

### Changed

- Inspector and generator internals with no out-of-class callers are
  now private: `SchemaInspector::mapFieldType()`,
  `getComponentNameForParagraph()`, `SKIP_BASE_FIELDS`,
  `SKIP_PARAGRAPH_BASE_FIELDS`, and `TypeScriptGenerator::FILE_BANNER`.
  Field-type mapping remains the `#[FieldTypeMapper]` plugin API.
  `FieldTypeMapperManager` is `final`. Integrators who called those
  surfaces must use `getComponentName()` and `#[FieldTypeMapper]`
  instead.
- The settings form forwards `config.factory` and `config.typed` to
  `ConfigFormBase::__construct()`, matching the Drupal 10.2+ / 11
  contract. The `configure:` form is now covered by a kernel test
  that instantiates it through the class resolver and submits it.

## [1.6.4] — 2026-10-19

### Changed

- Schema preview applies the response-size cap to the outbound
  result only. `diff` can return `has_snapshot` and `changes` when
  generated artefacts exceed the cap; `preview` still rejects that
  payload.

### Fixed

- Paragraph component stubs use the bundle admin label from
  `typeEntries()` instead of `ucwords()` on the machine name. The
  `p_faq_group` fixture (label "FAQ Group") now emits "FAQ Group"
  rather than "P Faq Group". Types, fragments, and renderer cases
  already used the admin label.

## [1.6.3] — 2026-10-15

### Changed

- TypeScript generation drops an empty-paragraph comment path that
  `buildArtefacts()` never reached. Output for a site with bundles is
  unchanged. The MCP submodule's package label is GraphQL Compose.
- GitHub phpcs uses `phpcs.xml.dist`. The always-green composer-audit
  workflow and unused PHPStan baseline entries are removed.

## [1.6.2] — 2026-10-02

### Fixed

- Drupal.org GitLab CI no longer fails every push: the project cspell
  dictionary lists the module's unknown words, and previous-major composer
  is off because that lane's PHP 8.1 cannot install `mcp_sentinel` or `tool`.
  Current-major phpunit and phpstan are unchanged. Drupal 10.6 stays covered
  by GitHub Actions on PHP 8.3.
- The Sentinel-permission kernel test keeps the governed account. Runtime
  behavior is unchanged.

## [1.6.1] — 2026-10-01

### Fixed

- The optional Codegen MCP tools no longer pass `permission` to the Tool
  attribute. That argument exists only in Tool API 1.0.0-beta11 and later;
  on beta9 and beta10 it broke plugin discovery for every Tool on the site.
  Access is unchanged: it was already enforced in code
  ("access mcp sentinel context" and "administer graphql_compose_codegen").
- The MCP submodule now declares Tool API 1.0.0-beta9 or later. It uses
  `OutputDefinition`, which beta8 does not have, so the earlier beta8 floor was
  never installable in practice. CI floor legs pin beta9.
  ([#3627533](https://www.drupal.org/project/graphql_compose_codegen/issues/3627533))

## [1.6.0] — 2026-10-01

### Changed

- `TypeScriptGenerator::buildArtefacts()` computes `typeEntries()` once per
  spec and reuses that map for types, fragments, renderer cases, and stubs.
- `hook_help` links the settings form via
  `Url::fromRoute('graphql_compose_codegen.settings_form')`.
- `PathGuard::lexicalNormalise()` no longer handles `..` segments (already
  rejected by `validate()`). Drop the orphan `.gitignore` `/docs/superpowers/`
  entry.
- Optional Codegen MCP tools declare typed outputs and plugin permissions.
  Kernel coverage now includes authorized reads, anonymous and wrong-scope
  refusal, malformed and oversized selectors, disabled integration,
  generator-identical artefacts, and unchanged files/snapshots.
  ([#3623734](https://www.drupal.org/project/graphql_compose_codegen/issues/3623734))

## [1.5.0] — 2026-09-30

### Changed

- SchemaInspector public API is parameterized by entity type
  (`getBundlesFor`, `getTypeName`, `getFieldsFor`). The node/paragraph
  twin wrappers are removed. TypeScriptGenerator looks those up through
  the spec instead of switching on `'paragraph'`.

## [1.4.3] — 2026-09-29

### Changed

- PHPCS and PHPStan path coverage widened; drop unused tests bootstrap and
  redundant module/Drush comment noise. Lint-only; runtime behavior unchanged.

## [1.4.2] — 2026-09-28

### Changed

- CI requires Twig below 3.30 on the PHPUnit legs and pins the MCP Sentinel
  CI constraint to ^2.22.
- Drush usage examples and the README show an absolute `--output-dir` path.

## [1.4.1] — 2026-09-19

### Fixed

- Uninstall deletes leftover `graphql_compose_codegen.last_snapshot` state
  so `gqcc:diff` cannot inherit hashes from a previous enablement.
- Schema inspect, diff, and preview tools no longer refuse every request
  on MCP Sentinel 2.22.1, which removed `checkResponseSizeCap()`. The tools
  now apply the profile response-size cap through the exfiltration guard.

## [1.4.0] — 2026-09-18

### Changed

- `TypeScriptGenerator` public API is `buildArtefacts()` only. The per-artefact
  wrappers (`generateTypeDefinitions`, `generateFragments`,
  `generateRendererCases`, `generateComponentStub`, and the paragraph twins)
  are removed. Generate, diff, validate, and preview already used the single
  pipeline.

## [1.3.0] — 2026-09-16

### Added

- Optional Codegen MCP submodule with governed Tool API inspection, snapshot
  comparison, and read-only scaffold previews. Calls share the existing
  generator, enforce finite schema and response limits, and recheck access on
  direct execution. ([#3623814](https://www.drupal.org/project/graphql_compose_codegen/issues/3623814))

## [1.2.1] — 2026-09-16

### Fixed

- `gqcc:generate` snapshots hashes of files that actually landed on disk,
  so a no-op write (existing files, `--overwrite` off) cannot make
  `gqcc:diff` go green against stale scaffold.

## [1.2.0] — 2026-09-15

### Changed

- Node and paragraph scaffolding now share one artefact pipeline in
  `TypeScriptGenerator` and `SchemaInspector`. Paragraph response-key
  aliasing and one-level nesting remain the only special case.
- Node bundles and fields now honor graphql_compose `entity_config` /
  `field_config` enablement the same way paragraphs already did
  (`enabled` + `query_load_enabled`). Sites without graphql_compose
  config still list every bundle and field.
- Install defaults for `base_type_fields` are the generic `title` /
  `path` / `body` list (plus `NodeCommonFields`) so a fresh Article/Page
  site no longer trips the Status Report stale-field warning.
- Maintainer author homepage now points at the drupal.org profile.

## [1.1.2] — 2026-08-31

### Changed

- Prepared the module's hooks, runtime requirements, and PHPUnit metadata for
  APIs used by Drupal 12 while retaining the Drupal 10.6 compatibility bridges.
  The declared core support range remains `^10.6 || ^11.3` until Drupal 12 can
  be installed and exercised with the module's dependency chain (issue
  [#3598735](https://www.drupal.org/project/graphql_compose_codegen/issues/3598735)).

## [1.1.1] — 2026-08-25

### Changed

- CI now runs against the declared Drupal 10.6 and 11.3 support floors as well
  as the current Drupal 11 release. Each job asserts the resolved core version
  and collected test count.
- The attribution check now calls the public `Wilkes-Liberty/shared-ci@v1`
  workflow. Concurrent deliveries queue instead of cancelling required checks.
- The changelog gate is self-contained and opt-in through the `changelog` label.
  Dependabot pull requests are exempt, and the deprecated autoupdate workflow
  has been removed.

### Fixed

- The public GitHub mirror no longer calls private reusable workflows for
  Dependabot auto-merge or changelog handling. Dependabot patch and minor
  updates retain auto-merge; major updates remain manual (issue
  [#3614589](https://www.drupal.org/project/graphql_compose_codegen/issues/3614589)).
- Composer network-fetching steps retry transient failures with bounded
  backoff while preserving final dependency-resolution failures.
- PHPStan handles PHPUnit 9's missing attribute namespace on the Drupal 10.6
  job without failing the current-core job on an unmatched compatibility
  ignore.

## [1.1.0] — 2026-07-25

### Added

- `gqcc:inspect` now lists paragraph bundles alongside node bundles, in the
  same visual style, with GraphQL/TypeScript names, aliased response keys,
  and a nested-only marker for bundles that render inside their parents
  (issue [#3613218](https://www.drupal.org/project/graphql_compose_codegen/issues/3613218)).
- New paragraph artefact: `paragraphs/paragraph-renderer-cases.generated.tsx`
  — switch-case stubs for a `ParagraphRenderer` component (switch on
  `__typename`, `data` prop, `default: return null`). Paragraph bundles now
  get the same four artefact types as node bundles.
- Response-key collision handling: when two paragraph bundles select the same
  field name with incompatible shapes (e.g. required vs optional sub-fields —
  `String!` vs `String`), GraphQL forbids merging the shared response key
  across the union, so the generator aliases the later bundle's field
  (`tabItems: items`) and keeps the TypeScript property name aligned with
  the alias. Aliases are computed across all enabled bundles, so `--bundles`
  subset runs emit the same names as a full run.
- Nested paragraph references (`entity_reference_revisions` targeting
  paragraphs) now emit nested inline fragments for the allowed target
  bundles (`handler_settings.target_bundles`), one level deep, and
  bundle-specific TypeScript types (`DrupalParagraphPFaqItem[]` instead of
  the whole `DrupalParagraph` union). Previously the fragment emitted a
  self-referential `${PARAGRAPH_FRAGMENTS}` placeholder inside the
  `PARAGRAPH_FRAGMENTS` literal itself.
- graphql_compose awareness: paragraph bundles are filtered by
  `entity_config` (`enabled` + `query_load_enabled`) and paragraph fields by
  `field_config` enablement, supporting both the 2.x config name
  (`graphql_compose.settings`) and 3.x per-server names
  (`graphql_compose.settings.<server_id>`). Without any graphql_compose
  config the previous list-everything behaviour is kept.
- `paragraph_bundles` key in the pre/post-generate hook `$context`.
- WebformMapper: the contrib `webform` field type now maps to a
  `DrupalWebform` TypeScript type with the full graphql_compose_webform
  selection (`id label description elements { … options { id value } }`)
  instead of `unknown` with a TODO selector. The `DrupalWebform` helper
  types are appended to the types artefact when a webform field is present
  (issue [#3613232](https://www.drupal.org/project/graphql_compose_codegen/issues/3613232)).

### Changed

- `--bundles` now filters paragraph bundles too, for `gqcc:generate`,
  `gqcc:diff`, `gqcc:validate`, and `gqcc:inspect`. A paragraph-only
  `--bundles` run no longer aborts with "No matching node bundles found"
  (and no longer emits empty node artefacts over real ones).
- Paragraph component stubs use the `data` prop and `<Bundle>Paragraph`
  naming (`FaqGroupParagraph.generated.tsx`), matching ParagraphRenderer
  conventions; previously they used a `node` prop and `ParagraphPFaqGroup`
  naming.
- Generated fields are emitted in machine-name order so output is
  deterministic across environments (field-definition order is not).
- The schema-change log notices now emit a working command for paragraph
  bundles (`--bundles=<bundle> --overwrite`) and name the correct renderer
  (ParagraphRenderer) on paragraph bundle deletion.

### Fixed

- PathGuard now rejects the macOS `/private` variants of the dangerous
  filesystem roots. On macOS, `/etc`, `/tmp` and `/var` are symlinks into
  `/private`, so `realpath('/etc')` resolves to `/private/etc` and slipped
  past the `--output-dir` dangerous-root check on Mac hosts (issue
  [#3613237](https://www.drupal.org/project/graphql_compose_codegen/issues/3613237)).

### Tests

- Kernel fixture reproducing the response-key merge trap (optional
  `p_faq_item` vs required `p_tab_item` title/body under a shared `items`
  field) plus coverage for nesting, artefact-set composition, filtering, and
  graphql_compose config handling. `drupal/paragraphs` added to require-dev
  and both CI pipelines; the GitHub Actions collected-test floor raised from
  20 to 30.
- Kernel coverage for the schema-change log notices: the suggested command
  in each notice (bundle create, bundle delete, field insert) is asserted
  verbatim, so a tip that would silently generate nothing fails the suite.

## [1.0.0] — 2026-07-23

### Added

- GitHub Actions `tests.yml`: a PHPUnit matrix that runs the Unit and Kernel
  suites against each declared core floor (10.6, 11.3) plus the 11 ceiling.
  Each leg asserts the resolved core version and a collected-test-count floor,
  so a support claim is exercised rather than merely declared.

### Changed

- Narrowed `core_version_requirement` to `^10.6 || ^11.3` (was `^10.2 || ^11`),
  dropping Drupal branches that are end-of-life upstream. The remaining claim is
  now tested in CI on every supported floor.

### Fixed

- The runtime requirements report (Status report) now runs on Drupal 10.x. It
  used the OOP `hook_runtime_requirements()` / `#[Hook]` form, which exists only
  on Drupal 11.1/11.2+, so its checks silently never ran on the 10.6 floor; it
  now uses the portable procedural `hook_requirements()`.

### Documentation

- README install command and Requirements updated for the stable release:
  `composer require drupal/graphql_compose_codegen`, on Drupal 10.6 or 11.3+.

## [1.0.0-rc1] — 2026-07-21

### Added

- Compatible with `graphql_compose` 3.x (GraphQL 5 / webonyx 15): the composer constraint
  is `^2.1 || ^3.0`, so the module installs and generates against both the 2.x and 3.x lines.
- `gqcc:inspect` Drush command — enumerate node bundles and their extra
  (non-base-type) fields with GraphQL names, TypeScript types, cardinality,
  and required status.
- `gqcc:generate` Drush command — scaffold four artefact types per run:
  - `types.generated.d.ts` — TypeScript type definitions
  - `fragments.generated.ts` — GraphQL inline fragments
  - `node-renderer-cases.generated.tsx` — NodeRenderer switch-case stubs
  - `components/{Name}.generated.tsx` — one React component stub per bundle
- `gqcc:diff` Drush command — compare current schema against last generation snapshot.
- `gqcc:validate` Drush command — verify scaffold files on disk are in sync with the live schema.
- Settings form at `/admin/config/development/graphql-compose-codegen`.
- `hook_help` page at `/admin/help/graphql_compose_codegen`.
- `hook_requirements` checks at `/admin/reports/status` (bundles exposed, stale base fields).
- Schema-change hooks for node and paragraph bundles/fields, with actionable log notices.
- Full paragraph bundle introspection (TypeScript types, GQL fragments, component stubs).
- Attribute-based plugin system for custom Drupal-type → TypeScript-type mappers.
- `hook_graphql_compose_codegen_pre_generate` / `_post_generate` for extensibility.
- `--dry-run`, `--allow-external`, idempotency (skip write when content unchanged), output-dir safety guard.
- Drush 12+ attribute-style commands with `AutowireTrait`.
- PHPUnit Unit + Kernel test suites.
- PHPStan and phpcs configurations.
- CI: Slack release notification (`.github/workflows/release-notify.yml`) — posts to the
  maintainers' release channel on release tags; no-ops without the `SLACK_WEBHOOK_RELEASES` secret.
- CI: Dependabot patch/minor PRs now auto-merge once checks pass (majors still
  reviewed), via the org reusable workflow
  (`.github/workflows/dependabot-automerge.yml` calls the shared
  `dependabot-automerge.yml` in `Wilkes-Liberty/.github`).
- Org governance baseline: changelog-check and changelog-autoupdate GitHub
  Actions callers, Dependabot config (composer + github-actions, weekly), and a
  non-blocking `composer audit` workflow for PHP dependency security scanning.

### Changed

- Development branch is now `1.x`, not `1.0.x`. A `1.x` branch ships every 1.y release from
  one line; `1.0.x` is patch-only for the 1.0 series. Track dev with
  `composer require 'drupal/graphql_compose_codegen:1.x-dev'`. Standardizes the branch model
  across the W&L drupal.org modules.

### Fixed

- Replaced `hook_field_storage_config_insert/delete` with `hook_field_config_insert/delete`
  so the bundle name is available when the field is attached (previously logged `[]`).
- README no longer claims an admin UI that didn't exist — the settings form now ships in this release.
