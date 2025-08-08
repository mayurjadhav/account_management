<?php

namespace Drupal\adb2c_sso_login\Controller;

use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Controller for Dealer and Clinical Information.
 */
class EmployeeLogin extends ControllerBase {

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
   * Clinical Info Update.
   */
  public function redirectToAdLogin() {
    // Get partner site logout url.
    $config = $this->config('adb2c_sso_login.settings');
    // Get endsession endpoint of SSO Client.
    $app = $config->get('adb2c_employee_ad_app');

    return $this->Adb2cLibrary->redirectToOpenIdLogin($app, '/');
  }

}
