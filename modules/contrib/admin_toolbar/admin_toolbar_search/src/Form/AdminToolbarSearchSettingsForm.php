<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\RedundantEditableConfigNamesTrait;

/**
 * Configure Admin Toolbar Search settings for this site.
 */
class AdminToolbarSearchSettingsForm extends ConfigFormBase {

  // The editable config names are deduced from the '#config_target' keys.
  use RedundantEditableConfigNamesTrait;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'admin_toolbar_search_admin_toolbar_search_settings';
  }

  /**
   * {@inheritdoc}
   *
   * @param array<string, mixed> $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return array<string, mixed>
   *   The form array with the form elements.
   *
   * @see admin_toolbar_search/config/schema/admin_toolbar_search.schema.yml
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Checkbox field to control the display of the search input as a menu item.
    $form['display_menu_item'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Display the search input as a menu item.'),
      '#description' => $this->t("If set, instead of displaying a text input field, it displays a menu item in the toolbar so the user has to click on it to toggle the search input."),
      '#config_target' => 'admin_toolbar_search.settings:display_menu_item',
    ];
    // Checkbox field to enable/disable the keyboard shortcut.
    $form['enable_keyboard_shortcut'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable keyboard shortcut (Alt + a)'),
      '#description' => $this->t('If set, the search input will be focused when the user presses the keys: "Alt + a".<br>Disable this setting if it conflicts with any existing keyboard configuration.'),
      '#config_target' => 'admin_toolbar_search.settings:enable_keyboard_shortcut',
    ];
    // Checkbox field to open the selected search results in a new tab.
    $form['open_results_in_new_tab'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open search results in a new tab'),
      '#description' => $this->t('If set, selecting a search result opens the link in a new tab.<br>Regardless of this setting, selecting a result while holding the Ctrl or Cmd key opens it in a new tab, and with the Shift key, in a new window (depending on the browser).<br>Note: Links opening in a new tab can be disorienting for some users, such as screen reader users.'),
      '#config_target' => 'admin_toolbar_search.settings:open_results_in_new_tab',
    ];
    return parent::buildForm($form, $form_state);
  }

}
