<?php

declare(strict_types=1);

namespace Drupal\admin_toolbar_search\Controller;

use Drupal\admin_toolbar_search\SearchLinks;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Class AdminToolbarSearchController to the search functionality.
 *
 * @package Drupal\admin_toolbar_search\Controller
 */
class AdminToolbarSearchController extends ControllerBase {

  use AutowireTrait;

  /**
   * The search links service.
   *
   * @var \Drupal\admin_toolbar_search\SearchLinks
   */
  protected $links;

  /**
   * Constructs an AdminToolbarSearchController object.
   *
   * @param \Drupal\admin_toolbar_search\SearchLinks $links
   *   The search links service.
   */
  public function __construct(
    #[Autowire(service: 'admin_toolbar_search.search_links')]
    SearchLinks $links,
  ) {
    $this->links = $links;
  }

  /**
   * Return additional search links.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   A JSON response with the search links.
   */
  public function search() {
    return new JsonResponse($this->links->getLinks());
  }

}
