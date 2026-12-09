<?php

namespace Drupal\responsive_menu\Hook;

use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Requirements checks for the Responsive menu module.
 */
class ResponsiveMenuRequirements {

  use StringTranslationTrait;

  /**
   * Implements hook_runtime_requirements().
   */
  #[Hook('runtime_requirements')]
  public function runtime(): array {
    return $this->buildRequirements(
      RequirementSeverity::OK,
      RequirementSeverity::Warning,
      RequirementSeverity::Error,
    );
  }

  /**
   * Builds the library requirements.
   *
   * The severity values are passed in so that this can be shared with the
   * legacy hook_requirements() implementation on Drupal versions before 11.2,
   * where severities are integer constants rather than enums.
   *
   * @param mixed $ok
   *   The severity to use when a library is installed.
   * @param mixed $warning
   *   The severity to use when an optional library is missing.
   * @param mixed $error
   *   The severity to use when a required library is missing.
   *
   * @return array
   *   An associative array of requirements.
   */
  public function buildRequirements(mixed $ok, mixed $warning, mixed $error): array {
    $requirements = [];

    // Check whether the libraries are installed.
    $libraries = [
      'mmenu' => [
        'title' => 'mmenu library',
        'version' => '8.4.0',
        'path' => '/libraries/mmenu',
        'version_path' => '/libraries/mmenu/package.json',
        'severity' => $error,
        'download_url' => 'https://github.com/FrDH/mmenu-js/releases/latest',
        'homepage_url' => 'http://mmenu.frebsite.nl',
      ],
      'superfish' => [
        'title' => 'superfish library',
        'version' => '1.7.0',
        'path' => '/libraries/superfish',
        'version_path' => '/libraries/superfish/package.json',
        'severity' => $warning,
        'download_url' => 'https://api.github.com/repos/joeldbirch/superfish/zipball',
        'homepage_url' => 'https://superfish.joelbirch.co',
      ],
    ];

    foreach ($libraries as $key => $library) {
      $version = $this->getLibraryVersion($library['version_path']);
      $t_args = [
        '@title' => $library['title'],
        '@version' => $version,
        '@required' => $library['version'],
        '@path' => $library['path'],
        ':download_href' => $library['download_url'],
        ':homepage_href' => $library['homepage_url'],
      ];
      // Does this library exist?
      $library_exists = file_exists(DRUPAL_ROOT . $library['path']);
      // Does the library meet the version requirements?
      $library_installed = $library_exists && $version >= $library['version'];

      // The requirements array for rendering.
      $requirements['responsive_menu' . $key] = [
        'title' => 'Responsive menu: ' . $library['title'],
        'value' => $library_installed ? $this->t('@version (Installed)', $t_args) : $this->t('@version (Not installed)', $t_args),
        'severity' => $library_installed ? $ok : $library['severity'],
      ];
      if (!$library_installed) {
        if ($library_exists && $version > 0) {
          $requirements['responsive_menu' . $key]['value'] = $this->t('Version @version is installed but @required is required', $t_args);
        }
        else {
          $requirements['responsive_menu' . $key]['value'] = $this->t('Library not installed');
        }
        $requirements['responsive_menu' . $key]['description'] = $this->t('The @title must be installed at @path and must be version @required or greater. The download url is :download_href', $t_args);
      }
    }
    return $requirements;
  }

  /**
   * Returns a library version string.
   *
   * @param string $version_path
   *   The path, relative to the Drupal root, of the file holding the version.
   *
   * @return string
   *   A version string or '0' if not found.
   */
  protected function getLibraryVersion(string $version_path): string {
    if (!file_exists(DRUPAL_ROOT . $version_path)) {
      return '0';
    }
    $json = file_get_contents(DRUPAL_ROOT . $version_path);
    if (!$json) {
      return '0';
    }
    $json_array = json_decode($json, TRUE);
    return isset($json_array['version']) ? (string) $json_array['version'] : '0';
  }

}
