<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Kernel;

use Drupal\Tests\admin_toolbar\Kernel\AdminToolbarConfigSchemaTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test the Admin Toolbar Tools configuration schema.
 *
 * The module configuration settings are controlled through its admin settings
 * form which provides a few fields.
 * This test should enforce certain schema constraints for the configuration
 * settings values, to avoid invalid data:
 * - All configuration properties are required.
 * - No NULL values are allowed.
 * - Only the defined properties data types are allowed for the tested keys.
 * - The tested integer value is within the defined range.
 * - The default configuration values provided on module install are valid.
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarToolsConfigSchemaTest extends AdminToolbarConfigSchemaTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['admin_toolbar_tools'];

  /**
   * {@inheritdoc}
   */
  protected string $adminToolbarTestConfigName = 'admin_toolbar_tools.settings';

  /**
   * {@inheritdoc}
   *
   * @see admin_toolbar_tools/config/schema/admin_toolbar_tools.schema.yml
   * @see admin_toolbar_tools/config/install/admin_toolbar_tools.settings.yml
   * @see AdminToolbarConfigSchemaTestBase::testAdminToolbarConfigSchema()
   */
  public static function providerAdminToolbarConfigSchema(): array {
    $boolean_data_class = 'Drupal\Core\TypedData\Plugin\DataType\BooleanData';
    $integer_data_class = 'Drupal\Core\TypedData\Plugin\DataType\IntegerData';
    $out_of_range_error = '[max_bundle_number] Maximum number of bundle sub-menus to display must be between 1 and 500.';

    return [
      "Test schema property 'FullyValidatable': ensure all variables are required." => [
        [],
        [
          "[] 'max_bundle_number' is a required key.",
          "[] 'show_local_tasks' is a required key.",
        ],
      ],
      "Test 'NULL' values are not valid." => [
        [
          'max_bundle_number' => NULL,
          'show_local_tasks' => NULL,
        ],
        [
          '[max_bundle_number] This value should not be null.',
          '[show_local_tasks] This value should not be null.',
        ],
      ],
      'Test values with incorrect primitive types and a key with missing schema.' => [
        [
          // Config key without schema definition.
          'test_key' => 'test_string_value',
          // Invalid string instead of integer.
          'max_bundle_number' => 'test_string_value',
          // Invalid integer instead of boolean.
          'show_local_tasks' => 1234,
        ],
        [
          'admin_toolbar_tools.settings:test_key' => 'missing schema',
          'admin_toolbar_tools.settings:max_bundle_number' => "variable type is string but applied schema class is $integer_data_class",
          'admin_toolbar_tools.settings:show_local_tasks' => "variable type is integer but applied schema class is $boolean_data_class",
          0 => "[test_key] 'test_key' is not a supported key.",
          1 => '[max_bundle_number] This value should be a valid number.',
          2 => '[max_bundle_number] This value should be of the correct primitive type.',
          3 => '[show_local_tasks] This value should be of the correct primitive type.',
        ],
      ],
      "Test 'max_bundle_number' integer value is out of range min (1)." => [
        [
          // Invalid integer value below min limit (1).
          'max_bundle_number' => 0,
          'show_local_tasks' => TRUE,
        ],
        [$out_of_range_error],
      ],
      "Test 'max_bundle_number' integer value is out of range max (500)." => [
        [
          // Invalid integer value above max limit (500).
          'max_bundle_number' => 501,
          'show_local_tasks' => FALSE,
        ],
        [$out_of_range_error],
      ],
      'Test default config install values are valid.' => [
        [
          'max_bundle_number' => 20,
          'show_local_tasks' => FALSE,
        ],
        [],
      ],
    ];
  }

}
