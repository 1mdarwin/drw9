<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Constants;

@trigger_error('The ' . __NAMESPACE__ . '\AdminToolbarSearchConstants class is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. Use \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId and \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass instead. See https://www.drupal.org/project/admin_toolbar/issues/3641340', E_USER_DEPRECATED);

/**
 * Constants for the Admin Toolbar Search module.
 *
 * @deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0.
 *   Use \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId and
 *   \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass instead.
 *
 * @see https://www.drupal.org/project/admin_toolbar/issues/3641340
 */
final class AdminToolbarSearchConstants {

  /**
   * HTML IDs used to display the admin toolbar search.
   *
   * @see \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId
   * @see \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass
   *
   * @var array<string, string>
   */
  const ADMIN_TOOLBAR_SEARCH_HTML_IDS = [
    'search_tab' => 'admin-toolbar-search-tab',
    'search_field_tab' => 'admin-toolbar-search-field-tab',
    'search_toolbar_item' => 'toolbar-item-admin-toolbar-search',
    'search_tray' => 'toolbar-item-admin-toolbar-search-tray',
    'search_input' => 'admin-toolbar-search-input',
    'search_field_input' => 'admin-toolbar-search-field-input',
  ];

}
