<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_tools\Hook;

use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\admin_toolbar_tools\AdminToolbarToolsHelper;

/**
 * Hook implementations of the Admin Toolbar Tools module.
 *
 * Drupal versions before 11.1 do not discover the hook classes: The procedural
 * implementations marked with '#[LegacyHook]' in the module file call the
 * methods of this class, which is defined as a service for that purpose.
 *
 * @see https://www.drupal.org/node/3442349
 * @see admin_toolbar_tools.module
 */
final class AdminToolbarToolsHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AdminToolbarToolsHooks object.
   *
   * @param \Drupal\admin_toolbar_tools\AdminToolbarToolsHelper $helper
   *   The Admin Toolbar Tools helper.
   * @param \Drupal\Core\Config\ConfigInstallerInterface $configInstaller
   *   The config installer.
   * @param \Closure $menuLinkRebuildManager
   *   A closure returning the menu link rebuild manager. The service is only
   *   instantiated when a rebuild is requested, since it is not needed by
   *   requests which do not save a tracked entity type.
   * @param \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation
   *   The string translation service.
   */
  public function __construct(
    protected AdminToolbarToolsHelper $helper,
    protected ConfigInstallerInterface $configInstaller,
    protected \Closure $menuLinkRebuildManager,
    TranslationInterface $stringTranslation,
  ) {
    $this->stringTranslation = $stringTranslation;
  }

  /**
   * Implements hook_toolbar().
   *
   * @return array<string, mixed>
   *   The toolbar items of Admin Toolbar Tools.
   */
  #[Hook('toolbar')]
  public function toolbar(): array {
    $items = [];
    $items['admin_toolbar_tools'] = [
      '#type' => 'toolbar_item',
      'tab' => [
        '#type' => 'link',
        '#attributes' => [
          'class' => ['toolbar-icon', 'toolbar-icon-admin-toolbar-tools-help'],
        ],
      ],
      '#attached' => ['library' => ['admin_toolbar_tools/admin_toolbar_tools']],
    ];

    // Toolbar item for primary local tasks.
    $items['admin_toolbar_local_tasks'] = $this->helper->buildLocalTasksToolbar();

    return $items;
  }

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name, RouteMatchInterface $route_match): ?string {
    switch ($route_name) {
      case 'help.page.admin_toolbar_tools':
        $output = '';
        $output .= '<p>';
        $output .= $this->t('The Admin Toolbar Extra Tools module comes packaged with the <a href=":admin-toolbar">Admin Toolbar</a> module and adds functionality to it. The additional functionality is accessed through extra links on the main administration Toolbar. Some links to Admin Toolbar Extra Tools administration pages are located at the bottom of this page.</a>', [':admin-toolbar' => Url::fromRoute('help.page', ['name' => 'admin_toolbar'])->toString()]);
        $output .= '</p>';
        $output .= '<h3>' . $this->t('Uses') . '</h3>';
        $output .= '<p>' . $this->t('To use Admin Toolbar Extra Tools just install it like any other module. There is no other configuration required.') . '</p>';
        return $output;
    }
    return NULL;
  }

  /**
   * Implements hook_entity_insert().
   */
  #[Hook('entity_insert')]
  public function entityInsert(EntityInterface $entity): void {
    $this->requestRebuild($entity);
  }

  /**
   * Implements hook_entity_update().
   */
  #[Hook('entity_update')]
  public function entityUpdate(EntityInterface $entity): void {
    $this->requestRebuild($entity);
  }

  /**
   * Implements hook_entity_delete().
   */
  #[Hook('entity_delete')]
  public function entityDelete(EntityInterface $entity): void {
    $this->requestRebuild($entity);
  }

  /**
   * Implements hook_form_FORM_ID_alter() for 'project_browser_settings'.
   *
   * @param array<string, mixed> $form
   *   The form to alter.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The current state of the form.
   */
  #[Hook('form_project_browser_settings_alter')]
  public function formProjectBrowserSettingsAlter(array &$form, FormStateInterface $form_state): void {
    // Project browser settings form: Add a submit handler to rebuild menu
    // items.
    $form['#submit'][] = 'admin_toolbar_tools_project_browser_settings_submit';
  }

  /**
   * Requests a menu link rebuild when the entity is of a tracked type.
   *
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity that was inserted, updated or deleted.
   */
  protected function requestRebuild(EntityInterface $entity): void {
    // Skip rebuild during config sync because rebuild should
    // always be a post-sync step.
    if ($this->configInstaller->isSyncing()) {
      return;
    }
    $entities = $this->helper->getRebuildEntityTypes();
    if (in_array($entity->getEntityTypeId(), $entities)) {
      ($this->menuLinkRebuildManager)()->requestRebuild();
    }
  }

}
