<?php

namespace Drupal\account_management\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\account_management\AccountManagementLibrary;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for members primary menu.
 */
class UserMyAccountPage extends ControllerBase {

  /**
   * Drupal\Core\Render\RendererInterface definition.
   *
   * @var Drupal\Core\Render\RendererInterface
   */
  protected $renderer;

  /**
   * The entity repository service.
   *
   * @var \Drupal\Core\Entity\EntityRepositoryInterface
   */
  protected $entityRepository;

  /**
   * The Ecommerce Library.
   *
   * @var \Drupal\account_management\AccountManagementLibrary
   */
  protected $EcommerceLibrary;

  /**
   * UserMyAccountPage constructor.
   *
   * @param Drupal\Core\Render\RendererInterface $renderer
   *   The renderer.
   * @param Drupal\Core\Entity\EntityRepositoryInterface $entityRepository
   *   The entity repository.
   * @param \Drupal\account_management\AccountManagementLibrary $account_management_library
   *   The Ecommerce Library.
   */
  public function __construct(
    RendererInterface $renderer,
    EntityRepositoryInterface $entityRepository,
    AccountManagementLibrary $account_management_library
  ) {
    $this->renderer = $renderer;
    $this->entityRepository = $entityRepository;
    $this->EcommerceLibrary = $account_management_library;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('renderer'),
      $container->get('entity.repository'),
      $container->get('account_management.library')
    );
  }

  /**
   * Fetch & alter User's My Account Menu.
   */
  public function content() {

    $menu = $this->EcommerceLibrary->getDefaultMenuTree('user-account-overview-menu');
    foreach ($menu['#items'] as $key => $item) {
      // Skips checking route-name on external or non-existent URls.
      try {
        // Unset the Menu item if it has no link & continue to next menu item.
        if ($item['url']->getRouteName() == '<nolink>') {
          unset($menu['#items'][$key]);
          continue;
        }
      }
      catch (\UnexpectedValueException $e) {
      }

      $link = $item['original_link'];
      $uuid = $link->getDerivativeId();
      $entity = $this->entityRepository->loadEntityByUuid('menu_link_content', $uuid);

      // Unset the menu item it has "Hide from Default Tiles" field checked.
      if ($entity->field_m_hide->value == 1) {
        unset($menu['#items'][$key]);
      }
    }

    $menu = $this->renderer->render($menu);
    $menu = [
      '#markup' => $menu,
    ];

    return $menu;
  }

}
