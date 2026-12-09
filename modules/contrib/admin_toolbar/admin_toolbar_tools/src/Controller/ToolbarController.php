<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_tools\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;

/**
 * Controller for AdminToolbar Tools.
 *
 * @package Drupal\admin_toolbar_tools\Controller
 */
class ToolbarController extends ControllerBase {

  /**
   * A cron instance.
   *
   * @var \Drupal\Core\CronInterface
   */
  protected $cron;

  /**
   * The menu link rebuild manager.
   *
   * @var \Drupal\admin_toolbar_tools\MenuLinkRebuildManager
   */
  protected $menuLinkRebuildManager;

  /**
   * A context link manager instance.
   *
   * @var \Drupal\Core\Menu\ContextualLinkManager
   */
  protected $contextualLinkManager;

  /**
   * A local task manager instance.
   *
   * @var \Drupal\Core\Menu\LocalTaskManager
   */
  protected $localTaskLinkManager;

  /**
   * A local action manager instance.
   *
   * @var \Drupal\Core\Menu\LocalActionManager
   */
  protected $localActionLinkManager;

  /**
   * A cache backend interface instance.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheRender;

  /**
   * A request stack symfony instance.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * A plugin cache clear instance.
   *
   * @var \Drupal\Core\Plugin\CachedDiscoveryClearerInterface
   */
  protected $pluginCacheClearer;

  /**
   * The cache menu instance.
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface
   */
  protected $cacheMenu;

  /**
   * A TwigEnvironment instance.
   *
   * @var \Drupal\Core\Template\TwigEnvironment
   */
  protected $twig;

  /**
   * The search theme.registry service.
   *
   * @var \Drupal\Core\Theme\Registry
   */
  protected $themeRegistry;

  /**
   * The cache tags invalidator.
   *
   * @var \Drupal\Core\Cache\CacheTagsInvalidatorInterface
   */
  protected $cacheTagsInvalidator;

  /**
   * The CSS asset collection optimizer service.
   *
   * @var \Drupal\Core\Asset\AssetCollectionOptimizerInterface
   */
  protected $cssCollectionOptimizer;

  /**
   * The JavaScript asset collection optimizer service.
   *
   * @var \Drupal\Core\Asset\AssetCollectionOptimizerInterface
   */
  protected $jsCollectionOptimizer;

  /**
   * The asset query string service.
   *
   * @var \Drupal\Core\Asset\AssetQueryStringInterface
   */
  protected $assetQueryString;

  /**
   * The memory cache, if the service is available (core:11.5 and above).
   *
   * @var \Drupal\Core\Cache\CacheBackendInterface|null
   */
  protected $cacheMemory;

  /**
   * The router builder.
   *
   * @var \Drupal\Core\Routing\RouteBuilderInterface
   */
  protected $routerBuilder;

  /**
   * The Views route subscriber, if the Views module is enabled.
   *
   * @var \Drupal\views\EventSubscriber\RouteSubscriber|null
   */
  protected $viewsRouteSubscriber;

  /**
   * The block plugin manager, if the Block module is enabled.
   *
   * @var \Drupal\Component\Plugin\Discovery\CachedDiscoveryInterface|null
   */
  protected $blockManager;

  /**
   * {@inheritdoc}
   *
   * Do not use autowiring ('AutowireTrait') for this class: some services are
   * optional ('cache.memory' only exists in core 11.3 and above, Views and
   * Block may not be installed), but before core 10.5 and 11.2 the autowiring
   * of 'AutowireTrait::create()' throws an exception on missing services,
   * even for nullable arguments. This can be revisited once these versions are
   * no longer supported.
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->cron = $container->get('cron');
    $instance->menuLinkRebuildManager = $container->get('admin_toolbar_tools.menu_link_rebuild_manager');
    $instance->contextualLinkManager = $container->get('plugin.manager.menu.contextual_link');
    $instance->localTaskLinkManager = $container->get('plugin.manager.menu.local_task');
    $instance->localActionLinkManager = $container->get('plugin.manager.menu.local_action');
    $instance->cacheRender = $container->get('cache.render');
    $instance->requestStack = $container->get('request_stack');
    $instance->pluginCacheClearer = $container->get('plugin.cache_clearer');
    $instance->cacheMenu = $container->get('cache.menu');
    $instance->twig = $container->get('twig');
    $instance->themeRegistry = $container->get('theme.registry');
    $instance->cacheTagsInvalidator = $container->get('cache_tags.invalidator');
    $instance->cssCollectionOptimizer = $container->get('asset.css.collection_optimizer');
    $instance->jsCollectionOptimizer = $container->get('asset.js.collection_optimizer');
    $instance->assetQueryString = $container->get('asset.query_string');
    $instance->routerBuilder = $container->get('router.builder');
    // Services that might not exist, depending on the core version or the
    // enabled modules.
    $instance->cacheMemory = $container->get('cache.memory', ContainerInterface::NULL_ON_INVALID_REFERENCE);
    $instance->viewsRouteSubscriber = $container->get('views.route_subscriber', ContainerInterface::NULL_ON_INVALID_REFERENCE);
    $instance->blockManager = $container->get('plugin.manager.block', ContainerInterface::NULL_ON_INVALID_REFERENCE);

    return $instance;
  }

  /**
   * Reload the previous page.
   *
   * @return string
   *   The URL to redirect to.
   *
   * @deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0.
   *   There is no replacement.
   *
   * @see https://www.drupal.org/project/admin_toolbar/issues/3641340
   */
  public function reloadPage() {
    @trigger_error(__METHOD__ . '() is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. There is no replacement. See https://www.drupal.org/project/admin_toolbar/issues/3641340', E_USER_DEPRECATED);
    $request = $this->requestStack->getCurrentRequest();
    if ($request->server->get('HTTP_REFERER')) {
      return $request->server->get('HTTP_REFERER');
    }
    else {
      return base_path();
    }
  }

