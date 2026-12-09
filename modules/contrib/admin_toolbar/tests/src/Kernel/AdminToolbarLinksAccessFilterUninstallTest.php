<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update uninstalling the deprecated Links Access Filter module.
 *
 * @see admin_toolbar_update_8006()
 * @see https://www.drupal.org/project/admin_toolbar/issues/3463291
 *
 * @group admin_toolbar
 */
#[Group('admin_toolbar')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarLinksAccessFilterUninstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'breakpoint',
    'toolbar',
    'admin_toolbar',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    // Required to uninstall modules, which deletes the module's user data.
    $this->installSchema('user', ['users_data']);
  }

  /**
   * Tests the update hook uninstalls the module, only if it is installed.
   */
  public function testUpdateUninstallsLinksAccessFilter(): void {
    // The deprecated module does not support Drupal 12, so it cannot be
    // installed there and there is nothing for the update hook to uninstall.
    if (!empty(\Drupal::service('extension.list.module')->get('admin_toolbar_links_access_filter')->info['core_incompatible'])) {
      $this->markTestSkipped('The Admin Toolbar Links Access Filter module is not compatible with this version of Drupal core.');
    }

    \Drupal::service('module_installer')->install(['admin_toolbar_links_access_filter']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('admin_toolbar_links_access_filter'));

    \Drupal::moduleHandler()->loadInclude('admin_toolbar', 'install');
    admin_toolbar_update_8006();
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('admin_toolbar_links_access_filter'));

    // The update does nothing if the module is not installed.
    admin_toolbar_update_8006();
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('admin_toolbar_links_access_filter'));
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('admin_toolbar'));
  }

}
