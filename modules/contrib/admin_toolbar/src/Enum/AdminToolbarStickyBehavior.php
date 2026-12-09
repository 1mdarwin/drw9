<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar\Enum;

use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * List of possible sticky behaviors for the admin toolbar.
 *
 * These options are used in the admin toolbar settings form to allow the user
 * to select the desired sticky behavior for the toolbar:
 * - Enabled: The toolbar is always sticky.
 * - Disabled, show on scroll-up: The toolbar is hidden when scrolling down and
 *   shown when scrolling up.
 * - Disabled: The toolbar is never sticky.
 *
 * @see \Drupal\node\NodePreviewMode
 * @see \Drupal\admin_toolbar\Form\AdminToolbarSettingsForm::buildForm()
 * @see config/schema/admin_toolbar.schema.yml
 */
enum AdminToolbarStickyBehavior: string {

  case Enabled = 'enabled';
  case HideOnScrollDown = 'hide_on_scroll_down';
  case Disabled = 'disabled';

  /**
   * Gets the label for this enum case.
   *
   * @return \Stringable
   *   The translatable label for the enum case.
   */
  public function label(): \Stringable {
    return match ($this) {
      self::Enabled => new TranslatableMarkup('Enabled'),
      self::HideOnScrollDown => new TranslatableMarkup('Disabled, show on scroll-up'),
      self::Disabled => new TranslatableMarkup('Disabled'),
    };
  }

  /**
   * Returns an array of options for use in form API.
   *
   * Copy of 'OptionsEnumTrait::asOptions()', available in core 11.3 and above.
   * Use the trait instead and remove this method once support for earlier core
   * versions is dropped.
   *
   * @return array<int|string, string|\Stringable>
   *   A mapping of values to their corresponding labels.
   *
   * @see \Drupal\Core\Utility\OptionsEnumTrait::asOptions()
   * @see https://www.drupal.org/node/3538666
   */
  public static function asOptions(): array {
    $options = [];
    foreach (self::cases() as $case) {
      $options[$case->value] = $case->label();
    }
    return $options;
  }

  /**
   * Returns an array with all sticky behavior keys.
   *
   * Used in the config schema to validate the allowed values for sticky
   * behavior.
   *
   * @return list<string>
   *   An array with all sticky behavior keys.
   */
  public static function all(): array {
    return array_map(fn(self $case) => $case->value, self::cases());
  }

}
