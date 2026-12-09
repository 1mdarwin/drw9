<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar\Enum;

/**
 * List of possible hoverIntent timeout values for the admin toolbar.
 *
 * These values (in milliseconds) are the options of the hoverIntent timeout
 * select field in the admin toolbar settings form: It seemed more convenient to
 * present a fixed range of values than to allow any value, as a number field
 * would.
 *
 * @see \Drupal\admin_toolbar\Form\AdminToolbarSettingsForm::buildForm()
 * @see config/schema/admin_toolbar.schema.yml
 */
enum AdminToolbarHoverIntentTimeout: int {
  case Ms250 = 250;
  case Ms500 = 500;
  case Ms750 = 750;
  case Ms1000 = 1000;
  case Ms1250 = 1250;
  case Ms1500 = 1500;
  case Ms1750 = 1750;
  case Ms2000 = 2000;

  /**
   * Returns all the valid timeout values.
   *
   * Used as a 'Choice' constraint callback in the config schema to validate the
   * 'hoverintent_behavior.timeout' setting.
   *
   * @return list<int>
   *   The timeout values in milliseconds.
   */
  public static function all(): array {
    return array_map(fn(self $case) => $case->value, self::cases());
  }

}
