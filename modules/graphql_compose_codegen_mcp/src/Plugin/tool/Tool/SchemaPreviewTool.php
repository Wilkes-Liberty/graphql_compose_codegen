<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen_mcp\Plugin\tool\Tool;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\tool\Attribute\Tool;
use Drupal\tool\Tool\ToolOperation;
use Drupal\tool\TypedData\InputDefinition;
use Drupal\tool\TypedData\ListInputDefinition;
use Drupal\tool\TypedData\OutputDefinition;

/**
 * Return scaffold artefacts without writing files or updating the baseline.
 */
#[Tool(
  id: 'graphql_compose_codegen_preview',
  label: new TranslatableMarkup('Preview scaffold'),
  description: new TranslatableMarkup('Return scaffold artefacts without writing files or updating the baseline.'),
  operation: ToolOperation::Read,
  input_definitions: [
    'bundles' => new ListInputDefinition(
      label: new TranslatableMarkup('Bundles'),
      description: new TranslatableMarkup('Up to 64 bundle IDs. Empty selects all enabled bundles.'),
      required: FALSE,
      default_value: [],
      item_definition: new InputDefinition(
        data_type: 'string',
        label: new TranslatableMarkup('Bundle'),
        description: new TranslatableMarkup('One bundle ID.'),
      ),
    ),
    'skip_fields' => new ListInputDefinition(
      label: new TranslatableMarkup('Skipped fields'),
      description: new TranslatableMarkup('Up to 256 additional field IDs to omit.'),
      required: FALSE,
      default_value: [],
      item_definition: new InputDefinition(
        data_type: 'string',
        label: new TranslatableMarkup('Field'),
        description: new TranslatableMarkup('One field ID to omit.'),
      ),
    ),
  ],
  output_definitions: [
    'artefacts' => new OutputDefinition(
      data_type: 'any',
      label: new TranslatableMarkup('Artefacts'),
      description: new TranslatableMarkup('Generated scaffold contents keyed by relative path.'),
    ),
  ],
)]
final class SchemaPreviewTool extends SchemaToolBase {

  protected const OPERATION = 'preview';

}
