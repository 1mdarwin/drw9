<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Enum;

/**
 * HTML IDs used for the display of the admin toolbar search.
 *
 * These IDs are used to identify specific elements in the HTML markup generated
 * to display the admin toolbar search tab and tray.
 * The JavaScript and CSS code in the module relies on these IDs to apply styles
 * and behaviors to the correct HTML tags elements.
 *
 * @see admin_toolbar_search_toolbar()
 * @see \Drupal\Tests\admin_toolbar_search\Functional\AdminToolbarSearchSettingsFormTest
 */
enum AdminToolbarSearchHtmlId: string {
  case SearchTab = 'admin-toolbar-search-tab';
  case SearchToolbarItem = 'toolbar-item-admin-toolbar-search';
  case SearchTray = 'toolbar-item-admin-toolbar-search-tray';
  case SearchInput = 'admin-toolbar-search-input';
}
