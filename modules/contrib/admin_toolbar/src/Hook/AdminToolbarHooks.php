<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslationInterface;
use Drupal\Core\Url;
use Drupal\admin_toolbar\Enum\AdminToolbarStickyBehavior;
use Drupal\admin_toolbar\Render\Element\AdminToolbar;

/**
 * Hook implementations of the Admin Toolbar module.
 *
 * Drupal versions before 11.1 do not discover the hook classes: The procedural
 * implementations marked with '#[LegacyHook]' in the module file call the
 * methods of this class, which is defined as a service for that purpose.
 *
 * @see https://www.drupal.org/node/3442349
 * @see admin_toolbar.module
 */
final class AdminToolbarHooks {

  use StringTranslationTrait;

  /**
   * Constructs an AdminToolbarHooks object.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   The config factory.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\StringTranslation\TranslationInterface $stringTranslation
   *   The string translation service.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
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
      case 'help.page.admin_toolbar':
        $variables = [
          ':toolbar' => Url::fromRoute('help.page', ['name' => 'toolbar'])->toString(),
          ':automated_cron' => ($this->moduleHandler->moduleExists('automated_cron')) ? Url::fromRoute('help.page', ['name' => 'automated_cron'])->toString() : '#',
        ];
        $output = '';
        $output .= '<h3>' . $this->t('About') . '</h3>';
        $output .= '<p>' . $this->t('The Admin Toolbar module enhances the <a href=":toolbar">Toolbar</a> module by providing fast access to all the administrative links at the top of your site. Admin Toolbar remains a very "lightweight" module by closely integrating with all Toolbar functionality. It can be used in conjunction with all the sub modules included on Admin Toolbar, for quick access to system commands such as Flush all caches, <a href=":automated_cron">Run cron</a>, Run Updates, etc.', $variables) . '</p>';
        $output .= '<h3>' . $this->t('Uses') . '</h3>';
        $output .= '<p>' . $this->t('The Admin Toolbar greatly improves the user experience for those who regularly interact with the site Toolbar by providing fast, full access to all links in the site Toolbar without having to click to get there.') . '</p>';
        return $output;
    }
    return NULL;
  }

  /**
   * Implements hook_toolbar_alter().
   *
   * @param array<string, mixed> $items
   *   The toolbar items, to be altered.
   */
  #[Hook('toolbar_alter')]
  public function toolbarAlter(array &$items): void {
    $items['administration']['tray']['toolbar_administration']['#pre_render'] = [
      [AdminToolbar::class, 'preRenderTray'],
    ];
    $admin_toolbar_config = $this->configFactory->get('admin_toolbar.settings');
    $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.tree';

    // Add sticky behavior libraries based on the configuration.
    $sticky_behavior = AdminToolbarStickyBehavior::tryFrom((string) $admin_toolbar_config->get('sticky_behavior')) ?? AdminToolbarStickyBehavior::Enabled;
    switch ($sticky_behavior) {
      case AdminToolbarStickyBehavior::Disabled:
        $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.disable_sticky';
        break;

      case AdminToolbarStickyBehavior::HideOnScrollDown:
        $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.sticky_behavior';
        break;

      default:
        break;
    }
    // Add the hoverIntent behavior library if enabled.
    $hoverintent_behavior = $admin_toolbar_config->get('hoverintent_behavior');
    if (!empty($hoverintent_behavior['enabled'])) {
      // Use the hoverIntent plugin library.
      $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.tree.hoverintent';
      // Add the configured hoverIntent settings values to the toolbar JS.
      $items['administration']['#attached']['drupalSettings']['hoverIntentTimeout'] = $hoverintent_behavior['timeout'];
    }
    else {
      // Use default Admin Toolbar hover library.
      $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.tree.hover';
    }

    // Add the toggle toolbar keyboard shortcut library if enabled.
    if ($admin_toolbar_config->get('enable_toggle_shortcut')) {
      $items['administration']['#attached']['library'][] = 'admin_toolbar/toolbar.toggle_shortcut';
    }
  }

}
