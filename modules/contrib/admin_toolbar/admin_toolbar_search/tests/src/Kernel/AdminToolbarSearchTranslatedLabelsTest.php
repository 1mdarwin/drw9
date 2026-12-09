<?php

declare(strict_types=1);

namespace Drupal\Tests\admin_toolbar_search\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\language\Entity\ConfigurableLanguage;
use Drupal\node\Entity\NodeType;
use Drupal\system\Entity\Menu;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the search links are refreshed when only a translation is edited.
 *
 * @group admin_toolbar
 * @group admin_toolbar_search
 */
#[Group('admin_toolbar')]
#[Group('admin_toolbar_search')]
#[IgnoreDeprecations]
#[RunTestsInSeparateProcesses]
class AdminToolbarSearchTranslatedLabelsTest extends KernelTestBase {

  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'text',
    'link',
    'node',
    'menu_link_content',
    'menu_ui',
    'language',
    'breakpoint',
    'toolbar',
    'admin_toolbar',
    'admin_toolbar_tools',
    'admin_toolbar_search',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installConfig(['admin_toolbar_tools']);

    // Only the bundles and menus after the first one are added to the search
    // links, since the first one is already displayed in the toolbar menu.
    $this->config('admin_toolbar_tools.settings')
      ->set('max_bundle_number', 1)
      ->save();

    NodeType::create(['type' => 'alpha', 'name' => 'Alpha type'])->save();
    NodeType::create(['type' => 'zulu', 'name' => 'Zulu type'])->save();
    Menu::create(['id' => 'alpha', 'label' => 'Alpha menu'])->save();
    Menu::create(['id' => 'zulu', 'label' => 'Zulu menu'])->save();

    // Use Spanish as the interface and the configuration override language.
    $spanish = ConfigurableLanguage::createFromLangcode('es');
    $spanish->save();
    $this->container->get('language.default')->set($spanish);
    $language_manager = $this->container->get('language_manager');
    $language_manager->reset();
    $language_manager->setConfigOverrideLanguage($spanish);

    $this->container->get('router.builder')->rebuild();
    $this->setUpCurrentUser([], [
      'administer content types',
      'administer menu',
    ]);
  }

  /**
   * Tests the labels are updated after editing only their translations.
   */
  public function testTranslationOnlyEditRefreshesLabels(): void {
    /** @var \Drupal\language\ConfigurableLanguageManagerInterface $language_manager */
    $language_manager = $this->container->get('language_manager');
    $this->assertSame('es', $language_manager->getCurrentLanguage()->getId());

    $language_manager->getLanguageConfigOverride('es', 'node.type.zulu')
      ->set('name', 'Zulu type ES')
      ->save();
    $language_manager->getLanguageConfigOverride('es', 'system.menu.zulu')
      ->set('label', 'Zulu menu ES')
      ->save();

    $this->resetStaticCaches();

    // The first call builds and caches the search links.
    $labels = $this->getSearchLinkLabels();
    $this->assertContains('Content type > Zulu type ES > Edit', $labels);
    $this->assertContains('Menu > Zulu menu ES > Edit', $labels);

    // Only edit the Spanish translations of the labels.
    $language_manager->getLanguageConfigOverride('es', 'node.type.zulu')
      ->set('name', 'Zulu type ES edited')
      ->save();
    $language_manager->getLanguageConfigOverride('es', 'system.menu.zulu')
      ->set('label', 'Zulu menu ES edited')
      ->save();
    $this->resetStaticCaches();

    $labels = $this->getSearchLinkLabels();
    $this->assertContains('Content type > Zulu type ES edited > Edit', $labels);
    $this->assertNotContains('Content type > Zulu type ES > Edit', $labels);
    $this->assertContains('Menu > Zulu menu ES edited > Edit', $labels);
    $this->assertNotContains('Menu > Zulu menu ES > Edit', $labels);
  }

  /**
   * Resets the config and entity static caches, as in a new request.
   */
  protected function resetStaticCaches(): void {
    $entity_type_manager = $this->container->get('entity_type.manager');
    $entity_type_manager->getStorage('node_type')->resetCache();
    $entity_type_manager->getStorage('menu')->resetCache();
    $this->container->get('config.factory')->reset();
  }

  /**
   * Gets the labels of the search links as strings.
   *
   * @return string[]
   *   The labels of the links returned by the search links service.
   */
  protected function getSearchLinkLabels(): array {
    $links = $this->container->get('admin_toolbar_search.search_links')->getLinks();
    return array_map(static fn (array $link): string => (string) $link['labelRaw'], $links);
  }

}
