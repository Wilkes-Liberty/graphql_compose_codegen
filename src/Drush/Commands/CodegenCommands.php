<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen\Drush\Commands;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\graphql_compose_codegen\Service\ArtefactSnapshot;
use Drupal\graphql_compose_codegen\Service\PathGuard;
use Drupal\graphql_compose_codegen\Service\SchemaInspector;
use Drupal\graphql_compose_codegen\Service\TypeScriptGenerator;
use Drush\Attributes as CLI;
use Drush\Commands\AutowireTrait;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Drush commands for graphql_compose_codegen.
 */
final class CodegenCommands extends DrushCommands {

  use AutowireTrait;

  /**
   * Drush-only suffix for PathGuard's outside-project rejection.
   *
   * PathGuard is shared with the settings form, which cannot pass
   * --allow-external. Commands append this after validate() fails.
   */
  private const ALLOW_EXTERNAL_HINT = ' Pass --allow-external if this is intentional.';

  /**
   * Constructs a CodegenCommands instance.
   *
   * Custom services are registered by id, not FQCN, so type-hint-only
   * autowire cannot resolve them. Core interfaces use container aliases.
   *
   * @param \Drupal\graphql_compose_codegen\Service\SchemaInspector $inspector
   *   The schema inspector.
   * @param \Drupal\graphql_compose_codegen\Service\TypeScriptGenerator $generator
   *   The TypeScript generator.
   * @param \Drupal\graphql_compose_codegen\Service\ArtefactSnapshot $snapshot
   *   The snapshot service.
   * @param \Drupal\graphql_compose_codegen\Service\PathGuard $pathGuard
   *   The output-dir safety guard.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   */
  public function __construct(
    #[Autowire(service: 'graphql_compose_codegen.schema_inspector')]
    private readonly SchemaInspector $inspector,
    #[Autowire(service: 'graphql_compose_codegen.typescript_generator')]
    private readonly TypeScriptGenerator $generator,
    #[Autowire(service: 'graphql_compose_codegen.artefact_snapshot')]
    private readonly ArtefactSnapshot $snapshot,
    #[Autowire(service: 'graphql_compose_codegen.path_guard')]
    private readonly PathGuard $pathGuard,
    private readonly ModuleHandlerInterface $moduleHandler,
    private readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * Lists all node + paragraph bundles and their extra fields.
   */
  #[CLI\Command(
    name: 'graphql-compose-codegen:inspect',
    aliases: ['gqcc:inspect', 'gqcc:i'],
  )]
  #[CLI\Option(name: 'bundles', description: 'Comma-separated bundle IDs to inspect (omit for all bundles).')]
  #[CLI\Option(name: 'skip-fields', description: 'Comma-separated additional field names to exclude.')]
  #[CLI\Usage(name: 'drush gqcc:inspect', description: 'List all node and paragraph bundles and their extra fields.')]
  #[CLI\Usage(name: 'drush gqcc:inspect --bundles=article,page', description: 'Inspect only the listed bundles.')]
  public function inspect(array $options = ['bundles' => '', 'skip-fields' => '']): void {
    $only = $this->parseList((string) ($options['bundles'] ?? ''));
    $skip = $this->parseList((string) ($options['skip-fields'] ?? ''));

    $bundleInfo = $this->inspector->getBundlesFor('node', $only);
    $paragraphMap = $this->inspector->getParagraphFieldMap($only, $skip);
    if (!$bundleInfo && !$paragraphMap) {
      $this->logger()->warning('No matching bundles found.');
      return;
    }

    foreach ($bundleInfo as $bundle => $info) {
      $this->writeBundleHeader(
        $bundle,
        (string) ($info['label'] ?? $bundle),
        $this->inspector->getTypeName('node', 'gql', $bundle),
        $this->inspector->getTypeName('node', 'ts', $bundle),
      );
      $fields = $this->inspector->getFieldsFor('node', $bundle, $skip);
      $this->writeFields($fields);
      $this->output()->writeln('└──');
    }

    if ($paragraphMap) {
      $paragraphInfo = $this->inspector->getBundlesFor('paragraph', $only);
      $this->output()->writeln('');
      $this->output()->writeln('  Paragraph bundles (enabled in graphql_compose):');
      foreach ($paragraphMap as $bundle => $entry) {
        $this->writeBundleHeader(
          $bundle,
          (string) ($paragraphInfo[$bundle]['label'] ?? $bundle),
          $this->inspector->getTypeName('paragraph', 'gql', $bundle),
          $this->inspector->getTypeName('paragraph', 'ts', $bundle),
        );
        if ($entry['child_only']) {
          $this->output()->writeln('│  (nested-only: selected inside its parent bundles)');
        }
        $this->writeFields($entry['fields']);
        $this->output()->writeln('└──');
      }
    }

    $this->output()->writeln('');
    $this->output()->writeln(sprintf(
      "  %d bundle(s) inspected. Run <comment>drush gqcc:generate</comment> to scaffold.",
      count($bundleInfo) + count($paragraphMap)
    ));
  }

  /**
   * Generates TypeScript scaffold artefacts.
   *
   * Exits non-zero when a mkdir or write fails. A skip-only run
   * (existing files, no --overwrite) is still success, but it does
   * not print a written banner. A failed write does not replace
   * the last successful snapshot.
   *
   * @param array $options
   *   Command options (bundles, output-dir, overwrite, skip-fields,
   *   dry-run, allow-external).
   *
   * @return int
   *   EXIT_SUCCESS, or EXIT_FAILURE when any artefact write failed.
   */
  #[CLI\Command(
    name: 'graphql-compose-codegen:generate',
    aliases: ['gqcc:generate', 'gqcc:gen'],
  )]
  #[CLI\Option(name: 'bundles', description: 'Comma-separated bundle IDs.')]
  #[CLI\Option(name: 'output-dir', description: 'Path to Next.js project root. Artefacts go to {output-dir}/generated/.')]
  #[CLI\Option(name: 'overwrite', description: 'Overwrite existing generated files.')]
  #[CLI\Option(name: 'skip-fields', description: 'Comma-separated extra field names to exclude.')]
  #[CLI\Option(name: 'dry-run', description: 'Print what would be written without touching disk.')]
  #[CLI\Option(name: 'allow-external', description: 'Permit output-dir paths outside the project root.')]
  #[CLI\Usage(name: 'drush gqcc:generate', description: 'Print scaffold for all bundles to stdout.')]
  #[CLI\Usage(name: 'drush gqcc:generate --output-dir=/path/to/nextjs', description: 'Write scaffold to /path/to/nextjs/generated/.')]
  #[CLI\Usage(name: 'drush gqcc:generate --output-dir=/path/to/nextjs --dry-run', description: 'Preview without writing.')]
  public function generate(
    array $options = [
      'bundles' => '',
      'output-dir' => '',
      'overwrite' => FALSE,
      'skip-fields' => '',
      'dry-run' => FALSE,
      'allow-external' => FALSE,
    ],
  ): int {
    $only = $this->parseList((string) ($options['bundles'] ?? ''));
    $skip = $this->parseList((string) ($options['skip-fields'] ?? ''));
    $outputDir = rtrim((string) ($options['output-dir'] ?? ''), '/');
    $overwrite = (bool) $options['overwrite'];
    $dryRun = (bool) $options['dry-run'];
    $allowExternal = (bool) $options['allow-external'];

    if (!$outputDir) {
      $cfg = $this->configFactory->get('graphql_compose_codegen.settings');
      $outputDir = rtrim((string) ($cfg->get('output_dir') ?? ''), '/');
    }

    // Validate the output directory BEFORE any other work — defense in depth.
    if ($outputDir) {
      $outputDir = $this->resolveOutputDir($outputDir, $allowExternal);
    }

    $bundleInfo = $this->inspector->getBundlesFor('node', $only);
    $paragraphBundles = $this->inspector->getBundlesFor('paragraph', $only);
    if (!$bundleInfo && !$paragraphBundles) {
      $this->logger()->warning('No matching bundles found.');
      return self::EXIT_SUCCESS;
    }

    $artefacts = $this->generator->buildArtefacts($only, $skip);

    $context = [
      'bundles' => array_keys($bundleInfo),
      'paragraph_bundles' => array_keys($paragraphBundles),
      'output_dir' => $outputDir,
      'overwrite' => $overwrite,
      'dry_run' => $dryRun,
    ];
    $this->moduleHandler->invokeAll('graphql_compose_codegen_pre_generate', [$context]);

    // Write failures are the only generate() error. Skips are expected
    // on a second run without --overwrite; they must not flip the exit.
    $writeFailed = FALSE;
    if (!$outputDir) {
      $this->emitStdout($artefacts);
    }
    else {
      $counts = $this->emitFiles($artefacts, $outputDir . '/generated', $overwrite, $dryRun);
      $writeFailed = $counts['failed'] > 0;
      // Skip-only still records disk (hashes of files that already
      // exist). A failed write must not: recordFromDisk() would persist
      // an empty map over last_snapshot and gqcc:diff would lie.
      if (!$dryRun && !$writeFailed) {
        $this->snapshot->recordFromDisk($outputDir . '/generated', $artefacts);
      }
    }

    $context['artefacts'] = $artefacts;
    $this->moduleHandler->invokeAll('graphql_compose_codegen_post_generate', [$context]);

    return $writeFailed ? self::EXIT_FAILURE : self::EXIT_SUCCESS;
  }

  /**
   * Shows what would change versus the last gqcc:generate run.
   */
  #[CLI\Command(
    name: 'graphql-compose-codegen:diff',
    aliases: ['gqcc:diff'],
  )]
  #[CLI\Option(name: 'bundles', description: 'Comma-separated bundle IDs.')]
  #[CLI\Option(name: 'skip-fields', description: 'Comma-separated extra field names to exclude.')]
  #[CLI\Usage(name: 'drush gqcc:diff', description: 'Show what would change vs the last gqcc:generate run.')]
  public function diff(array $options = ['bundles' => '', 'skip-fields' => '']): int {
    if ($this->snapshot->load() === NULL) {
      $this->logger()->warning('No previous snapshot — run gqcc:generate --output-dir=... once first.');
      return self::EXIT_SUCCESS;
    }

    $only = $this->parseList((string) ($options['bundles'] ?? ''));
    $skip = $this->parseList((string) ($options['skip-fields'] ?? ''));
    $artefacts = $this->generator->buildArtefacts($only, $skip);
    $diff = $this->snapshot->diff($artefacts);

    $this->output()->writeln(sprintf('  Added:   %d', count($diff['added'])));
    foreach ($diff['added'] as $p) {
      $this->output()->writeln("    + {$p}");
    }
    $this->output()->writeln(sprintf('  Changed: %d', count($diff['changed'])));
    foreach ($diff['changed'] as $p) {
      $this->output()->writeln("    ~ {$p}");
    }
    $this->output()->writeln(sprintf('  Removed: %d', count($diff['removed'])));
    foreach ($diff['removed'] as $p) {
      $this->output()->writeln("    - {$p}");
    }

    return self::EXIT_SUCCESS;
  }

  /**
   * Validates that scaffold files on disk match the live schema.
   */
  #[CLI\Command(
    name: 'graphql-compose-codegen:validate',
    aliases: ['gqcc:validate'],
  )]
  #[CLI\Option(name: 'bundles', description: 'Comma-separated bundle IDs.')]
  #[CLI\Option(name: 'output-dir', description: 'Path to Next.js project root (required).')]
  #[CLI\Option(name: 'skip-fields', description: 'Comma-separated extra field names to exclude.')]
  #[CLI\Option(name: 'allow-external', description: 'Permit output-dir paths outside the project root.')]
  #[CLI\Usage(name: 'drush gqcc:validate --output-dir=/path/to/nextjs', description: 'Exit non-zero if scaffold files on disk are out of sync with the live schema.')]
  public function validate(
    array $options = [
      'bundles' => '',
      'output-dir' => '',
      'skip-fields' => '',
      'allow-external' => FALSE,
    ],
  ): int {
    $outputDir = rtrim((string) ($options['output-dir'] ?? ''), '/');
    if (!$outputDir) {
      $this->logger()->error('--output-dir is required for gqcc:validate.');
      return self::EXIT_FAILURE;
    }
    $outputDir = $this->resolveOutputDir(
      $outputDir,
      (bool) $options['allow-external'],
    );

    $only = $this->parseList((string) ($options['bundles'] ?? ''));
    $skip = $this->parseList((string) ($options['skip-fields'] ?? ''));
    $current = $this->generator->buildArtefacts($only, $skip);

    $report = $this->snapshot->compareDisk($outputDir . '/generated', $current);
    // Leftovers count: generate() never deletes removed artefacts, so a
    // deleted bundle would otherwise leave CI green after EXTRA: lines.
    $bad = count($report['missing'])
      + count($report['stale'])
      + count($report['extra']);

    foreach ($report['missing'] as $p) {
      $this->output()->writeln("  MISSING: {$p}");
    }
    foreach ($report['stale'] as $p) {
      $this->output()->writeln("  STALE:   {$p}");
    }
    foreach ($report['extra'] as $p) {
      $this->output()->writeln("  EXTRA:   {$p}");
    }

    if ($bad === 0) {
      $this->logger()->notice('All generated files in sync with the live schema.');
      return self::EXIT_SUCCESS;
    }
    $this->logger()->error(sprintf('%d file(s) out of sync. Run gqcc:generate to refresh.', $bad));
    return self::EXIT_FAILURE;
  }

  /**
   * Validates $outputDir and returns PathGuard's absolute write path.
   *
   * PathGuard messages are shared with the settings form, so they must
   * not name --allow-external. Append that Drush-only hint when the
   * path sits outside the project root.
   *
   * @param string $outputDir
   *   Absolute or relative path. Relative values resolve against the
   *   Drupal root injected into PathGuard.
   * @param bool $allowExternal
   *   Whether paths outside the project root are permitted.
   *
   * @return string
   *   Absolute path callers should write under.
   *
   * @throws \InvalidArgumentException
   *   When the path is not a safe write location.
   */
  private function resolveOutputDir(string $outputDir, bool $allowExternal): string {
    try {
      return $this->pathGuard->validate($outputDir, $allowExternal);
    }
    catch (\InvalidArgumentException $exception) {
      $message = $exception->getMessage();
      if (str_contains($message, 'is outside the project root')) {
        throw new \InvalidArgumentException(
          $message . self::ALLOW_EXTERNAL_HINT,
          0,
          $exception,
        );
      }
      throw $exception;
    }
  }

  /**
   * Emits all artefact content to stdout.
   *
   * @param array<string, string> $artefacts
   *   Relative path to artefact content.
   */
  private function emitStdout(array $artefacts): void {
    $this->output()->writeln('');
    foreach ($artefacts as $relPath => $content) {
      $sep = str_repeat('═', 72);
      $this->output()->writeln("╔{$sep}╗");
      $padded = str_pad("  FILE: {$relPath}  ", 74);
      $this->output()->writeln("║{$padded}║");
      $this->output()->writeln("╚{$sep}╝");
      $this->output()->writeln($content);
      $this->output()->writeln('');
    }
    $this->output()->writeln('  Tip: use --output-dir=/path/to/nextjs to write files directly.');
  }

  /**
   * Writes artefacts to disk under the given generated directory.
   *
   * Returns written/skipped/failed counts so generate() can print an
   * honest summary. Skips (exists without --overwrite, or unchanged
   * content) are not failures; mkdir and file_put_contents errors are.
   *
   * @param array<string, string> $artefacts
   *   Relative path to artefact content.
   * @param string $genDir
   *   The absolute path to the generated directory.
   * @param bool $overwrite
   *   Whether to overwrite existing files.
   * @param bool $dryRun
   *   If TRUE, only log what would be written.
   *
   * @return array{written: int, skipped: int, failed: int}
   *   Outcome counts. Dry-run returns zeros and prints no summary.
   */
  private function emitFiles(array $artefacts, string $genDir, bool $overwrite, bool $dryRun): array {
    $written = 0;
    $skipped = 0;
    $failed = 0;

    foreach ($artefacts as $relPath => $content) {
      $absPath = $genDir . '/' . $relPath;
      $dir = dirname($absPath);

      if ($dryRun) {
        $this->logger()->notice(sprintf('Would write: %s (%d bytes)', $relPath, strlen($content)));
        continue;
      }

      // Suppress the PHP warning when $dir exists as a file or is not
      // writable. The return value plus is_dir() is the real check;
      // PHPUnit 11 (failOnWarning) must not see the warning.
      if (!is_dir($dir) && !@mkdir($dir, 0755, TRUE) && !is_dir($dir)) {
        $this->logger()->error("Could not create directory: {$dir}");
        $failed++;
        continue;
      }

      if (file_exists($absPath) && !$overwrite) {
        $this->logger()->warning("Skipped (exists): {$relPath}  — use --overwrite to regenerate.");
        $skipped++;
        continue;
      }

      // Idempotency: skip write if content unchanged.
      if (file_exists($absPath)) {
        $onDisk = file_get_contents($absPath);
        if (rtrim($onDisk ?: '', "\n") === rtrim($content, "\n")) {
          $this->logger()->notice("Unchanged: {$relPath}");
          $skipped++;
          continue;
        }
      }

      // Inspect the return value; a warning here would fail PHPUnit
      // with failOnWarning even though we already treat FALSE as fail.
      if (@file_put_contents($absPath, $content . "\n") === FALSE) {
        $this->logger()->error("Failed to write: {$absPath}");
        $failed++;
        continue;
      }
      $this->logger()->notice("Written: {$relPath}");
      $written++;
    }

    if (!$dryRun) {
      $this->output()->writeln('');
      $this->output()->writeln(sprintf(
        '  Written: %d  Skipped: %d  Failed: %d',
        $written,
        $skipped,
        $failed,
      ));
      // Skip-only must not print the written banner.
      if ($failed === 0 && $written > 0) {
        $this->output()->writeln("  Scaffold written to: <info>{$genDir}</info>");
      }
      elseif ($failed > 0) {
        $this->logger()->error(sprintf(
          '%d file(s) failed to write under %s.',
          $failed,
          $genDir,
        ));
      }
    }

    return [
      'written' => $written,
      'skipped' => $skipped,
      'failed' => $failed,
    ];
  }

  /**
   * Writes a formatted bundle header to output.
   *
   * @param string $bundle
   *   The bundle machine name.
   * @param string $label
   *   The human-readable bundle label.
   * @param string $gqlType
   *   The GraphQL type name.
   * @param string $tsType
   *   The TypeScript type name.
   */
  private function writeBundleHeader(string $bundle, string $label, string $gqlType, string $tsType): void {
    $this->output()->writeln(sprintf("\n┌─ <info>%s</info> (%s)", $label, $bundle));
    $this->output()->writeln(sprintf("│  GQL: <comment>%s</comment>    TS: <comment>%s</comment>", $gqlType, $tsType));
    $this->output()->writeln("│");
  }

  /**
   * Writes field descriptors for a bundle to output.
   *
   * @param array<string, mixed> $fields
   *   Field descriptor arrays keyed by field machine name.
   */
  private function writeFields(array $fields): void {
    if (!$fields) {
      $this->output()->writeln("│  (no extra fields — only base type fields)");
      return;
    }
    foreach ($fields as $fieldName => $field) {
      $req = $field['required'] ? '  ' : '? ';
      // Aliased response keys display as "tabItems: items".
      $displayName = isset($field['response_key']) && $field['response_key'] !== $field['gql_name']
        ? "{$field['response_key']}: {$field['gql_name']}"
        : $field['gql_name'];
      $this->output()->writeln(sprintf(
        "│  %-45s <info>%s</info>%s  # %s (%s)",
        $displayName . $req,
        $field['ts_type'],
        str_repeat(' ', max(0, 30 - strlen($field['ts_type']))),
        $fieldName,
        $field['drupal_type']
      ));
    }
  }

  /**
   * Parses a comma-separated string into a filtered array of strings.
   *
   * @param string $csv
   *   Comma-separated values.
   *
   * @return string[]
   *   Trimmed, non-empty string values.
   */
  private function parseList(string $csv): array {
    return array_values(array_filter(array_map('trim', explode(',', $csv))));
  }

}
