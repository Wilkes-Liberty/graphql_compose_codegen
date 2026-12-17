<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen\Plugin\FieldTypeMapper;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\graphql_compose_codegen\Attribute\FieldTypeMapper;

/**
 * Maps Drupal date/time fields to TypeScript.
 *
 * Datetime, timestamp, and smartdate are the types inspect can actually
 * reach. Created and changed are Drupal field names hard-skipped on
 * nodes (and created on paragraphs); Field UI does not offer those types
 * under other names.
 */
#[FieldTypeMapper(
  id: 'date',
  drupalTypes: ['datetime', 'timestamp', 'smartdate'],
)]
final class DateMapper extends FieldTypeMapperBase {

  /**
   * {@inheritdoc}
   */
  protected function getBaseTsType(FieldDefinitionInterface $definition): string {
    // graphql_compose exposes Smart Date as an object; datetime and
    // timestamp stay ISO/unix scalars.
    return $definition->getType() === 'smartdate' ? 'SmartDate' : 'string';
  }

}
