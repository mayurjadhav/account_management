<?php

namespace Drupal\account_management\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityRepositoryInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\account_management\AccountManagementLibrary;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Custom Menu Block' for User's My Account Menu.
 *
 * @Block(
 *   id = "user_my_account_block",
 *   admin_label = @Translation("User's My Account Block"),
 *   category = @Translation("Custom Menu Block"),
 * )
 */
class UserMyAccountBlock extends BlockBase implements ContainerFactoryPluginInterface {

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
   * {@inheritdoc}
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    RendererInterface $renderer,
    EntityRepositoryInterface $entityRepository,
    AccountManagementLibrary $account_management_library,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->renderer = $renderer;
    $this->entityRepository = $entityRepository;
    $this->EcommerceLibrary = $account_management_library;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('renderer'),
      $container->get('entity.repository'),
      $container->get('account_management.library')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $menu = $this->EcommerceLibrary->getDefaultMenuTree('user-account-overview-menu');
    foreach ($menu['#items'] as $key => $item) {
      $link = $item['original_link'];
      $uuid = $link->getDerivativeId();
      $entity = $this->entityRepository->loadEntityByUuid('menu_link_content', $uuid);

      // Unset the menu item it has "Hide from Sidebar Menu" field checked.
      if ($entity->field_m_not_clickable->value == 1) {
        unset($menu['#items'][$key]);
      }
    }

    $menu['#theme'] = 'menu__user_account_overview_menu__sidebar';
    $menu = $this->renderer->render($menu);
    $menu = [
      '#markup' => $menu,
    ];

    return $menu;
  }

}
