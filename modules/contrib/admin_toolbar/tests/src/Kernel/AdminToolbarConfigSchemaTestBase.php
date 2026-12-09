<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar\Kernel;

use Drupal\Core\Config\Schema\SchemaCheckTrait;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Base class for testing the config schema of the admin toolbar modules.
 *
 * Provides the common test method for the classes extending this base class:
 * Each test case validates configuration data against the schema of a module,
 * with the 'SchemaCheckTrait' provided by Drupal core, and compares the errors
 * found with the expected errors.
 *
 * @see \Drupal\KernelTests\Core\Config\SchemaCheckTraitTest
 *
 * @group admin_toolbar
 */
#[Group('admin_toolbar')]
abstract class AdminToolbarConfigSchemaTestBase extends KernelTestBase {

  use SchemaCheckTrait;

  /**
   * The typed config manager.
   *
   * @var \Drupal\Core\Config\TypedConfigManagerInterface
   */
  protected $typedConfig;

  /**
   * The config name used in the tests.
   *
   * @var string
   */
  protected string $adminToolbarTestConfigName = 'admin_toolbar.settings';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->typedConfig = \Drupal::service('config.typed');
  }

  /**
   * Tests the config schema validation of various test data.
   *
   * @param array<string, mixed> $test_config_data
   *   The test configuration data to validate.
   * @param array<int|string, string> $expected_errors
   *   The errors expected from the validation, empty if the data is valid.
   *
   * @dataProvider providerAdminToolbarConfigSchema
   */
  #[DataProvider('providerAdminToolbarConfigSchema')]
  public function testAdminToolbarConfigSchema(array $test_config_data, array $expected_errors): void {
    // The schema check returns TRUE if the data is valid, FALSE if there is no
    // schema, or the list of errors found otherwise.
    $errors = $this->checkConfigSchema($this->typedConfig, $this->adminToolbarTestConfigName, $test_config_data, TRUE);
    $this->assertNotFalse($errors, "No schema found for '$this->adminToolbarTestConfigName'.");
    $this->assertSame($expected_errors, $errors === TRUE ? [] : $errors);
  }

  /**
   * Returns test data for validating configuration schema.
   *
   * @return array<string, array{array<string, mixed>, array<int|string, string>}>
   *   An array of test cases, keyed by description, each with the test
   *   configuration data and the expected errors.
   *
   * @see config/schema/admin_toolbar.schema.yml
   */
  abstract public static function providerAdminToolbarConfigSchema(): array;

}
