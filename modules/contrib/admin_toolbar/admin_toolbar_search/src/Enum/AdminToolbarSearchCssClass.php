<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Enum;

/**
 * CSS classes used to display the admin toolbar search field in the toolbar.
 *
 * Classes are used instead of HTML IDs, since some themes (Gin) render the
 * toolbar twice, which would duplicate the IDs in the document.
 *
 * @see admin_toolbar_search_toolbar()
 * @see \Drupal\Tests\admin_toolbar_search\Functional\AdminToolbarSearchSettingsFormTest
 */
enum AdminToolbarSearchCssClass: string {
  case SearchFieldTab = 'admin-toolbar-search-field-tab';
  case SearchFieldInput = 'admin-toolbar-search-field-input';
}
