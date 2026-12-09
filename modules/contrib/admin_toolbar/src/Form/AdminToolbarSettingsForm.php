<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\ConfigTarget;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\RedundantEditableConfigNamesTrait;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\admin_toolbar\Enum\AdminToolbarHoverIntentTimeout;
use Drupal\admin_toolbar\Enum\AdminToolbarStickyBehavior;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Class AdminToolbarSettingsForm. The config form for the admin_toolbar module.
 *
 * @package Drupal\admin_toolbar\Form
 */
class AdminToolbarSettingsForm extends ConfigFormBase {

  // The editable config names are deduced from the '#config_target' keys.
  use RedundantEditableConfigNamesTrait;

  /**
   * The cache menu instance.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheMenu;

  /**
   * The menu link manager instance.
   *
   * @var \Drupal\Core\Menu\MenuLinkManagerInterface
   */
  protected $menuLinkManager;

  /**
   * {@inheritdoc}
   *
   * @return static
   *   Returns an instance of this plugin.
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->cacheMenu = $container->get('cache.menu');
    $instance->menuLinkManager = $container->get('plugin.manager.menu.link');
    return $instance;
  }

  /**
   * {@inheritDoc}
   */
  public function getFormId() {
    return 'admin_toolbar_settings';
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
   * @see config/schema/admin_toolbar.schema.yml
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Add an introduction text to module's settings form.
    $form['settings_form_help_intro'] = [
      '#type' => 'markup',
      '#markup' => $this->t('The Admin Toolbar module provides a better user experience for the default Drupal Toolbar.<br>It is a drop-down menu that allows quicker access to all the administration pages in a more efficient way, with fewer clicks and less scrolling.<br><br>The following settings provide advanced configuration of the sticky, show/hide-toolbar shortcut, and hover-intent toolbar behaviors.'),
    ];

    // Add 'sticky behavior' wrapper as a 'fieldset' so it stays displayed.
    $form['sticky_options_wrapper'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Toolbar sticky behavior'),
    ];
    // Add 'sticky behavior' radio field with options.
    $form['sticky_options_wrapper']['sticky_behavior'] = [
      '#type' => 'radios',
      '#prefix' => $this->t("By default, the Admin Toolbar sticky behavior is <em>enabled</em> so it stays at the top of the browser window when scrolling up or down.<br>Select <em>Disabled</em> to disable Admin Toolbar's sticky behavior so it stays at the top of the page when scrolling up/down and does not follow the browser window."),
      '#options' => AdminToolbarStickyBehavior::asOptions(),
      '#config_target' => 'admin_toolbar.settings:sticky_behavior',
    ];

    // Checkbox field to enable/disable the shortcut for toggling the toolbar.
    $form['sticky_options_wrapper']['enable_toggle_shortcut'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Hide or show the toolbar with the shortcut <strong>Alt</strong> + <strong>p</strong> (macOS: <strong>Option</strong> + <strong>p</strong>)'),
      '#description' => $this->t('If set, the toolbar will be hidden or visible when the user presses the shortcut <strong>Alt</strong> + <strong>p</strong> (macOS: <strong>Option</strong> + <strong>p</strong>).<br>Disable this setting if it conflicts with any existing keyboard configuration.'),
      '#config_target' => 'admin_toolbar.settings:enable_toggle_shortcut',
    ];

    /* Add hoverIntent form settings. */

    // Add hoverIntent behavior wrapper as a 'fieldset' so it stays displayed.
    $form['hoverintent_behavior'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Toolbar hover-intent behavior'),
      '#tree' => TRUE,
    ];

    // Create link to hoverIntent source website.
    $hoverintent_source_link = Link::fromTextAndUrl(
      $this->t('hover intent'),
      Url::fromUri('https://briancherne.github.io/jquery-hoverIntent/', [
        'attributes' => ['target' => '_blank', 'rel' => 'noopener noreferrer'],
      ])
    )->toString();

    // Add enable hoverIntent behavior checkbox.
    $form['hoverintent_behavior']['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable hover intent'),
      '#prefix' => $this->t(
        "Provides a smoother user experience, where only menu items which are paused over are expanded, to avoid accidental activations.<br>Disable @hoverintent_source_link to respond instantly to the pointer position.",
        ['@hoverintent_source_link' => $hoverintent_source_link]
      ),
      '#description' => $this->t('Delay menu activation long enough to establish intent to use the menu.'),
      '#config_target' => 'admin_toolbar.settings:hoverintent_behavior.enabled',
    ];

    // Add hoverIntent timeout field as a select with a range of integer values.
    $timeout_range_values = AdminToolbarHoverIntentTimeout::all();
    $form['hoverintent_behavior']['timeout'] = [
      '#type' => 'select',
      '#title' => $this->t('Hover-intent timeout (ms)'),
      '#field_suffix' => $this->t('milliseconds'),
      '#description' => $this->t('Sets the hover-intent trigger timeout (steps of 250ms).<br>The higher the value, the longer the menu dropdown stays visible after the mouse moves out (default: 500ms).'),
      '#options' => array_combine($timeout_range_values, $timeout_range_values),
      // Display the timeout field if hoverIntent is enabled.
      '#states' => [
        'visible' => [
          ':input[name="hoverintent_behavior[enabled]"]' => ['checked' => TRUE],
        ],
      ],
      '#config_target' => new ConfigTarget(
        'admin_toolbar.settings',
        'hoverintent_behavior.timeout',
        // The select value is a string, but the schema expects an integer.
        toConfig: fn($value) => (int) $value,
      ),
    ];

    /* Add Advanced form settings. */

    // Add 'Advanced settings' wrapper as 'details' so it could be collapsed.
    $form['advanced_settings_wrapper'] = [
      '#type' => 'details',
      '#title' => $this->t('Advanced settings'),
      '#description' => $this->t('Advanced settings for the Admin Toolbar module.'),
      // Collapsed by default.
      '#open' => FALSE,
    ];

    // Add maximum 'Menu depth' select field, with the range of values allowed
    // by the 'Range' constraint of the configuration schema.
    /** @var \Drupal\Core\Config\Schema\Mapping $settings_schema */
    $settings_schema = $this->typedConfigManager->get('admin_toolbar.settings');
    $menu_depth_constraints = $settings_schema->get('menu_depth')
      ->getDataDefinition()
      ->getConstraints();
    $depth_values = range($menu_depth_constraints['Range']['min'], $menu_depth_constraints['Range']['max']);
    $form['advanced_settings_wrapper']['menu_depth'] = [
      '#type' => 'select',
      '#title' => $this->t('Menu depth'),
      '#description' => $this->t('Maximum depth of displayed nested menu items.'),
      '#options' => array_combine($depth_values, $depth_values),
      '#config_target' => 'admin_toolbar.settings:menu_depth',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   *
   * @param array<mixed> $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state.
   *
   * @return void
   *   Nothing to return.
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // The settings are saved by the parent class from the '#config_target'.
    parent::submitForm($form, $form_state);
    $this->cacheMenu->deleteAll();
    $this->menuLinkManager->rebuild();
  }

}
