<?php

declare(strict_types=1);

namespace Drupal\Tests\graphql_compose_codegen\Unit\Plugin\FieldTypeMapper;

use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldStorageDefinitionInterface;
use Drupal\graphql_compose_codegen\Attribute\FieldTypeMapper;
use Drupal\graphql_compose_codegen\Plugin\FieldTypeMapper\DateMapper;
use PHPUnit\Framework\Attributes\CoversMethod;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Tests DateMapper TypeScript mapping.
 *
 * @group graphql_compose_codegen
 */
#[CoversMethod(DateMapper::class, 'getBaseTsType')]
#[Group('graphql_compose_codegen')]
final class DateMapperTest extends TestCase {

  /**
   * Returns a stub field definition with the given type and cardinality.
   *
   * @param string $type
   *   The Drupal field type plugin ID.
   * @param int $cardinality
   *   The storage cardinality.
   *
   * @return \Drupal\Core\Field\FieldDefinitionInterface
   *   The stub definition.
   */
  private function definition(string $type, int $cardinality): FieldDefinitionInterface {
    $storage = $this->createStub(FieldStorageDefinitionInterface::class);
    $storage->method('getCardinality')->willReturn($cardinality);
    $definition = $this->createStub(FieldDefinitionInterface::class);
    $definition->method('getType')->willReturn($type);
    $definition->method('getFieldStorageDefinition')->willReturn($storage);
    return $definition;
  }

  /**
   * Tests that DateMapper claims only inspect-reachable field types.
   *
   * Created and changed are node/paragraph base field names, not Field UI
   * types this mapper can ever see.
   */
  public function testClaimsReachableDateTypesOnly(): void {
    $attributes = (new \ReflectionClass(DateMapper::class))
      ->getAttributes(FieldTypeMapper::class);
    self::assertCount(1, $attributes);
    self::assertSame(
      ['datetime', 'timestamp', 'smartdate'],
      $attributes[0]->newInstance()->drupalTypes,
    );
  }

  /**
   * Tests mapping a single-value datetime field.
   */
  public function testMapsDatetimeFieldToString(): void {
    $mapper = new DateMapper([], 'date', []);
    self::assertSame('string', $mapper->map($this->definition('datetime', 1)));
  }

  /**
   * Tests mapping a single-value timestamp field.
   */
  public function testMapsTimestampFieldToString(): void {
    $mapper = new DateMapper([], 'date', []);
    self::assertSame('string', $mapper->map($this->definition('timestamp', 1)));
  }

  /**
   * Tests mapping a single-value smartdate field.
   */
  public function testMapsSmartdateFieldToSmartDate(): void {
    $mapper = new DateMapper([], 'date', []);
    self::assertSame('SmartDate', $mapper->map($this->definition('smartdate', 1)));
  }

  /**
   * Tests mapping a multi-value datetime field.
   */
  public function testMultiValueDatetimeFieldMapsToArray(): void {
    $mapper = new DateMapper([], 'date', []);
    self::assertSame('string[]', $mapper->map($this->definition('datetime', -1)));
  }

  /**
   * Tests mapping a multi-value smartdate field.
   */
  public function testMultiValueSmartdateFieldMapsToArray(): void {
    $mapper = new DateMapper([], 'date', []);
    self::assertSame('SmartDate[]', $mapper->map($this->definition('smartdate', -1)));
  }

}
