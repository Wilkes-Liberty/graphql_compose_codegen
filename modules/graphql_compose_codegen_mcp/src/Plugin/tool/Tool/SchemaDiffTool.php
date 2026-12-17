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
 * Compare generated artefacts with the saved baseline without changing it.
 */
#[Tool(
  id: 'graphql_compose_codegen_diff',
  label: new TranslatableMarkup('Compare schema snapshot'),
  description: new TranslatableMarkup('Compare generated artefacts with the saved baseline without changing it.'),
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
    'has_snapshot' => new OutputDefinition(
      data_type: 'boolean',
      label: new TranslatableMarkup('Has snapshot'),
      description: new TranslatableMarkup('Whether a stored comparison baseline exists.'),
    ),
    'changes' => new OutputDefinition(
      data_type: 'any',
      label: new TranslatableMarkup('Changes'),
      description: new TranslatableMarkup('Added, changed, and removed artefact paths.'),
    ),
  ],
)]
final class SchemaDiffTool extends SchemaToolBase {

  protected const OPERATION = 'diff';

}
