<?php

declare(strict_types=1);

namespace Drupal\Tests\graphql_compose_codegen\Kernel;

use Psr\Log\AbstractLogger;

/**
 * Captures Drush logger lines.
 */
final class RecordingDrushLogger extends AbstractLogger {

  /**
   * Captured "level: message" lines.
   *
   * @var string[]
   */
  public array $lines = [];

  /**
   * {@inheritdoc}
   */
  public function log(
    $level,
    string|\Stringable $message,
    array $context = [],
  ): void {
    $this->lines[] = $level . ': ' . (string) $message;
  }

}
