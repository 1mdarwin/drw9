<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\Kernel;

use Drupal\Tests\admin_toolbar\Kernel\AdminToolbarConfigSchemaTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test the Admin Toolbar Search configuration schema.
 *
 * The module configuration settings are controlled through its admin settings
 * form which provides very simple on/off options.
 * This test should enforce certain schema constraints for the configuration
 * settings values, to avoid invalid data:
 * - All configuration properties are required.
 * - No NULL values are allowed.
 * - Only boolean values are allowed for the defined properties.
 * - The default configuration values provided on module install are valid.
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarSearchConfigSchemaTest extends AdminToolbarConfigSchemaTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['admin_toolbar_search', 'toolbar'];

  /**
   * {@inheritdoc}
   */
  protected string $adminToolbarTestConfigName = 'admin_toolbar_search.settings';

  /**
   * {@inheritdoc}
   *
   * @see admin_toolbar_search/config/schema/admin_toolbar_search.schema.yml
   * @see admin_toolbar_search/config/install/admin_toolbar_search.settings.yml
   * @see AdminToolbarConfigSchemaTestBase::testAdminToolbarConfigSchema()
   */
  public static function providerAdminToolbarConfigSchema(): array {
    $boolean_data_class = 'Drupal\Core\TypedData\Plugin\DataType\BooleanData';

    return [
      "Test schema property 'FullyValidatable': ensure all variables are required." => [
        [],
        [
          "[] 'display_menu_item' is a required key.",
          "[] 'enable_keyboard_shortcut' is a required key.",
          "[] 'open_results_in_new_tab' is a required key.",
        ],
      ],
      "Test 'NULL' values are not valid." => [
        [
          'display_menu_item' => NULL,
          'enable_keyboard_shortcut' => NULL,
          'open_results_in_new_tab' => NULL,
        ],
        [
          '[display_menu_item] This value should not be null.',
          '[enable_keyboard_shortcut] This value should not be null.',
          '[open_results_in_new_tab] This value should not be null.',
        ],
      ],
      'Test values with incorrect primitive types and a key with missing schema.' => [
        [
          // Config key without schema definition.
          'test_key' => 'test_string_value',
          // Invalid string instead of boolean.
          'display_menu_item' => 'test_string_value',
          // Invalid integer instead of boolean.
          'enable_keyboard_shortcut' => 1234,
          // Invalid string instead of boolean.
          'open_results_in_new_tab' => 'test_string_value',
        ],
        [
          'admin_toolbar_search.settings:test_key' => 'missing schema',
          'admin_toolbar_search.settings:display_menu_item' => "variable type is string but applied schema class is $boolean_data_class",
          'admin_toolbar_search.settings:enable_keyboard_shortcut' => "variable type is integer but applied schema class is $boolean_data_class",
          'admin_toolbar_search.settings:open_results_in_new_tab' => "variable type is string but applied schema class is $boolean_data_class",
          0 => "[test_key] 'test_key' is not a supported key.",
          1 => '[display_menu_item] This value should be of the correct primitive type.',
          2 => '[enable_keyboard_shortcut] This value should be of the correct primitive type.',
          3 => '[open_results_in_new_tab] This value should be of the correct primitive type.',
        ],
      ],
      'Test default config install values are valid.' => [
        [
          'display_menu_item' => FALSE,
          'enable_keyboard_shortcut' => TRUE,
          'open_results_in_new_tab' => FALSE,
        ],
        [],
      ],
    ];
  }

}