  /**
   * Add a success status message and reload the previous page.
   *
   * @param \Drupal\Core\StringTranslation\TranslatableMarkup $success_message
   *   The success message to display.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  private function addMessageAndRedirectResponse(TranslatableMarkup $success_message): RedirectResponse {
    $this->messenger()->addMessage($success_message);

    // Get the previous page URL to redirect to.
    $target_page = $this->requestStack->getCurrentRequest()->server->get('HTTP_REFERER') ??
      base_path();
    return new RedirectResponse($target_page);
  }

  /**
   * Flushes all caches.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushAll(): RedirectResponse {
    drupal_flush_all_caches();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('All caches cleared.'));
  }

  /**
   * Flushes css and javascript caches.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushJsCss(): RedirectResponse {
    $this->cacheTagsInvalidator->invalidateTags(['library_info']);
    $this->cssCollectionOptimizer->deleteAll();
    $this->jsCollectionOptimizer->deleteAll();
    $this->assetQueryString->reset();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('CSS and JavaScript cache cleared.'));
  }

  /**
   * Flushes plugins caches.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushPlugins(): RedirectResponse {
    $this->pluginCacheClearer->clearCachedDefinitions();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Plugins cache cleared.'));
  }

  /**
   * Resets all static caches.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushStatic(): RedirectResponse {
    if (floatval(\Drupal::VERSION) >= 11.5) {
      $this->cacheMemory?->deleteAll();
    }
    else {
      // Deprecated in core:11.5 and removed in core:13: called as a string
      // callable so static analysis does not report it on newer versions.
      \call_user_func('drupal_static_reset');
    }

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Static cache cleared.'));
  }

  /**
   * Clears all cached menu data.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushMenu(): RedirectResponse {
    $this->cacheMenu->deleteAll();
    $this->menuLinkRebuildManager->rebuildNow();
    $this->contextualLinkManager->clearCachedDefinitions();
    $this->localTaskLinkManager->clearCachedDefinitions();
    $this->localActionLinkManager->clearCachedDefinitions();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Routing and links cache cleared.'));
  }

  /**
   * Clears all cached views data.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushViews(): RedirectResponse {
    if (floatval(\Drupal::VERSION) >= 11.5) {
      // Same as '\Drupal\views\Views::invalidateCache()', which does not exist
      // on older versions, then the same as the deprecated function did.
      $this->cacheTagsInvalidator->invalidateTags(['views_data']);
      $this->moduleHandler()->invokeAll('views_invalidate_cache');
      // Require a routes rebuild and reset the Views route subscriber.
      $this->routerBuilder->setRebuildNeeded();
      $this->viewsRouteSubscriber?->reset();
      // Update the block derivatives of the views.
      $this->blockManager?->clearCachedDefinitions();
    }
    else {
      // Deprecated in core:11.5 and removed in core:13: called as a string
      // callable so static analysis does not report it on newer versions.
      \call_user_func('views_invalidate_cache');
    }

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Views cache cleared.'));
  }

  /**
   * Clears the twig cache.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function flushTwig(): RedirectResponse {
    $this->twig->invalidate();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Twig cache cleared.'));
  }

  /**
   * Run the cron.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function runCron(): RedirectResponse {
    $this->cron->run();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Cron ran successfully.'));
  }

  /**
   * Clear the rendered cache.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function cacheRender(): RedirectResponse {
    $this->cacheRender->deleteAll();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Render cache cleared.'));
  }

  /**
   * Rebuild the theme registry.
   *
   * @return \Symfony\Component\HttpFoundation\RedirectResponse
   *   A redirect response to the previous page.
   */
  public function themeRebuild(): RedirectResponse {
    $this->themeRegistry->reset();

    // Add a success message and redirect to the previous page.
    return $this->addMessageAndRedirectResponse($this->t('Theme registry rebuilt.'));
  }

}
