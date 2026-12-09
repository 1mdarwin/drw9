<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\Kernel;

use Drupal\admin_toolbar_search\Constants\AdminToolbarSearchConstants;
use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass;
use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the deprecated code of Admin Toolbar Search kept for compatibility.
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 * @group legacy
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[Group('legacy')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
final class AdminToolbarSearchDeprecationsTest extends KernelTestBase {

  /**
   * Tests the deprecated constants still return the values of the enums.
   */
  public function testDeprecatedConstants(): void {
    // The deprecation is triggered when the class is loaded. The constants are
    // read by reflection, so their values are not known by static analysis.
    $constants = [];
    $deprecations = $this->collectDeprecations(static function () use (&$constants): void {
      $constants = (new \ReflectionClass(AdminToolbarSearchConstants::class))->getConstants();
    });
    $this->assertSame(['The Drupal\admin_toolbar_search\Constants\AdminToolbarSearchConstants class is deprecated in admin_toolbar:3.7.0 and is removed from admin_toolbar:4.0.0. Use \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId and \Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass instead. See https://www.drupal.org/project/admin_toolbar/issues/3641340'], $deprecations);

    $this->assertSame([
      'ADMIN_TOOLBAR_SEARCH_HTML_IDS' => [
        'search_tab' => AdminToolbarSearchHtmlId::SearchTab->value,
        'search_field_tab' => AdminToolbarSearchCssClass::SearchFieldTab->value,
        'search_toolbar_item' => AdminToolbarSearchHtmlId::SearchToolbarItem->value,
        'search_tray' => AdminToolbarSearchHtmlId::SearchTray->value,
        'search_input' => AdminToolbarSearchHtmlId::SearchInput->value,
        'search_field_input' => AdminToolbarSearchCssClass::SearchFieldInput->value,
      ],
    ], $constants);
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
