<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar\Functional;

use Drupal\Tests\toolbar\Functional\ToolbarAdminMenuTest;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the caching of the admin menu subtree items.
 *
 * @group admin_toolbar
 */
#[Group('admin_toolbar')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarAdminMenuTest extends ToolbarAdminMenuTest {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'admin_toolbar',
  ];

}
