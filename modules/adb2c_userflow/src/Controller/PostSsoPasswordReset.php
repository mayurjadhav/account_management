<?php

namespace Drupal\adb2c_userflow\Controller;

use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller to redirect user to login page after password reset.
 */
class PostSsoPasswordReset extends ControllerBase {

  /**
   * The ADB2C library.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    $instance = parent::create($container);
    $instance->Adb2cLibrary = $container->get('adb2c_sso_login.library');
    return $instance;
  }

  /**
   * Redirect user to login page.
   */
  public function redirectToLogin() {
    // Get App name.
    $config = $this->config('adb2c_sso_login.settings');
    $app = $config->get('adb2c_app');
    return $this->Adb2cLibrary->redirectToOpenIdLogin($app, '/');
  }

}
