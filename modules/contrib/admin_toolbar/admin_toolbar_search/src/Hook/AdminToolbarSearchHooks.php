<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Hook;

use Drupal\Component\Utility\NestedArray;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass;
use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId;

/**
 * Hook implementations of the Admin Toolbar Search module.
 *
 * Drupal versions before 11.1 do not discover the hook classes: The procedural
 * implementations marked with '#[LegacyHook]' in the module file call the
 * methods of this class, which is defined as a service for that purpose.
 *
 * @see https://www.drupal.org/node/3442349
 * @see admin_toolbar_search.module
 */
final class AdminToolbarSearchHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AdminToolbarSearchHooks object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation
   *   The string translation service.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected AccountInterface $currentUser,
    TranslationInterface $stringTranslation,
  ) {
    $this->stringTranslation = $stringTranslation;
  }

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name): ?string {
    switch ($route_name) {
      // Main user documentation page for the Admin Toolbar Search module.
      case 'help.page.admin_toolbar_search':
        $output = '';
        $output .= '<h3>' . $this->t('About') . '</h3>';
        $output .= '<p>' . $this->t('Type text to quickly search for menu links in the Admin Toolbar!<br>') . '</p>';
        $output .= '<p>' . $this->t('The Admin Toolbar Search module adds an easy-to-use JS autocomplete filter of the links in the Administration menu.<br>It is very convenient for finding quickly an administration configuration page without knowing where its menu link could be in the Administration dropdown menu or the organization of the site.') . '</p>';
        $output .= '<p>' . $this->t('Hold the Ctrl or Cmd key while selecting a search result to open the link in a new tab, or the Shift key to open it in a new window.') . '</p>';

        return $output;
    }
    return NULL;
  }

  /**
   * Implements hook_toolbar().
   *
   * Inject the admin toolbar search JS autocomplete text field in the Toolbar
   * directly as a toolbar item or as a menu item tab with a tray
   * ('display_menu_item'). Add the necessary CSS classes, HTML IDs and load
   * required JS libraries and settings.
   *
   * The autocomplete search field is always loaded with a menu item tab and
   * tray, but if the 'display_menu_item' setting is disabled, the search field
   * is also added directly in the toolbar as a separate toolbar item.
   * The default search tab is then hidden or displayed with CSS styles when the
   * toolbar width is below '769px', to support mobile devices.
   *
   * In other words, support for smaller devices is not provided by the module,
   * but by Drupal core.
   *
   * @return array<string, mixed>
   *   The toolbar items of the search.
   *
   * @see admin_toolbar_search/css/admin_toolbar_search.css
   * @see admin_toolbar_search/js/admin_toolbar_search.js
   */
  #[Hook('toolbar')]
  public function toolbar(): array {
    // Load the admin toolbar search only if the user has the required
    // permission.
    if (!$this->currentUser->hasPermission('use admin toolbar search')) {
      return [];
    }
    // Check if the Admin Toolbar Tools module is enabled to load extra links.
    $admin_toolbar_tools_enabled = $this->moduleHandler->moduleExists('admin_toolbar_tools');

    // Load the Admin Toolbar Search settings from the configuration.
    $admin_toolbar_search_settings = $this->configFactory->get('admin_toolbar_search.settings');
    // Get the 'display_menu_item' setting to determine if the search field is
    // displayed directly in the toolbar or in a tray under a menu item tab.
    $display_menu_item = $admin_toolbar_search_settings->get('display_menu_item');
    // Admin Toolbar Search field default label, title and placeholder text.
    $search_field_title = $this->t('Search');
    $search_field_placeholder = $this->t('Search for menu links');
    $search_field_title_attribute = $this->t('Type text to search for menu links in the admin toolbar.');

    // Ensure the toolbar items are rebuilt when the user permissions or
    // module's settings change and keep the render arrays cached.
    $toolbar_search_item_cache = [
      'contexts' => [
        'user.permissions',
      ],
      'tags' => [
        'config:admin_toolbar_search.settings',
      ],
    ];
    // Render array of properties for the admin toolbar search JS autocomplete
    // input text field.
    $admin_toolbar_search_field = [
      'admin_toolbar_search' => [
        // Define a form element of type 'search' to get HTML5 features.
        '#type' => 'search',
        // Set field HTML attributes: ID, label, title, placeholder text, size.
        '#id' => AdminToolbarSearchHtmlId::SearchInput->value,
        '#title' => $search_field_title,
        '#placeholder' => $search_field_placeholder,
        '#attributes' => [
          'title' => $search_field_title_attribute,
        ],
        // Default size of the search input field when displayed in the tray.
        // The size is reduced when displayed directly in the toolbar.
        '#size' => 60,
      ],
    ];

    // Add the admin toolbar search as a toolbar item render array.
    $items['admin_toolbar_search'] = [
      '#type' => 'toolbar_item',
      'tab' => [
        // Render array of properties for the admin search tab menu link, when
        // it is *not* displayed directly in the toolbar or as a fallback for
        // mobile.
        '#type' => 'link',
        '#title' => $search_field_title,
        // Since the search field is handled with JS, there is no link url for
        // the tab, so a simple 'span' element could be used instead.
        '#url' => Url::fromRoute('<nolink>'),
        '#attributes' => [
          'class' => [
            // Ensures compatibility with Drupal core toolbar styles for the
            // search tab magnifying glass icon.
            'toolbar-icon',
          ],
        ],
      ],
      // Move the search tab to the end of the toolbar items, by default.
      '#weight' => 110,
      // Set the ID of the HTML element wrapping the toolbar item.
      '#wrapper_attributes' => [
        'id' => AdminToolbarSearchHtmlId::SearchTab->value,
      ],
      // Load the required JS library and settings by default.
      '#attached' => [
        'library' => [
          'admin_toolbar_search/admin_toolbar_search',
        ],
        // Add settings to determine if extra links should be loaded via AJAX
        // and if the selected links should be opened in a new tab.
        'drupalSettings' => [
          'adminToolbarSearch' => [
            'loadExtraLinks' => $admin_toolbar_tools_enabled,
            'openResultsInNewTab' => (bool) $admin_toolbar_search_settings->get('open_results_in_new_tab'),
          ],
        ],
      ],
      // Set the cache metadata for the administration search toolbar item.
      '#cache' => $toolbar_search_item_cache,
    ];

    // Add the keyboard shortcut library if enabled
    // ('enable_keyboard_shortcut').
    if ($admin_toolbar_search_settings->get('enable_keyboard_shortcut')) {
      $items['admin_toolbar_search']['#attached']['library'][] = 'admin_toolbar_search/admin_toolbar_search.keyboard_shortcut';

      // Add the keyboard shortcut label to the search field placeholder and
      // title attributes.
      $search_keyboard_shortcut_label = $this->t('Alt + a');
      $admin_toolbar_search_field['admin_toolbar_search']['#placeholder'] .= ' (' . $search_keyboard_shortcut_label . ')';
      $admin_toolbar_search_field['admin_toolbar_search']['#attributes']['title'] = $this->t('Keyboard shortcut: @shortcut_label', [
        '@shortcut_label' => $search_keyboard_shortcut_label,
      ]);
    }

    // The search field is always displayed in a specific tray under the
    // 'Search' tab menu item. This tab is hidden or shown with CSS styles
    // depending on the toolbar width breakpoint and the 'display_menu_item'
    // setting.
    $items['admin_toolbar_search']['tray'] = $admin_toolbar_search_field;

    // Add the autocomplete search field directly in the toolbar by default, as
    // a toolbar item ('display_menu_item:false').
    if (!$display_menu_item) {
      // The search field is displayed directly in the Toolbar without a tray.
      // The field has no HTML ID, only CSS classes, since some themes (Gin)
      // render the toolbar items twice, which would duplicate the ID.
      $admin_toolbar_search_toolbar_field = $admin_toolbar_search_field;
      unset($admin_toolbar_search_toolbar_field['admin_toolbar_search']['#id']);
      $items['admin_toolbar_search_field'] = [
        '#type' => 'toolbar_item',
        // Display the search field directly in the toolbar tab: Modify the
        // search field properties for the toolbar item by merging the new
        // options with the existing ones.
        'tab' => NestedArray::mergeDeep($admin_toolbar_search_toolbar_field, [
          'admin_toolbar_search' => [
            // Reduce the size and hide the label of the search input field.
            '#size' => 30,
            '#title_display' => 'invisible',
            '#attributes' => [
              'class' => [
                AdminToolbarSearchCssClass::SearchFieldInput->value,
              ],
              // The hidden label cannot be linked to the field without an ID.
              'aria-label' => $search_field_title,
            ],
          ],
        ]),
        // The search field toolbar item should be right before the main search
        // tab so it stays at the same position when the tab is hidden or shown.
        '#weight' => $items['admin_toolbar_search']['#weight'] - 1,
        // Set the CSS class of the HTML element wrapping the toolbar item.
        '#wrapper_attributes' => [
          'class' => [
            AdminToolbarSearchCssClass::SearchFieldTab->value,
          ],
        ],
        // Set the cache metadata for the admin search field toolbar item.
        '#cache' => $toolbar_search_item_cache,
      ];
    }

    return $items;
  }

}
