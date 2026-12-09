<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_tools\Constants;

@trigger_error('The ' . __NAMESPACE__ . '\AdminToolbarToolsConstants class is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. There is no replacement. See https://www.drupal.org/project/admin_toolbar/issues/3641340', E_USER_DEPRECATED);

/**
 * Constants for the admin_toolbar_tools module.
 *
 * @deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0.
 *   There is no replacement: the constants were only used by the tests of the
 *   module.
 *
 * @see https://www.drupal.org/project/admin_toolbar/issues/3641340
 */
final class AdminToolbarToolsConstants {

  /**
   * CSS classes used by default for testing all the added extra links.
   *
   * @var string
   */
  const ADMIN_TOOLBAR_TOOLS_EXTRA_LINKS_TEST_CSS_CLASSES = 'toolbar-icon toolbar-icon-admin-toolbar-tools-extra-links';

  /**
   * An array of operation labels for entity bundles.
   *
   * @var array<string>
   */
  const ENTITY_BUNDLE_OPERATIONS_LABELS = [
    // The operation labels for entity types using 'field_ui' operations.
    'fields' => 'Manage fields',
    'form-display' => 'Manage form display',
    'display' => 'Manage display',
    'permissions' => 'Manage permissions',
    'delete' => 'Delete',
    // The operation labels for entity types using 'menu_ui' operations.
    'add' => 'Add link',
  ];

}
