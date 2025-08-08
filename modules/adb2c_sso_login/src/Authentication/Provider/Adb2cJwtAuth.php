<?php

namespace Drupal\adb2c_sso_login\Authentication\Provider;

use Drupal\Core\Authentication\AuthenticationProviderInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\user\UserInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * ADB2C Authentication Provider.
 */
class Adb2cJwtAuth implements AuthenticationProviderInterface {

  /**
   * The ADB2C library.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger channel factory.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * Constructs a HTTP basic authentication provider object.
   *
   * @param \Drupal\adb2c_sso_login\Adb2cLibrary $adb2c_library
   *   The ADB2C library.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger factory.
   */

   public function __construct(
    Adb2cLibrary $adb2c_library,
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $loggerFactory
  ) {
    $this->Adb2cLibrary = $adb2c_library;
    $this->entityTypeManager = $entity_type_manager;
    $this->logger = $loggerFactory->get('sso_connector');
  }

  /**
   * {@inheritdoc}
   */
  public function applies(Request $request) {
    return (bool) self::getJwtFromRequest($request);
  }

  /**
   * {@inheritdoc}
   */
  public function authenticate(Request $request) {
    $raw_jwt = self::getJwtFromRequest($request);

    $validationResult = $this->Adb2cLibrary->validateJwtToken($raw_jwt);

    if (!$validationResult['valid']) {
      $this->logger->notice('Invalid token received from IP {ip}. Token: {token}', [
        'ip' => $request->getClientIp(),
        'token' => $raw_jwt,
      ]);
      return NULL;
    }

    $userMail = $validationResult['data']['mail'];

    $user = $this->loginUserByEmail($userMail);
    if (!$user) {
      return NULL;
    }

    return $user;
  }

  /**
   * Attempts to load a user by email and finalize the login.
   *
   * This method loads a user based on the provided email.
   * If no user is found or if the login process cannot be finalized,
   * The method returns NULL.
   *
   * @param string $userMail
   *   The user's email address.
   *
   * @return \Drupal\user\UserInterface|null
   *   Returns a user response
   */
  protected function loginUserByEmail($userMail) {
    $users = $this->entityTypeManager->getStorage('user')
      ->loadByProperties(['mail' => $userMail]);
    $user = reset($users);
    if ($user instanceof UserInterface) {
      return $user;
    }
    else {
      $this->logger->error('User not found or failed to load during SSO with email {email}.', ['email' => $userMail]);
    }

    return NULL;
  }

  /**
   * Gets a raw JsonWebToken from the current request.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request.
   *
   * @return string|bool
   *   Raw JWT String if on request, false if not.
   */
  public static function getJwtFromRequest(Request $request) {
    $auth_headers = [];
    $auth = $request->headers->get('Authorization');
    if ($auth) {
      $auth_headers[] = $auth;
    }
    // Check a second header used in combination with basic auth.
    $fallback = $request->headers->get('JWT-Authorization');
    if ($fallback) {
      $auth_headers[] = $fallback;
    }
    foreach ($auth_headers as $value) {
      if (preg_match('/^Bearer (.+)/', $value, $matches)) {
        return $matches[1];
      }
    }
    return FALSE;
  }

}
