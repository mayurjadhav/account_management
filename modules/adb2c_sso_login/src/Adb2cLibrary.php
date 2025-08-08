<?php

namespace Drupal\adb2c_sso_login;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Site\Settings;
use Drupal\openid_connect\OpenIDConnectClaims;
use Drupal\openid_connect\OpenIDConnectSessionInterface;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

/**
 * Library for ADB2C Library.
 */
class Adb2cLibrary {

  /**
   * The site settings.
   *
   * @var \Drupal\Core\Site\Settings
   */
  protected $settings;

  /**
   * Logger.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $logger;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The OpenID Connect claims.
   *
   * @var \Drupal\openid_connect\OpenIDConnectClaims
   */
  protected $claims;

  /**
   * The OpenID Connect session service.
   *
   * @var \Drupal\openid_connect\OpenIDConnectSessionInterface
   */
  protected $session;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new Adb2cLibrary object.
   */
  public function __construct(
    Settings $settings,
    LoggerChannelFactoryInterface $logger,
    EntityTypeManagerInterface $entity_type_manager,
    OpenIDConnectClaims $claims,
    OpenIDConnectSessionInterface $session,
    ConfigFactoryInterface $config_factory
  ) {
    $this->settings = $settings;
    $this->logger = $logger->get('adb2c_sso_login');
    $this->entityTypeManager = $entity_type_manager;
    $this->claims = $claims;
    $this->session = $session;
    $this->configFactory = $config_factory;
  }

  /**
   * Function to encrypt data.
   *
   * @param string $text
   *   Plain Text.
   *
   * @return string|bool
   *   Encrypted string or False if wrong data.
   */
  public function encryptData($text) {
    try {
      if ($text) {
        // Get Key and IV from environment variable.
        $iv = $this->settings->get('adb2c_encrypion_iv');
        $key = $this->settings->get('adb2c_encrypion_key');
        if (!$iv || !$key) {
          $this->logger->error('Encryption key and iv not set');
          return FALSE;
        }
        if ($encrypted_text = openssl_encrypt($text, 'aes-256-cbc', base64_encode($key), 0, $iv)) {
          return $encrypted_text;
        }
        $this->logger->error('Unable to Encrypt Data');
        return FALSE;
      }
      return '';
    }
    catch (\Exception $e) {
      $this->logger->error('Unable to Encrypt Data: @exception', [
        '@exception' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Function to decrpyt encrypted data.
   *
   * @param string $encrypted_text
   *   Encrypted Text.
   *
   * @return string|bool
   *   Decrypted string or False if wrong data.
   */
  public function decryptData($encrypted_text) {
    try {
      // Get Key and IV from environment variable.
      $iv = $this->settings->get('adb2c_encrypion_iv');
      $key = $this->settings->get('adb2c_encrypion_key');
      if (!$iv || !$key) {
        $this->logger->error('Encryption key and iv not set');
        return FALSE;
      }
      if ($decrypted_text = openssl_decrypt($encrypted_text, 'aes-256-cbc', base64_encode($key), 0, $iv)) {
        return $decrypted_text;
      }
      $this->logger->error('Unable to Decrypt Data');
      return FALSE;
    }
    catch (\Exception $e) {
      $this->logger->error('Unable to Decrypt Data: @exception', [
        '@exception' => $e->getMessage(),
      ]);
      return FALSE;
    }
  }

  /**
   * Parse JWT token.
   *
   * @param string $token
   *   The encoded ID token containing the user data.
   *
   * @return array|string
   *   The parsed JWT token or the original string.
   */
  public function parseToken(string $token) {
    $token = $this->decryptData($token);
    if (!$token) {
      return FALSE;
    }
    $parts = explode('.', $token, 3);
    if (count($parts) === 3) {
      $decoded = Json::decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])));
      if (is_array($decoded)) {
        return $decoded;
      }
    }
    return FALSE;
  }

  /**
   * Redirects user to OpenID Client Login.
   *
   * @param string $client_name
   *   The Name of the client which should be used.
   * @param string $destination
   *   The destination path where user should be redirected after login.
   *
   * @return object
   *   Trusted Redirect object.
   */
  public function redirectToOpenIdLogin($client_name, $destination = NULL) {
    $host = [
      'register_redirect_path' => '',
      'host_domain' => '',
    ];
    $set_destination = $this->configFactory->get('openid_connect.settings')->get('redirect_login') ?: NULL;
    if ($set_destination) {
      $this->session->saveTargetLinkUri($set_destination);
    }
    elseif ($destination) {
      $this->session->saveTargetLinkUri($destination);
      $host['register_redirect_path'] = $destination;
    }
    else {
      $this->session->saveDestination();
      $host['register_redirect_path'] = '/' . $this->session->retrieveDestination(FALSE)['destination'];
    }
    /** @var \Drupal\openid_connect\OpenIDConnectClientEntityInterface $client */
    $client = $this->entityTypeManager->getStorage('openid_connect_client')
      ->loadByProperties(['id' => $client_name])[$client_name];
    $plugin = $client->getPlugin();
    $scopes = $this->claims->getScopes($plugin);
    $this->session->saveOp('login');
    $host['host_domain'] = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_registration_url') ?? [];
    $host['employee_login_url'] = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_employee_login_url') ?? [];
    $response = $plugin->authorize($scopes, $host);
    return $response;
  }

  /**
   * Generates a JWT token for a user.
   *
   * Generates a secure JWT token based on the provided user data.
   *
   * @param array $userData
   *   An associative array containing the user data to encode into the token.
   *
   * @return string
   *   The generated JWT token as a string.
   */
  public function generateJwtTokenForUser(array $userData) {
    // Encrypt the payload.
    $encryptedPayload = $this->encryptData(json_encode($userData));

    // Prepare the JWT payload including the encrypted payload and the IV.
    $payload = [
      'data' => $encryptedPayload,
      'exp' => time() + 300,
    ];
    $alg = 'HS256';
    // Encode the payload into a JWT.
    $key = $this->settings->get('adb2c_encrypion_key');
    $jwt = JWT::encode($payload, $key, $alg);
    return $jwt;
  }

  /**
   * Validates a JWT token.
   *
   * Validates the given JWT token to ensure it is correct and has not expired.
   *
   * @param string $jwt
   *   The JWT token to validate.
   *
   * @return array
   *   An associative array containing the validation result.
   *   - 'valid': (bool) TRUE if the token is valid, FALSE otherwise.
   *   - 'data': (array) The user data extracted from the token, if valid.
   *   - 'error': (string) The error message if the token is invalid.
   */
  public function validateJwtToken($jwt) {
    $key = $this->settings->get('adb2c_encrypion_key');

    try {
      $decoded = JWT::decode($jwt, new Key($key, 'HS256'));
      $decodedArray = (array) $decoded;

      $decryptedPayload = $this->decryptData($decodedArray['data']);

      $userData = json_decode($decryptedPayload, TRUE);

      return ['valid' => TRUE, 'data' => $userData];
    }
    catch (ExpiredException $e) {
      return ['valid' => FALSE, 'error' => 'Token expired'];
    }
    catch (\Exception $e) {
      return ['valid' => FALSE, 'error' => 'Invalid token'];
    }
  }

}
