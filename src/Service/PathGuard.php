<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen\Service;

/**
 * Validates that an output directory path is safe to write into.
 *
 * Used as a defense-in-depth check against `--output-dir` values and
 * the settings-form default output directory.
 */
final class PathGuard {

  /**
   * Paths the guard always rejects, regardless of allowExternal.
   */
  private const ALWAYS_REJECT = ['/', '/etc', '/usr', '/var', '/tmp', '/root', '/home'];

  /**
   * Constructs a PathGuard.
   *
   * @param string $drupalRoot
   *   Absolute path to the Drupal root directory.
   */
  public function __construct(
    private readonly string $drupalRoot,
  ) {}

  /**
   * Validates that the path is a safe write location.
   *
   * Messages are CLI-agnostic: this service is shared with the settings
   * form, which cannot pass `--allow-external`. Drush commands append
   * that flag hint after validate() fails.
   *
   * @param string $outputDir
   *   Absolute or relative path. Relative paths are resolved against
   *   the Drupal root.
   * @param bool $allowExternal
   *   When TRUE, paths outside the project root (Drupal root's parent) are
   *   permitted. Dangerous roots and `..` traversal remain rejected.
   *
   * @return string
   *   Absolute path after resolving a relative value against the Drupal
   *   root. Callers write here; the realpath used for safety checks is
   *   not returned, so a symlink output-dir keeps its given path.
   *
   * @throws \InvalidArgumentException
   *   When the path is empty, contains `..`, is a dangerous filesystem
   *   root, or sits outside the project root without $allowExternal.
   */
  public function validate(string $outputDir, bool $allowExternal = FALSE): string {
    if ($outputDir === '') {
      throw new \InvalidArgumentException('Output directory is empty.');
    }

    // Reject literal '..' segments before resolution to catch attempts
    // before the parent directory exists.
    if (str_contains($outputDir, '..')) {
      throw new \InvalidArgumentException("Output directory must not contain '..' segments.");
    }

    $absolute = str_starts_with($outputDir, '/')
      ? $outputDir
      : $this->drupalRoot . '/' . $outputDir;

    // Real-resolve as far as we can; if the directory doesn't exist yet,
    // fall back to lexical normalisation of the absolute path.
    $resolved = realpath($absolute) ?: $this->lexicalNormalise($absolute);

    // On macOS, /etc, /tmp and /var are symlinks into /private, so
    // realpath('/etc') resolves to /private/etc. Compare the
    // /private-stripped form as well, and reject /private itself.
    $stripped = str_starts_with($resolved, '/private/')
      ? substr($resolved, strlen('/private'))
      : $resolved;
    if ($resolved === '/private') {
      throw new \InvalidArgumentException("Refusing to write at '/private' (dangerous filesystem root).");
    }
    foreach (self::ALWAYS_REJECT as $bad) {
      if ($resolved === $bad || $stripped === $bad) {
        throw new \InvalidArgumentException("Refusing to write at '{$bad}' (dangerous filesystem root).");
      }
    }

    if ($allowExternal) {
      return $absolute;
    }

    $projectRoot = realpath($this->drupalRoot . '/..') ?: dirname($this->drupalRoot);
    if (!str_starts_with($resolved . '/', $projectRoot . '/')) {
      throw new \InvalidArgumentException(
        "Output directory '{$resolved}' is outside the project root '{$projectRoot}'.",
      );
    }

    return $absolute;
  }

  /**
   * Lexically normalises a path without touching the filesystem.
   */
  private function lexicalNormalise(string $path): string {
    $segments = [];
    foreach (explode('/', $path) as $segment) {
      if ($segment === '' || $segment === '.') {
        continue;
      }
      $segments[] = $segment;
    }
    return '/' . implode('/', $segments);
  }

}
