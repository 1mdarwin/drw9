<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Kernel;

use Drupal\admin_toolbar_tools\Controller\ToolbarController;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the autowired services and the controller of Admin Toolbar Tools.
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarToolsAutowiringTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'breakpoint',
    'toolbar',
    'admin_toolbar',
    'admin_toolbar_tools',
  ];

  /**
   * Tests the services are autowired and registered as expected.
   */
  public function testServices(): void {
    // The services are created with their autowired dependencies.
    \Drupal::service('admin_toolbar_tools.helper');

    // The pending rebuild is flushed at the end of the request, even without a
    // response (CLI): autoconfiguration does not tag destructable services.
    $this->assertContains('admin_toolbar_tools.menu_link_rebuild_manager', \Drupal::getContainer()->getParameter('kernel.destructable_services'));
  }

  /**
   * Tests the controller is created, without the Views and Block modules.
   */
  public function testToolbarControllerCreate(): void {
    $controller = \Drupal::service('class_resolver')->getInstanceFromDefinition(ToolbarController::class);

    // The optional memory cache is the 'memory' bin and not the default one.
    if (floatval(\Drupal::VERSION) >= 11.5) {
      $cache_memory = (new \ReflectionProperty($controller, 'cacheMemory'))->getValue($controller);
      $this->assertSame(\Drupal::service('cache.memory'), $cache_memory);
    }
    // The Views route subscriber is not available without the Views module.
    $this->assertNull((new \ReflectionProperty($controller, 'viewsRouteSubscriber'))->getValue($controller));
  }

}
