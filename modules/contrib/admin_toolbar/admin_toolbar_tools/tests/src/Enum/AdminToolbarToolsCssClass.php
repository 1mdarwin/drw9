<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Enum;

/**
 * CSS classes used for testing the links of Admin Toolbar Tools.
 *
 * @see \Drupal\Tests\admin_toolbar_tools\Traits\AdminToolbarToolsEntityCreationTrait::setUp()
 * @see \Drupal\Tests\admin_toolbar_tools\Functional\AdminToolbarToolsExtraLinksCustomTest::setUp()
 */
enum AdminToolbarToolsCssClass: string {
  // The CSS classes used by default for testing all the added extra links.
  case ExtraLinks = 'toolbar-icon toolbar-icon-admin-toolbar-tools-extra-links';
}
