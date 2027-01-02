# Contributing to GraphQL Compose Codegen

Thanks for your interest. This module is maintained by a single developer
([Jeremy Cerda](https://www.drupal.org/u/jmcerda)), so response times will vary. Bug reports, feature requests,
test coverage, and new field-type mapper plugins are all welcome.

Development and pull requests use
[GitHub](https://github.com/Wilkes-Liberty/graphql_compose_codegen).
[Drupal.org](https://www.drupal.org/project/graphql_compose_codegen)
hosts the issue queue, distribution mirror and releases.

---

## Filing issues

All bugs, feature requests, and support questions live in the drupal.org
issue queue:

**<https://www.drupal.org/project/issues/graphql_compose_codegen>**

Before filing a new issue:

- Search the queue (open + closed) for duplicates.
- Pick the right issue type: **Bug report**, **Feature request**, **Task**, or
  **Support request**.
- Select the affected release. For an unreleased change, include the
  branch and commit ID in the report.
- For bugs, provide a minimal reproduction: the relevant `graphql_compose`
  schema configuration, the bundle / field setup, the command you ran, and
  the full output (or the diff between expected and actual output).

---

## Pull requests

1. Find or file the Drupal.org issue for module behavior. Use GitHub issues
   for GitHub workflow problems.
2. Create a topic branch from `2.x` in your fork.
3. Run the checks below and open a pull request against `2.x` on GitHub.
   Include the issue number, what changed and how you tested it.
4. Update the Drupal.org issue with the results of the review.

The old `1.x` tip already includes 2.x code. Confirm the intended base with
a maintainer before starting a backport.

---

## Coding standards

The project follows Drupal core coding standards (`Drupal` + `DrupalPractice`)
plus a small set of project conventions you'll see throughout the codebase.

### Required style

- **`declare(strict_types=1);`** on its own line, immediately after the file
  `@file` docblock, with blank lines above and below.
- **Type hints on everything new.** Parameter types, return types, no
  `mixed`, no `stdClass`. Prefer interfaces over concrete classes in
  signatures.
- **`final` classes by default.** Plugin classes and services are `final`
  unless there's an explicit reason to allow subclassing.
- **Attribute-based hooks.** New hook implementations live in a class under
  `src/Hook/` and use `#[Hook('hook_name')]`. Function-style
  `mymodule_hook_name()` is only acceptable for legacy hooks not yet ported
  in core.
- **2-space indent, no tabs, 80-character soft line limit.**

### Running phpcs

From the module root. `phpcs.xml.dist` is the source of truth (`Drupal` +
`DrupalPractice`, the file list, and the `yml` extension). Passing
`--standard=Drupal,DrupalPractice` and a path list skips that config.

Drupal.org GitLab CI runs phpcs against that file as part of the shared
Drupal checks. GitHub Actions does not; it adds Tool API compatibility
and minimum test counts. See Verification across hosts.

Coder is not in `require-dev`. `./vendor/bin/phpcs` only exists after you
install it locally (`composer require --dev drupal/coder`). Then:

```bash
./vendor/bin/phpcs --standard=phpcs.xml.dist
```

Auto-fix what's auto-fixable:

```bash
./vendor/bin/phpcbf --standard=phpcs.xml.dist
```

### Running PHPStan

```bash
./vendor/bin/phpstan analyse -c phpstan.neon.dist
```

---

## Running tests locally

The test suite is PHPUnit, split into Unit tests (no Drupal bootstrap) and
Kernel tests (boots the container, installs the module, creates fixture
bundles).

### Dev dependencies

You need `drupal/core-dev` installed at the project level so PHPUnit and its
Drupal-specific bootstrap are on disk:

```bash
composer require --dev drupal/core-dev
```

### Environment

Kernel tests need a database. Any of the supported drivers work; SQLite is
simplest:

```bash
export SIMPLETEST_DB="sqlite://localhost//tmp/gqcc-test.sqlite"
```

### Run everything

PHPUnit 11 accepts multiple paths. GitHub still uses one invocation per
tree so the MCP submodule is counted separately. Match that from the
**Drupal project root** (the directory that contains `vendor/` and
`web/`):

```bash
export SIMPLETEST_DB='sqlite://localhost/:memory:'
vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/contrib/graphql_compose_codegen/tests/src/Unit
vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/contrib/graphql_compose_codegen/tests/src/Kernel
vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/contrib/graphql_compose_codegen/modules/graphql_compose_codegen_mcp/tests/src/Kernel
```

The third command is the optional MCP submodule. A run that only points at
`graphql_compose_codegen/tests` never collects those cases.

Or just the unit tests (no DB required):

```bash
vendor/bin/phpunit -c web/core/phpunit.xml.dist \
  web/modules/contrib/graphql_compose_codegen/tests/src/Unit
```

---

## Adding a new field-type mapper plugin

The most common contribution surface is a new `FieldTypeMapper` plugin — a
class that tells the generator how a particular Drupal field type maps to a
TypeScript type string.

### Location

```
src/Plugin/FieldTypeMapper/
```

### Skeleton

```php
<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen\Plugin\FieldTypeMapper;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\graphql_compose_codegen\Attribute\FieldTypeMapper;

/**
 * Maps Drupal foo fields to TypeScript.
 */
#[FieldTypeMapper(
  id: 'foo',
  drupalTypes: ['my_foo', 'my_other_foo'],
)]
final class FooMapper extends FieldTypeMapperBase {

  protected function getBaseTsType(FieldDefinitionInterface $definition): string {
    return 'Foo';
  }

}
```

The `drupalTypes` array on the attribute is the list of Drupal field-type
plugin IDs this mapper claims. `FieldTypeMapperBase::map()` automatically
wraps multi-cardinality fields with `[]`.

### Tests

At minimum, add a Kernel test that:

1. Installs a node bundle with the target field type attached.
2. Resolves the `graphql_compose_codegen.schema_inspector` service.
3. Calls `getFieldsFor('node', 'demo')` and asserts `ts_type` matches the
   expected TypeScript string.

See `tests/src/Kernel/SchemaInspectorKernelTest.php` for the pattern.

### Checklist before opening the pull request

- [ ] Plugin class is `final` and uses strict types.
- [ ] Plugin uses the `#[FieldTypeMapper]` attribute, not annotations.
- [ ] Kernel test covers the happy path.
- [ ] phpcs passes.
- [ ] Pull request description explains which Drupal field type(s) this covers and
      links to any relevant module pages (e.g. the contrib module that
      provides the field type).

---

## Commit messages

Include the issue number and a short summary of the change in your commit
message. Keep unrelated changes in separate pull requests.

## Maintainer workflow

Review and merge changes on GitHub. Mirror the approved `2.x` commit to
Drupal.org only when the update is a fast-forward. Compare the two commit
IDs and check the pipeline for that revision before preparing a release.

```sh
git ls-remote https://github.com/Wilkes-Liberty/graphql_compose_codegen.git refs/heads/2.x
git ls-remote https://git.drupalcode.org/project/graphql_compose_codegen.git refs/heads/2.x
```

If a fix needs to be reverted, submit the revert for review against the
same branch. Preserve published tags and branch history.

## Questions

Open an issue in the queue. There's no chat channel yet. The queue is
checked at least weekly.

---

## Changelog fragments

Follow [the changelog workflow](.github/CHANGELOG.md) for independent PR notes
and lossless release compilation. Existing opt-in entry policy is unchanged.

## Verification across hosts

I use [Drupal.org CI](https://git.drupalcode.org/project/graphql_compose_codegen/-/pipelines)
for the shared Drupal checks. GitHub adds Tool API compatibility and minimum test counts across Drupal minors.

Compare the full commit IDs before using a result from another host.
Record any pending or failed checks in the review. After an approved
merge, mirror the reviewed branch without force and verify that revision
on Drupal.org before packaging. Review skipped and allowed failures separately.
