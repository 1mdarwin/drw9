<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test the Admin Toolbar configuration schema.
 *
 * The module configuration settings are controlled through its admin settings
 * form which provides a few fields.
 * This test should enforce certain schema constraints for the configuration
 * settings values, to avoid invalid data:
 * - All configuration properties are required.
 * - No NULL values are allowed.
 * - Only the defined properties data types are allowed for the tested keys.
 * - The integer and choice values are within the allowed values.
 * - The default configuration values provided on module install are valid.
 *
 * @group admin_toolbar
 */
#[Group('admin_toolbar')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarConfigSchemaTest extends AdminToolbarConfigSchemaTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['admin_toolbar', 'toolbar'];

  /**
   * {@inheritdoc}
   *
   * @see config/schema/admin_toolbar.schema.yml
   * @see config/install/admin_toolbar.settings.yml
   * @see AdminToolbarConfigSchemaTestBase::testAdminToolbarConfigSchema()
   */
  public static function providerAdminToolbarConfigSchema(): array {
    // Default config install values.
    $config_install_values = [
      'enable_toggle_shortcut' => FALSE,
      'menu_depth' => 4,
      'sticky_behavior' => 'enabled',
      'hoverintent_behavior' => [
        'enabled' => TRUE,
        'timeout' => 500,
      ],
    ];
    $boolean_data_class = 'Drupal\Core\TypedData\Plugin\DataType\BooleanData';
    $integer_data_class = 'Drupal\Core\TypedData\Plugin\DataType\IntegerData';
    $string_data_class = 'Drupal\Core\TypedData\Plugin\DataType\StringData';

    return [
      "Test schema property 'FullyValidatable': ensure all variables are required." => [
        [],
        [
          "[] 'enable_toggle_shortcut' is a required key.",
          "[] 'menu_depth' is a required key.",
          "[] 'sticky_behavior' is a required key.",
          "[] 'hoverintent_behavior' is a required key.",
        ],
      ],
      "Test 'NULL' values are not valid." => [
        [
          'enable_toggle_shortcut' => NULL,
          'menu_depth' => NULL,
          'sticky_behavior' => NULL,
          'hoverintent_behavior' => NULL,
        ],
        [
          'admin_toolbar.settings:hoverintent_behavior' => 'variable type is NULL but applied schema class is Drupal\Core\Config\Schema\Mapping',
          0 => '[enable_toggle_shortcut] This value should not be null.',
          1 => '[menu_depth] This value should not be null.',
          2 => '[sticky_behavior] This value should not be null.',
          3 => '[hoverintent_behavior] This value should not be null.',
        ],
      ],
      'Test values with incorrect primitive types and a key with missing schema.' => [
        [
          // Config key without schema definition.
          'test_key' => 'test_string_value',
          // Invalid integer instead of boolean.
          'enable_toggle_shortcut' => 1234,
          // Invalid string instead of integer.
          'menu_depth' => 'test_string_value',
          // Invalid integer instead of expected enum string value.
          'sticky_behavior' => 1234,
          'hoverintent_behavior' => [
            // Invalid integer instead of boolean.
            'enabled' => 1234,
            // Invalid string instead of integer.
            'timeout' => 'test_string_value',
          ],
        ],
        [
          'admin_toolbar.settings:test_key' => 'missing schema',
          'admin_toolbar.settings:enable_toggle_shortcut' => "variable type is integer but applied schema class is $boolean_data_class",
          'admin_toolbar.settings:menu_depth' => "variable type is string but applied schema class is $integer_data_class",
          'admin_toolbar.settings:sticky_behavior' => "variable type is integer but applied schema class is $string_data_class",
          'admin_toolbar.settings:hoverintent_behavior.enabled' => "variable type is integer but applied schema class is $boolean_data_class",
          'admin_toolbar.settings:hoverintent_behavior.timeout' => "variable type is string but applied schema class is $integer_data_class",
          0 => "[test_key] 'test_key' is not a supported key.",
          1 => '[enable_toggle_shortcut] This value should be of the correct primitive type.',
          2 => '[menu_depth] This value should be a valid number.',
          3 => '[menu_depth] This value should be of the correct primitive type.',
          4 => '[sticky_behavior] The value you selected is not a valid choice.',
          5 => '[hoverintent_behavior.enabled] This value should be of the correct primitive type.',
          6 => '[hoverintent_behavior.timeout] The value you selected is not a valid choice.',
          7 => '[hoverintent_behavior.timeout] This value should be of the correct primitive type.',
        ],
      ],
      "Test 'menu_depth' integer value is out of range min (1)." => [
        // Invalid integer value below min limit (1).
        ['menu_depth' => 0] + $config_install_values,
        ['[menu_depth] Depth of displayed menu must be between 1 and 9.'],
      ],
      "Test 'menu_depth' integer value is out of range max (9)." => [
        // Invalid integer value above max limit (9).
        ['menu_depth' => 10] + $config_install_values,
        ['[menu_depth] Depth of displayed menu must be between 1 and 9.'],
      ],
      "Test 'sticky_behavior' invalid choice value." => [
        // Invalid string instead of expected string choice value from enum.
        ['sticky_behavior' => 'test_string_value'] + $config_install_values,
        ['[sticky_behavior] The value you selected is not a valid choice.'],
      ],
      "Test 'hoverintent_behavior.timeout' invalid choice value." => [
        // Invalid integer instead of expected choice value from the enum.
        [
          'hoverintent_behavior' => [
            'enabled' => TRUE,
            'timeout' => 1234,
          ],
        ] + $config_install_values,
        ['[hoverintent_behavior.timeout] The value you selected is not a valid choice.'],
      ],
      'Test default config install values are valid.' => [
        $config_install_values,
        [],
      ],
    ];
  }

}
