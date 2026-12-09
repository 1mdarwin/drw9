<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\FunctionalJavascript;

use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchCssClass;
use Drupal\admin_toolbar_search\Enum\AdminToolbarSearchHtmlId;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Test the message displayed when the search returns no results.
 *
 * @see https://www.drupal.org/project/admin_toolbar/issues/3532958
 * @see admin_toolbar_search/js/admin_toolbar_search.js
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarSearchNoResultsTest extends AdminToolbarSearchTestBase {

  /**
   * A search query matching no menu link.
   */
  const NO_RESULTS_QUERY = 'nonexistent';

  /**
   * Test the message with the search field displayed in the toolbar.
   *
   * @return void
   *   Nothing to return.
   */
  public function testNoResultsMessage(): void {
    $this->resetSearch();
    $this->doTestNoResultsMessage($this->getSearchFieldInputXpath(), '.' . AdminToolbarSearchCssClass::SearchFieldInput->value);
  }

  /**
   * Test the message with the search field displayed in the search tab tray.
   *
   * @return void
   *   Nothing to return.
   */
  public function testNoResultsMessageSearchTray(): void {
    // Display the search input field in a tray, opened with the search tab.
    $this->config('admin_toolbar_search.settings')
      ->set('display_menu_item', TRUE)
      ->save();
    $this->drupalGet('');

    /** @var \Drupal\FunctionalJavascriptTests\JSWebAssert $assert_session */
    $assert_session = $this->assertSession();
    $search_tab = $assert_session->waitForElementVisible('css', '#' . AdminToolbarSearchHtmlId::SearchTab->value . ' .toolbar-item');
    $this->assertNotNull($search_tab, 'The search tab is displayed.');
    $search_tab->click();
    $input_id = AdminToolbarSearchHtmlId::SearchInput->value;
    $this->assertNotNull($assert_session->waitForElementVisible('css', '#' . $input_id), 'The search input field is displayed in the tray.');

    $this->doTestNoResultsMessage('//input[@id="' . $input_id . '"]', '#' . $input_id);
  }

  /**
   * Test the 'No results found' message is displayed and cannot be selected.
   *
   * @param string $input_xpath
   *   The XPath of the search input field to test.
   * @param string $input_selector
   *   The CSS selector of the search input field to test.
   *
   * @return void
   *   Nothing to return.
   */
  protected function doTestNoResultsMessage(string $input_xpath, string $input_selector): void {
    $test_session = $this->getSession();
    $page = $test_session->getPage();
    /** @var \Drupal\FunctionalJavascriptTests\JSWebAssert $assert_session */
    $assert_session = $this->assertSession();

    $this->searchFor($input_xpath, self::NO_RESULTS_QUERY);

    // The message is displayed in the suggestions list, without any link.
    $message = $assert_session->waitForElementVisible('css', 'ul.ui-autocomplete .admin-toolbar-search-autocomplete-empty');
    $this->assertNotNull($message, 'The message is displayed when no menu link matches.');
    $this->assertSame('No results found', trim($message->getText()));
    $assert_session->elementNotExists('css', 'ul.ui-autocomplete a');
    $assert_session->elementsCount('css', 'ul.ui-autocomplete li', 1);

    // The message is announced to screen readers, instead of the default
    // message about one available result.
    $this->assertTrue($this->waitForLiveRegionText('No results found'), 'The message is announced to screen readers.');
    $this->assertStringNotContainsString('available', $this->getLiveRegionText());

    // Clicking the message does not navigate and keeps the search query.
    $current_url = $test_session->getCurrentUrl();
    $message->click();
    $test_session->wait(500, 'false');
    $this->assertSame($current_url, $test_session->getCurrentUrl());
    $this->assertStringContainsString(self::NO_RESULTS_QUERY, $page->find('xpath', $input_xpath)->getValue());

    // Moving to the message with the keyboard and pressing Enter does not
    // navigate nor replace the search query with the message.
    $test_session->executeScript('const input = document.querySelector(' . json_encode($input_selector) . ');'
      . 'input.dispatchEvent(new KeyboardEvent("keydown", { keyCode: 40, bubbles: true, cancelable: true }));'
      . 'input.dispatchEvent(new KeyboardEvent("keydown", { keyCode: 13, bubbles: true, cancelable: true }));');
    $test_session->wait(500, 'false');
    $this->assertSame($current_url, $test_session->getCurrentUrl());
    $input_value = $page->find('xpath', $input_xpath)->getValue();
    $this->assertStringContainsString(self::NO_RESULTS_QUERY, $input_value);
    $this->assertStringNotContainsString('No results found', $input_value);

    // The links are displayed again, without the message, for a matching query.
    $this->searchFor($input_xpath, 'basic');
    $link = $assert_session->waitForElementVisible('css', 'ul.ui-autocomplete a[href$="admin/config/system/site-information"]');
    $this->assertNotNull($link, 'The matching link is displayed.');
    $assert_session->elementsCount('css', 'ul.ui-autocomplete a', 1);
    $assert_session->elementNotExists('css', 'ul.ui-autocomplete .admin-toolbar-search-autocomplete-empty');
    $this->assertTrue($this->waitForLiveRegionText('available'), 'The number of results is announced to screen readers.');
    $this->assertStringNotContainsString('No results found', $this->getLiveRegionText());
  }

  /**
   * Fills in a search input field and triggers a search.
   *
   * @param string $input_xpath
   *   The XPath of the search input field.
   * @param string $query
   *   The search query.
   *
   * @return void
   *   Nothing to return.
   */
  protected function searchFor(string $input_xpath, string $query): void {
    $this->getSession()->getPage()->find('xpath', $input_xpath)->setValue($query);
    // Add a space character by pressing the key down to trigger the search.
    $this->getSession()->getDriver()->keyDown($input_xpath, ' ');
  }

  /**
   * Gets the text of the live regions of the autocomplete widgets.
   *
   * The jQuery UI Autocomplete widgets announce the number of results to
   * screen readers in visually hidden live regions.
   *
   * @return string
   *   The text of the live regions.
   */
  protected function getLiveRegionText(): string {
    return (string) $this->getSession()->evaluateScript('Array.from(document.querySelectorAll(".ui-helper-hidden-accessible")).map((element) => element.textContent).join(" ")');
  }

  /**
   * Waits for the live regions to contain a text.
   *
   * @param string $text
   *   The text to wait for.
   *
   * @return bool
   *   TRUE if the live regions contain the text, FALSE otherwise.
   */
  protected function waitForLiveRegionText(string $text): bool {
    return (bool) $this->getSession()->getPage()->waitFor(3, fn () => str_contains($this->getLiveRegionText(), $text));
  }

}
