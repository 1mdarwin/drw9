<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_tools\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Form\RedundantEditableConfigNamesTrait;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Settings form for AdminToolbar Tools.
 *
 * @package Drupal\admin_toolbar_tools\Form
 */
class AdminToolbarToolsSettingsForm extends ConfigFormBase {

  // The editable config names are deduced from the '#config_target' keys.
  use RedundantEditableConfigNamesTrait;

  /**
   * The cache menu instance.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheMenu;

  /**
   * The menu link rebuild manager.
   *
   * @var \Drupal\admin_toolbar_tools\MenuLinkRebuildManager
   */
  protected $menuLinkRebuildManager;

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * {@inheritdoc}
   *
   * @return static
   *   Returns an instance of this plugin.
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->cacheMenu = $container->get('cache.menu');
    $instance->menuLinkRebuildManager = $container->get('admin_toolbar_tools.menu_link_rebuild_manager');
    $instance->moduleHandler = $container->get('module_handler');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'admin_toolbar_tools_settings';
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
   * @see admin_toolbar_tools/config/schema/admin_toolbar_tools.schema.yml
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Use the 'Range' constraint of the configuration schema for the limits.
    /** @var \Drupal\Core\Config\Schema\Mapping $settings_schema */
    $settings_schema = $this->typedConfigManager->get('admin_toolbar_tools.settings');
    $max_bundle_number_constraints = $settings_schema->get('max_bundle_number')
      ->getDataDefinition()
      ->getConstraints();
    $form['max_bundle_number'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum number of bundle sub-menus to display'),
      '#description' => $this->t('Loading a large number of items can cause performance issues.'),
      '#min' => $max_bundle_number_constraints['Range']['min'],
      '#max' => $max_bundle_number_constraints['Range']['max'],
      '#config_target' => 'admin_toolbar_tools.settings:max_bundle_number',
    ];

    // Hide the option to show local tasks if the core toolbar is disabled.
    if ($this->moduleHandler->moduleExists('toolbar')) {
      $form['show_local_tasks'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Enable local tasks display'),
        '#description' => $this->t('Show local tasks such as node edit and delete.'),
        '#config_target' => 'admin_toolbar_tools.settings:show_local_tasks',
      ];
    }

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
    $this->menuLinkRebuildManager->rebuildNow();
  }

}
