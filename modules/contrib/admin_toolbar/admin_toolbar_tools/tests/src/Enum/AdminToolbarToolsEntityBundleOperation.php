<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Enum;

/**
 * Entity bundle operation keys, as found in the paths of the extra links.
 *
 * @see \Drupal\Tests\admin_toolbar_tools\Functional\AdminToolbarToolsExtraLinksTest::assertToolbarMenuContentEntityBundleLinks()
 * @see \Drupal\Tests\admin_toolbar_tools\Functional\AdminToolbarToolsExtraLinksTest::assertSearchLinksControllerResponse()
 */
enum AdminToolbarToolsEntityBundleOperation: string {
  // The operations of entity types using 'field_ui' operations.
  case Fields = 'fields';
  case FormDisplay = 'form-display';
  case Display = 'display';
  case Permissions = 'permissions';
  case Delete = 'delete';
  // The operation of entity types using 'menu_ui' operations.
  case AddLink = 'add';

  /**
   * Gets the expected label of the link of the entity bundle operation.
   *
   * @return string
   *   The label displayed for the operation in the admin toolbar.
   */
  public function label(): string {
    return match ($this) {
      self::Fields => 'Manage fields',
      self::FormDisplay => 'Manage form display',
      self::Display => 'Manage display',
      self::Permissions => 'Manage permissions',
      self::Delete => 'Delete',
      self::AddLink => 'Add link',
    };
  }

}
