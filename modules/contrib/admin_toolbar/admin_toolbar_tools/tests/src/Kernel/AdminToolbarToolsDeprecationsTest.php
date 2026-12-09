<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Kernel;

use Drupal\admin_toolbar_tools\Constants\AdminToolbarToolsConstants;
use Drupal\admin_toolbar_tools\Controller\ToolbarController;
use Drupal\KernelTests\KernelTestBase;
use Drupal\Tests\admin_toolbar_tools\Enum\AdminToolbarToolsCssClass;
use Drupal\Tests\admin_toolbar_tools\Enum\AdminToolbarToolsEntityBundleOperation;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the deprecated code of Admin Toolbar Tools kept for compatibility.
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 * @group legacy
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[Group('legacy')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
final class AdminToolbarToolsDeprecationsTest extends KernelTestBase {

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
   * Tests the deprecated constants still return the same values.
   */
  public function testDeprecatedConstants(): void {
    // The deprecation is triggered when the class is loaded. The constants are
    // read by reflection, so their values are not known by static analysis.
    $constants = [];
    $deprecations = $this->collectDeprecations(static function () use (&$constants): void {
      $constants = (new \ReflectionClass(AdminToolbarToolsConstants::class))->getConstants();
    });
    $this->assertSame(['The Drupal\admin_toolbar_tools\Constants\AdminToolbarToolsConstants class is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. There is no replacement. See https://www.drupal.org/project/admin_toolbar/issues/3641340'], $deprecations);

    $labels = [];
    foreach (AdminToolbarToolsEntityBundleOperation::cases() as $operation) {
      $labels[$operation->value] = $operation->label();
    }
    $this->assertSame([
      'ADMIN_TOOLBAR_TOOLS_EXTRA_LINKS_TEST_CSS_CLASSES' => AdminToolbarToolsCssClass::ExtraLinks->value,
      'ENTITY_BUNDLE_OPERATIONS_LABELS' => $labels,
    ], $constants);
  }

  /**
   * Tests the deprecated library still loads the styles of the module.
   */
  public function testDeprecatedLibrary(): void {
    $library = [];
    $deprecations = $this->collectDeprecations(function () use (&$library): void {
      $library = $this->container->get('library.discovery')->getLibraryByName('admin_toolbar_tools', 'toolbar.icon');
    });
    $this->assertContains('The "admin_toolbar_tools/toolbar.icon" asset library is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. Use the admin_toolbar_tools/admin_toolbar_tools library instead. See https://www.drupal.org/project/admin_toolbar/issues/3641340', $deprecations);
    $this->assertSame(['admin_toolbar_tools/admin_toolbar_tools'], $library['dependencies']);
  }

  /**
   * Tests the deprecated method still returns the URL of the previous page.
   */
  public function testDeprecatedReloadPage(): void {
    $request = $this->container->get('request_stack')->getCurrentRequest();
    $controller = ToolbarController::create($this->container);

    // Without a referrer, the base path of the site is returned.
    $url = NULL;
    $deprecations = $this->collectDeprecations(static function () use ($controller, &$url): void {
      $url = $controller->reloadPage();
    });
    $this->assertSame(['Drupal\admin_toolbar_tools\Controller\ToolbarController::reloadPage() is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. There is no replacement. See https://www.drupal.org/project/admin_toolbar/issues/3641340'], $deprecations);
    $this->assertSame(base_path(), $url);

    $request->server->set('HTTP_REFERER', 'http://example.com/previous-page');
    $this->collectDeprecations(static function () use ($controller, &$url): void {
      $url = $controller->reloadPage();
    });
    $this->assertSame('http://example.com/previous-page', $url);
  }

  /**
   * Collects the deprecation messages triggered by a callback.
   *
   * The methods to expect deprecations differ between the supported versions
   * of PHPUnit, so the messages are collected with an error handler instead.
   *
   * @param callable $callback
   *   The callback triggering the deprecations.
   *
   * @return string[]
   *   The deprecation messages triggered by the callback.
   */
  private function collectDeprecations(callable $callback): array {
    $deprecations = new \ArrayObject();
    set_error_handler(static function (int $severity, string $message) use ($deprecations): bool {
      $deprecations->append($message);
      return TRUE;
    }, E_USER_DEPRECATED);
    try {
      $callback();
    }
    finally {
      restore_error_handler();
    }
    return $deprecations->getArrayCopy();
  }

}
