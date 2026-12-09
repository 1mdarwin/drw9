<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\Kernel;

use Drupal\admin_toolbar_search\Controller\AdminToolbarSearchController;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the autowired service and controller of Admin Toolbar Search.
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarSearchAutowiringTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'breakpoint',
    'toolbar',
    'admin_toolbar',
    'admin_toolbar_search',
  ];

  /**
   * Tests the search links service and the controller are autowired.
   */
  public function testAutowiring(): void {
    $search_links = \Drupal::service('admin_toolbar_search.search_links');

    $controller = \Drupal::service('class_resolver')->getInstanceFromDefinition(AdminToolbarSearchController::class);
    $this->assertSame($search_links, (new \ReflectionProperty($controller, 'links'))->getValue($controller));
  }

}
