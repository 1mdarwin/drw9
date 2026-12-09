<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the update hooks of the Admin Toolbar module.
 *
 * @group admin_toolbar
 */
#[Group('admin_toolbar')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarUpdateHooksTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'breakpoint',
    'toolbar',
    'admin_toolbar',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['admin_toolbar']);
    $this->container->get('module_handler')->loadInclude('admin_toolbar', 'install');
  }

  /**
   * Tests the update sets 'sticky_behavior' only when it does not exist.
   *
   * @see admin_toolbar_update_8007()
   */
  public function testStickyBehaviorUpdate(): void {
    $config = $this->config('admin_toolbar.settings');

    // The existing value is not overridden by the update.
    $config->set('sticky_behavior', 'disabled')->save();
    admin_toolbar_update_8007();
    $this->assertSame('disabled', $this->config('admin_toolbar.settings')->get('sticky_behavior'));

    // The default value is set when the setting does not exist.
    $config->clear('sticky_behavior')->save(TRUE);
    $this->assertNull($this->config('admin_toolbar.settings')->get('sticky_behavior'));
    admin_toolbar_update_8007();
    $this->assertSame('enabled', $this->config('admin_toolbar.settings')->get('sticky_behavior'));
  }

}
