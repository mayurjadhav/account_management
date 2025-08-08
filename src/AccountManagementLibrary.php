<?php

namespace Drupal\account_management;

use Drupal\Core\Menu\MenuLinkTreeInterface;

/**
 * Library for Commerce Library.
 */
class AccountManagementLibrary {

  /**
   * The menu tree service.
   *
   * @var \Drupal\Core\Menu\MenuLinkTreeInterface
   */
  protected $menuTree;

  /**
   * Constructs a new AccountManagementLibrary object.
   */
  public function __construct(
    MenuLinkTreeInterface $menu_tree,
  ) {
    $this->menuTree = $menu_tree;
  }

  /**
   * Helper function to fetch Menu tree with default manipulators.
   *
   * @param string $menu_name
   *   Menu Machine ID.
   *
   * @return array
   *   Returns Menu tree.
   */
  public function getDefaultMenuTree(string $menu_name): array {
    $menu = [];
    $menu_tree = $this->menuTree;
    $parameters = $menu_tree->getCurrentRouteMenuTreeParameters($menu_name);
    $tree = $menu_tree->load($menu_name, $parameters);
    $manipulators = [
       ['callable' => 'menu.default_tree_manipulators:generateIndexAndSort'],
    ];
    $tree = $menu_tree->transform($tree, $manipulators);
    $menu = $menu_tree->build($tree);
    return $menu;
  }

}
