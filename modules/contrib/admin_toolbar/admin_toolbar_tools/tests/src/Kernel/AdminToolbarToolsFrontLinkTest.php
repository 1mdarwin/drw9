<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Tests the 'Front page' menu link is not the active link on the front page.
 *
 * Since core issue #1578832, MenuActiveTrail::getActiveLink() loads the menu
 * links with the '<front>' route on the front page, which would make the
 * 'Front page' link the active link of the 'admin' menu.
 *
 * @see https://www.drupal.org/project/drupal/issues/1578832
 * @see https://www.drupal.org/project/admin_toolbar/issues/3634150
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarToolsFrontLinkTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'admin_toolbar_tools',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['system']);
    \Drupal::service('plugin.manager.menu.link')->rebuild();
  }

  /**
   * Tests the 'Front page' link is still defined and points to the root.
   */
  public function testFrontPageLinkDefinition(): void {
    /** @var \Drupal\Core\Menu\MenuLinkManagerInterface $menu_link_manager */
    $menu_link_manager = \Drupal::service('plugin.manager.menu.link');

    $definition = $menu_link_manager->getDefinition('admin_toolbar_tools.help');
    $this->assertSame('admin', $definition['menu_name']);
    $this->assertSame('/', $menu_link_manager->createInstance('admin_toolbar_tools.help')->getUrlObject()->toString());
    // The link must not be returned for the '<front>' route.
    $this->assertCount(0, $menu_link_manager->loadLinksByRoute('<front>', [], 'admin'));
  }

  /**
   * Tests the active link of the 'admin' menu on the front page.
   */
  public function testFrontPageHasNoActiveLink(): void {
    // Use a front page which has no link in the 'admin' menu.
    $this->config('system.site')->set('page.front', '/user/login')->save();
    $this->pushRequest('/user/login', 'user.login');

    $active_link = \Drupal::service('menu.active_trail')->getActiveLink('admin');
    $this->assertNull($active_link?->getPluginId());
  }

  /**
   * Tests the active link of the 'admin' menu is still set on another page.
   */
  public function testActiveLinkOnAdminPage(): void {
    $this->pushRequest('/admin/index', 'system.admin_index');

    $active_link = \Drupal::service('menu.active_trail')->getActiveLink('admin');
    $this->assertSame('system.admin_index', $active_link?->getPluginId());
  }

  /**
   * Pushes a request matching a route on the request stack.
   *
   * @param string $path
   *   The path of the request.
   * @param string $route_name
   *   The name of the route matching the path.
   */
  protected function pushRequest(string $path, string $route_name): void {
    $request = Request::create($path);
    $request->attributes->set('_route', $route_name);
    $request->attributes->set('_route_object', \Drupal::service('router.route_provider')->getRouteByName($route_name));
    $request->attributes->set('_raw_variables', new InputBag());
    $request->setSession(new Session(new MockArraySessionStorage()));
    \Drupal::service('request_stack')->push($request);
  }

}
