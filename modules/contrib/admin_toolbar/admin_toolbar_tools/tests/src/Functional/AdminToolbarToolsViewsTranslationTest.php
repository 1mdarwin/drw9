<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_tools\Functional;

use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\Tests\admin_toolbar\Traits\AdminToolbarHelperTestTrait;
use Drupal\Tests\admin_toolbar_tools\Enum\AdminToolbarToolsCssClass;
use Drupal\Tests\BrowserTestBase;
use Drupal\views\Entity\View;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests translation of Views links in Admin Toolbar Tools.
 *
 * @group admin_toolbar
 * @group admin_toolbar_tools
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_tools')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarToolsViewsTranslationTest extends BrowserTestBase {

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
    'language',
    'config_translation',
    'views',
    'views_ui',
  ];

  /**
   * A user with administrative permissions.
   *
   * @var \Drupal\user\UserInterface
   */
  protected $adminUser;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->testAdminToolbarDefaultLinkCssClass = AdminToolbarToolsCssClass::ExtraLinks->value;

    // Add Spanish language.
    ConfigurableLanguage::createFromLangcode('es')->save();

    $this->rebuildContainer();

    $permissions = [
      'access toolbar',
      'access administration pages',
      'administer views',
      'translate configuration',
    ];
    $this->adminUser = $this->drupalCreateUser($permissions);
  }

  /**
   * Tests that Views menu links are translated in the active language.
   */
  public function testViewsMenuLinksTranslation(): void {
    $this->drupalLogin($this->adminUser);

    // Create a test view.
    $view = View::create([
      'id' => 'test_view',
      'label' => 'Test View EN',
      'base_table' => 'node_field_data',
      'status' => TRUE,
    ]);
    $view->save();

    // Add Spanish translation for the view config.
    /** @var \Drupal\language\ConfigurableLanguageManagerInterface $language_manager */
    $language_manager = \Drupal::languageManager();
    $config_translation = $language_manager->getLanguageConfigOverride('es', 'views.view.test_view');
    $config_translation->set('label', 'Test View ES')->save();

    // Flush the deferred menu link rebuild, so the new view link is available
    // before the next page load.
    \Drupal::service('admin_toolbar_tools.menu_link_rebuild_manager')->destruct();

    // Verify English version.
    $this->drupalGet('admin');
    $this->assertAdminToolbarMenuLinkExists('admin/structure/views/view/test_view', 'Test View EN');

    // Verify Spanish version.
    $this->drupalGet('es/admin');
    $this->assertAdminToolbarMenuLinkExists('admin/structure/views/view/test_view', 'Test View ES');

    // Test reverse cache order: rebuild all caches and visit Spanish first.
    drupal_flush_all_caches();
    $this->drupalGet('es/admin');
    $this->assertAdminToolbarMenuLinkExists('admin/structure/views/view/test_view', 'Test View ES');

    // Then visit English.
    $this->drupalGet('admin');
    $this->assertAdminToolbarMenuLinkExists('admin/structure/views/view/test_view', 'Test View EN');
  }

}
