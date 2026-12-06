<?php

declare(strict_types=1);

namespace Drupal\graphql_compose_codegen\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\TypedConfigManagerInterface;
use Drupal\Core\Entity\EntityFieldManagerInterface;
use Drupal\Core\Entity\EntityTypeBundleInfoInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\graphql_compose_codegen\Service\PathGuard;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Settings form for graphql_compose_codegen.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * Pattern matching a valid TypeScript identifier.
   */
  private const TS_IDENTIFIER_RE = '/^[A-Za-z_$][A-Za-z0-9_$]*$/';

  /**
   * Constructs the settings form.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Config\TypedConfigManagerInterface $typed_config_manager
   *   The typed config manager.
   * @param \Drupal\Core\Entity\EntityTypeBundleInfoInterface $bundleInfo
   *   The entity type bundle information service.
   * @param \Drupal\Core\Entity\EntityFieldManagerInterface $fieldManager
   *   The entity field manager.
   * @param \Drupal\graphql_compose_codegen\Service\PathGuard $pathGuard
   *   Output-dir safety guard used by Drush generate/validate.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    TypedConfigManagerInterface $typed_config_manager,
    // Protected and mutable: FormBase carries DependencySerializationTrait,
    // which cannot restore private or readonly properties on unserialize.
    protected EntityTypeBundleInfoInterface $bundleInfo,
    protected EntityFieldManagerInterface $fieldManager,
    protected PathGuard $pathGuard,
  ) {
    // ConfigFormBase on Drupal 10.2+ / 11 stores these; skipping the parent
    // call leaves typedConfigManager unset and relies on deprecated lazy
    // helpers that Drupal 11.2+ is removing.
    parent::__construct($config_factory, $typed_config_manager);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('config.factory'),
      $container->get('config.typed'),
      $container->get('entity_type.bundle.info'),
      $container->get('entity_field.manager'),
      $container->get('graphql_compose_codegen.path_guard'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'graphql_compose_codegen_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['graphql_compose_codegen.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('graphql_compose_codegen.settings');

    $form['base_ts_type'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Base TypeScript type name'),
      '#description' => $this->t('Name of the shared base TS type used in generated <code>extends</code> clauses. Default: <code>NodeCommonFields</code>.'),
      '#default_value' => (string) ($config->get('base_ts_type') ?? 'NodeCommonFields'),
      '#required' => TRUE,
      '#maxlength' => 64,
    ];

    // Internals (nid, status, ...) stay hard-skipped; path is controlled here.
    $form['base_type_fields'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Base type fields'),
      '#description' => $this->t('Fields that live in your shared base TypeScript type. One per line. Excluded from per-bundle generated types. Internals such as nid and status are always skipped; path is controlled here.'),
      '#default_value' => implode("\n", (array) ($config->get('base_type_fields') ?? [])),
      '#rows' => 12,
    ];

    $form['output_dir'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default output directory'),
      '#description' => $this->t('Default output directory for generated files. Relative to Drupal root or absolute. Leave empty to print to stdout or pass <code>--output-dir</code> at generate time. Saved paths use the same safety checks as <code>drush gqcc:generate</code> (no <code>..</code>, not a dangerous filesystem root, and inside the project).'),
      '#default_value' => (string) ($config->get('output_dir') ?? ''),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    parent::validateForm($form, $form_state);

    $baseTsType = trim((string) $form_state->getValue('base_ts_type'));
    if (!preg_match(self::TS_IDENTIFIER_RE, $baseTsType)) {
      $form_state->setErrorByName(
        'base_ts_type',
        $this->t('Base TS type must be a valid TypeScript identifier (letters, digits, $, _; cannot start with a digit).')
      );
    }

    // Soft-validate base_type_fields: warn (do not fail) on unknown names.
    $fields = $this->parseFieldList((string) $form_state->getValue('base_type_fields'));
    if ($fields) {
      $known = [];
      foreach (array_keys($this->bundleInfo->getBundleInfo('node')) as $bundle) {
        foreach (array_keys($this->fieldManager->getFieldDefinitions('node', $bundle)) as $name) {
          $known[$name] = TRUE;
        }
      }
      $unknown = array_values(array_diff($fields, array_keys($known)));
      if ($unknown) {
        $this->messenger()->addWarning($this->t('These field names are not on any current node bundle: @list. They will still be saved.', [
          '@list' => implode(', ', $unknown),
        ]));
      }
    }

    // Empty is legal: stdout / pass --output-dir at generate time.
    // PathGuard throws on empty, so skip the guard when the field is blank.
    $outputDir = trim((string) $form_state->getValue('output_dir'));
    // Persist the trimmed value so submit() stores what we validated.
    $form_state->setValue('output_dir', $outputDir);
    if ($outputDir !== '') {
      try {
        // No allow-external checkbox on this form. A saved default must
        // pass the same guard Drush uses without that flag, or generate
        // only fails later when the command reads config.
        $this->pathGuard->validate($outputDir);
      }
      catch (\InvalidArgumentException $exception) {
        // PathGuard's outside-root text mentions --allow-external, which
        // operators cannot pass here. Strip that Drush-only hint.
        $reason = str_replace(
          ' Pass --allow-external if this is intentional.',
          '',
          $exception->getMessage(),
        );
        $form_state->setErrorByName(
          'output_dir',
          $this->t('Default output directory is not a safe write path: @reason', [
            '@reason' => $reason,
          ]),
        );
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('graphql_compose_codegen.settings')
      ->set('base_ts_type', trim((string) $form_state->getValue('base_ts_type')))
      ->set('base_type_fields', $this->parseFieldList((string) $form_state->getValue('base_type_fields')))
      ->set('output_dir', trim((string) $form_state->getValue('output_dir')))
      ->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Splits a textarea value into a trimmed, filtered list of field names.
   */
  private function parseFieldList(string $raw): array {
    $lines = preg_split('/\R/', $raw) ?: [];
    return array_values(array_filter(array_map('trim', $lines)));
  }

}
