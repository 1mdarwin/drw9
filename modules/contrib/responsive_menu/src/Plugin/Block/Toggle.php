<?php

namespace Drupal\responsive_menu\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides the Toggle block.
 *
 * @Block(
 *   id = "responsive_menu_toggle",
 *   admin_label = @Translation("Responsive menu mobile icon")
 * )
 */
#[Block(
  id: 'responsive_menu_toggle',
  admin_label: new TranslatableMarkup('Responsive menu mobile icon'),
)]
class Toggle extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    return [
      '#theme' => 'responsive_menu_block_toggle',
    ];
  }

}
