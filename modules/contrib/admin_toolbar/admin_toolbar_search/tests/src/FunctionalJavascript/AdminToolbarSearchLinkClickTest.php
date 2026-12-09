<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\FunctionalJavascript;

use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test selecting a search suggestion with a click or the keyboard.
 *
 * Ensure a selected suggestion opens in the current tab, and in a new tab only
 * (not in both tabs) when a modifier key is pressed.
 *
 * @see admin_toolbar_search/js/admin_toolbar_search.js
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarSearchLinkClickTest extends AdminToolbarSearchTestBase {

  /**
   * The search query and the path of the link used in the tests.
   */
  const SEARCH_QUERY = 'basic';

  /**
   * The path of the link returned for the search query.
   */
  const LINK_PATH = 'admin/config/system/site-information';

  /**
   * Test selecting a suggestion with a click, without a modifier key.
   *
   * @return void
   *   Nothing to return.
   */
  public function testSuggestionClickNavigatesCurrentTab(): void {
    $this->assertSuggestionsContain(self::SEARCH_QUERY, self::LINK_PATH, 1);

    $this->getSession()->executeScript($this->getDispatchClickScript([]));
    // Wait for the navigation to the link in the current tab.
    $this->assertJsCondition('window.location.pathname.endsWith("/' . self::LINK_PATH . '")');
  }

  /**
   * Test selecting a suggestion with a click and a modifier key.
   *
   * @param string $modifier
   *   The name of the modifier key property of the mouse event.
   *
   * @dataProvider providerModifierKeys
   *
   * @return void
   *   Nothing to return.
   */
  #[DataProvider('providerModifierKeys')]
  public function testSuggestionModifierClickOpensNewTab(string $modifier): void {
    $test_session = $this->getSession();
    $this->assertSuggestionsContain(self::SEARCH_QUERY, self::LINK_PATH, 1);
    $this->stubWindowOpen();

    // The event is not dispatched if its default action has been prevented,
    // which would otherwise open a second new tab with the link.
    $not_prevented = $test_session->evaluateScript($this->getDispatchClickScript([$modifier]));
    $this->assertFalse($not_prevented, 'The default action of the link is prevented.');

    $this->assertWindowOpenedOnce();
    // The current tab should not navigate to the link.
    $test_session->wait(500, 'false');
    $this->assertStringNotContainsString(self::LINK_PATH, $test_session->getCurrentUrl());
  }

  /**
   * Test selecting a suggestion with the keyboard and a modifier key.
   *
   * @param string $modifier
   *   The name of the modifier key property of the keyboard event.
   *
   * @dataProvider providerModifierKeys
   *
   * @return void
   *   Nothing to return.
   */
  #[DataProvider('providerModifierKeys')]
  public function testSuggestionModifierEnterOpensNewTab(string $modifier): void {
    $test_session = $this->getSession();
    $this->assertSuggestionsContain(self::SEARCH_QUERY, self::LINK_PATH, 1);
    $this->stubWindowOpen();

    // Move to the first suggestion and select it with a modifier key.
    $input_selector = '.' . AdminToolbarSearchCssClass::SearchFieldInput->value;
    $test_session->executeScript('const input = document.querySelector("' . $input_selector . '");'
      . 'input.dispatchEvent(new KeyboardEvent("keydown", { keyCode: 40, bubbles: true, cancelable: true }));'
      . 'input.dispatchEvent(new KeyboardEvent("keydown", { keyCode: 13, ' . $modifier . ': true, bubbles: true, cancelable: true }));');

    $this->assertWindowOpenedOnce();
    // The current tab should not navigate to the link.
    $test_session->wait(500, 'false');
    $this->assertStringNotContainsString(self::LINK_PATH, $test_session->getCurrentUrl());
  }

  /**
   * Test selecting a suggestion without a modifier key and the setting on.
   *
   * @return void
   *   Nothing to return.
   */
  public function testSuggestionClickOpensNewTabWithSetting(): void {
    $test_session = $this->getSession();
    $this->config('admin_toolbar_search.settings')
      ->set('open_results_in_new_tab', TRUE)
      ->save();
    // Reload the page to get the updated setting.
    $this->drupalGet('<front>');
    $this->waitForAdminToolbarSearchVisible();

    $this->assertSuggestionsContain(self::SEARCH_QUERY, self::LINK_PATH, 1);
    $this->stubWindowOpen();

    $not_prevented = $test_session->evaluateScript($this->getDispatchClickScript([]));
    $this->assertFalse($not_prevented, 'The default action of the link is prevented.');

    $this->assertWindowOpenedOnce();
    $test_session->wait(500, 'false');
    $this->assertStringNotContainsString(self::LINK_PATH, $test_session->getCurrentUrl());
  }

  /**
   * Data provider for the modifier keys opening a link in a new tab.
   *
   * @return array<string, array<string>>
   *   The names of the modifier key properties of the events.
   */
  public static function providerModifierKeys(): array {
    return [
      'Ctrl' => ['ctrlKey'],
      // The 'Cmd' key on macOS.
      'Meta' => ['metaKey'],
      'Shift' => ['shiftKey'],
    ];
  }

  /**
   * Replaces 'window.open()' to record its calls instead of opening a tab.
   *
   * @return void
   *   Nothing to return.
   */
  protected function stubWindowOpen(): void {
    $this->getSession()->executeScript('window.openCalls = []; window.open = (...args) => { window.openCalls.push(args); return null; };');
  }

  /**
   * Asserts the link was opened once in a new tab.
   *
   * @return void
   *   Nothing to return.
   */
  protected function assertWindowOpenedOnce(): void {
    $this->assertJsCondition('window.openCalls.length === 1');
    $calls = json_decode($this->getSession()->evaluateScript('JSON.stringify(window.openCalls)'), TRUE);
    $this->assertStringEndsWith('/' . self::LINK_PATH, $calls[0][0]);
    $this->assertSame('_blank', $calls[0][1]);
    // The new tab should not have access to the opener.
    $this->assertSame('noopener', $calls[0][2]);
  }

  /**
   * Gets the script dispatching a click on the suggestion link.
   *
   * @param string[] $modifiers
   *   The names of the modifier key properties to set on the mouse event.
   *
   * @return string
   *   The script, returning whether the default action was *not* prevented.
   */
  protected function getDispatchClickScript(array $modifiers): string {
    $options = ['bubbles: true', 'cancelable: true'];
    foreach ($modifiers as $modifier) {
      $options[] = $modifier . ': true';
    }
    return '(function () {'
      . 'const link = document.querySelector("ul.ui-autocomplete a[href$=\'' . self::LINK_PATH . '\']");'
      . 'return link.dispatchEvent(new MouseEvent("click", { ' . implode(', ', $options) . ' }));'
      . '})()';
  }

}
