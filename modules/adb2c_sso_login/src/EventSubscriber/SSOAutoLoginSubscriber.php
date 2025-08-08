<?php

namespace Drupal\adb2c_sso_login\EventSubscriber;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\externalauth\ExternalAuthInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\user\Entity\User;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Event subscriber for SSO auto-login using cookies.
 *
 * This subscriber listens to every incoming request. If the user is not
 * authenticated and an 'sso_token' cookie is present, it attempts to
 * validate the token and perform automatic login or user creation.
 */
class SSOAutoLoginSubscriber implements EventSubscriberInterface {

  /**
   * Logger channel for this module.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The entity type manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user session.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * External authentication service.
   *
   * @var \Drupal\externalauth\ExternalAuthInterface
   */
  protected $externalAuth;

  /**
   * Custom library for token encryption/decryption.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * Constructs a new SSOAutoLoginSubscriber object.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger
   *   The logger factory.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\externalauth\ExternalAuthInterface $external_auth
   *   The external authentication service.
   * @param \Drupal\adb2c_sso_login\Adb2cLibrary $adb2c_library
   *   The custom library for token handling.
   */
  public function __construct(
    LoggerChannelFactoryInterface $logger,
    EntityTypeManagerInterface $entityTypeManager,
    AccountInterface $currentUser,
    ExternalAuthInterface $external_auth,
    Adb2cLibrary $adb2c_library
  ) {
    $this->logger = $logger->get('adb2c_sso_login');
    $this->entityTypeManager = $entityTypeManager;
    $this->currentUser = $currentUser;
    $this->externalAuth = $external_auth;
    $this->Adb2cLibrary = $adb2c_library;
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      KernelEvents::REQUEST => ['onRequest', 100],
    ];
  }

  /**
   * Handles the kernel request event.
   *
   * If the user is not authenticated and an 'sso_token' cookie is present,
   * attempts to perform automatic login.
   *
   * @param \Symfony\Component\HttpKernel\Event\RequestEvent $event
   *   The event to process.
   */
  public function onRequest(RequestEvent $event) {
    $request = $event->getRequest();

    // Skip processing if the user is already logged in.
    if ($this->currentUser->isAuthenticated()) {
      return;
    }

    $token = $request->cookies->get('sso_token');
    if ($token) {
      $this->performAutoLogin($token);
    }
  }

  /**
   * Performs automatic login based on the provided token.
   *
   * @param string $token
   *   The encrypted token from the cookie.
   */
  private function performAutoLogin($token) {
    $decoded = $this->Adb2cLibrary->parseToken($token);

    // Validate token structure.
    if (empty($decoded) || !isset($decoded['emails'][0], $decoded['sub'])) {
      $this->logger->warning('Invalid or incomplete token received for auto-login.');
      return;
    }

    $email = $decoded['emails'][0];
    $sub = $decoded['sub'];

    // Check required role.
    if (isset($decoded['extension_UserRole']) && $decoded['extension_UserRole']) {
      $roles = array_map('trim', explode(',', $decoded['extension_UserRole']));
      if (!in_array('event_customer', array_map('strtolower', $roles))) {
        return;
      }
    }

    // Prepare user data.
    $user_data = [
      'email' => $email,
      'sub' => $sub,
      'first_name' => $decoded['given_name'] ?? NULL,
      'last_name' => $decoded['family_name'] ?? NULL,
      'country' => $decoded['country'] ?? NULL,
      'mobile_number' => $decoded['extension_MobileNumber'] ?? NULL,
    ];

    try {
      // Load or create user, then finalize login.
      $account = $this->loadUserByMail($email);
      if (!$account) {
        $account = $this->createUserFromToken($sub, $user_data);
      }
      if ($account) {
        user_login_finalize($account);
      }
    }
    catch (\Exception $e) {
      $this->logger->error('Auto-login failed: @message', ['@message' => $e->getMessage()]);
    }
  }

  /**
   * Loads a user account by email address.
   *
   * @param string $mail
   *   The user's email.
   *
   * @return \Drupal\user\UserInterface|null
   *   The user entity or NULL if not found.
   */
  private function loadUserByMail($mail) {
    $users = $this->entityTypeManager
      ->getStorage('user')
      ->loadByProperties(['mail' => $mail]);
    return reset($users);
  }

  /**
   * Creates a new user account based on token data.
   *
   * @param string $sub
   *   The OpenID Connect 'sub' identifier.
   * @param array $user_data
   *   The user data extracted from the token.
   *
   * @return \Drupal\user\UserInterface|null
   *   The newly created user or NULL on failure.
   */
  private function createUserFromToken($sub, array $user_data) {
    try {
      $account = User::create([
        'name' => $user_data['email'],
        'mail' => $user_data['email'],
        'status' => 1,
        'roles' => ['event_customer'],
      ]);

      if (isset($user_data['first_name'])) {
        $account->set('field_first_name', $user_data['first_name']);
      }
      if (isset($user_data['last_name'])) {
        $account->set('field_last_name', $user_data['last_name']);
      }
      if (isset($user_data['country'])) {
        $account->set('field_country', $user_data['country']);
      }
      if (isset($user_data['mobile_number'])) {
        $account->set('field_mobile_number', $user_data['mobile_number']);
      }

      $account->save();
      $this->externalAuth->linkExistingAccount($sub, 'openid_connect.ad_login', $account);
      return $account;
    }
    catch (\Exception $e) {
      $this->logger->error('User creation failed: @message', ['@message' => $e->getMessage()]);
      return NULL;
    }
  }

}
