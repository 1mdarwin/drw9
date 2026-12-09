<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Functional;

use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\Tests\admin_toolbar\Traits\AdminToolbarHelperTestTrait;
use Drupal\Tests\BrowserTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the translation of the static menu links provided by other modules.
 *
 * The static links of a module (YAML) are not derived by Admin Toolbar Tools:
 * their titles follow the interface language, in any cache order, only if the
 * interface translation matches exactly the source string of the title.
 *
 * @see https://www.drupal.org/project/admin_toolbar/issues/3629740
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarToolsModuleLinksTranslationTest extends BrowserTestBase {

  use AdminToolbarHelperTestTrait;

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'admin_toolbar',
    'admin_toolbar_tools',
    'admin_toolbar_tools_test_translation',
    'language',
    'locale',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Do not check the CSS class of the links.
    $this->testAdminToolbarDefaultLinkCssClass = '';

    ConfigurableLanguage::createFromLangcode('es')->save();

    // Translate only the title of the link under 'Reports'.
    /** @var \Drupal\locale\StringStorageInterface $storage */
    $storage = \Drupal::service('locale.storage');
    $source = $storage->createString(['source' => 'Test review link'])->save();
    $storage->createTranslation([
      'lid' => $source->lid,
      'language' => 'es',
      'translation' => 'Spanish test link',
    ])->save();

    drupal_flush_all_caches();
    $this->rebuildContainer();

    $this->drupalLogin($this->drupalCreateUser([
      'access toolbar',
      'access administration pages',
      'access site reports',
      'administer site configuration',
    ]));
  }

  /**
   * Tests the links of a module follow the interface language.
   */
  public function testModuleLinksTranslation(): void {
    $reports = 'admin/reports/status';
    $config = 'admin/config/system/site-information';

    // Visit the English page first, then the Spanish one.
    $this->drupalGet('admin');
    $this->assertAdminToolbarMenuLinkExists($reports, 'Test review link');
    $this->assertAdminToolbarMenuLinkExists($config, 'Test Review link');

    $this->drupalGet('es/admin');
    $this->assertAdminToolbarMenuLinkExists($reports, 'Spanish test link');
    $this->assertLinkTextNotInToolbar($reports, 'Test review link');
    // No translation matches the title with a different case: it stays
    // English, as for the 'Security Review' link of the Security Review module.
    $this->assertAdminToolbarMenuLinkExists($config, 'Test Review link');

    // Reverse cache order: rebuild all the caches and visit Spanish first.
    drupal_flush_all_caches();
    $this->drupalGet('es/admin');
    $this->assertAdminToolbarMenuLinkExists($reports, 'Spanish test link');
    $this->assertAdminToolbarMenuLinkExists($config, 'Test Review link');

    $this->drupalGet('admin');
    $this->assertAdminToolbarMenuLinkExists($reports, 'Test review link');
    $this->assertLinkTextNotInToolbar($reports, 'Spanish test link');
  }

  /**
   * Asserts the admin menu has no link with the given URL and text.
   *
   * @param string $link_url
   *   The end of the URL of the link.
   * @param string $link_text
   *   The text of the link.
   */
  protected function assertLinkTextNotInToolbar(string $link_url, string $link_text): void {
    $this->assertSession()->elementNotExists('css', 'div[id="' . $this->testAdminToolbarHtmlIds['admin_tray'] . '"] a[href$="' . $link_url . '"]:contains("' . $link_text . '")');
  }

}
