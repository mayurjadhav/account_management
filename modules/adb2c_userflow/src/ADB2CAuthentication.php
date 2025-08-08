<?php

namespace Drupal\adb2c_userflow;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\key\KeyRepositoryInterface;
use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Sainsburys\Guzzle\Oauth2\GrantType\ClientCredentials;
use Sainsburys\Guzzle\Oauth2\Middleware\OAuthMiddleware;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Service for ADB2CAuthentication .
 */
class ADB2CAuthentication {

  /**
   * The Guzzle HTTP Client service.
   *
   * @var \GuzzleHttp\Client
   */
  protected $httpClient;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The key repository interface.
   */
  protected KeyRepositoryInterface $keyRepository;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $logger;

  /**
   * ADB2C authorization options.
   *
   * @var array
   */
  protected $b2cAuthorizationOptions = [];

  /**
   * ADB2C client id.
   *
   * @var string
   */
  protected $clientId;

  /**
   * ADB2C client secret.
   *
   * @var string
   */
  protected $clientSecret;

  /**
   * ADB2C Token Url.
   *
   * @var string
   */
  protected $tokenUrl;

  /**
   * Constructs a new ProductService object.
   */
  public function __construct(
    Client $http_client,
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
    KeyRepositoryInterface $key_repository,
    LoggerChannelFactoryInterface $loggerFactory,
  ) {
    $this->httpClient = $http_client;
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->keyRepository = $key_repository;
    $this->initializeAdb2cCredentials();
    $this->logger = $loggerFactory->get('adb2c_userflow');
  }

  /**
   * Initialize ADB2C credentails.
   */
  public function initializeAdb2cCredentials() {
    $adb2c_app = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app') ?? '';
    $client = $this->entityTypeManager->getStorage('openid_connect_client')
      ->loadByProperties(['id' => $adb2c_app])[$adb2c_app];
    $settings = $client->get('settings');
    $this->clientId = $settings['client_id'];
    $this->clientSecret = $this->keyRepository->getKey($settings['client_secret'])->getKeyValue();
    $this->tokenUrl = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app_token_url') ?? '';
  }

  /**
   * {@inheritdoc}
   */
  public function getAuthenticationOptions() : array {
    if (!empty($this->b2cAuthorizationOptions)) {
      return $this->b2cAuthorizationOptions;
    }
    $handlerStack = HandlerStack::create();
    $client = new Client([
      'handler' => $handlerStack,
      'auth' => 'oauth2',
    ]);
    $adb2c_api_baseurl = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_api_baseurl');
    $options = [
      'grant_type' => 'client_credentials',
      'scope' => $adb2c_api_baseurl . '.default',
      'token_url' => $this->tokenUrl,
      'client_id' => $this->clientId,
      'client_secret' => $this->clientSecret,
      'headers' => [
        'Accept' => 'application/json;odata=verbose',
        'Content-Type' => 'application/json',
      ],
    ];
    $grant_type = new ClientCredentials($client, $options);
    $middleware = new OAuthMiddleware($client, $grant_type);
    $authorization = [
      'headers' => [
        'Authorization' => 'Bearer ' . $middleware->getAccessToken()->getToken(),
      ],
    ];
    $this->b2cAuthorizationOptions = $authorization;
    return $authorization;
  }

  /**
   * Create User on ADB2C tenant.
   *
   * @param array $user_info
   *   The user information.
   */
  public function createUser($user_info) {
    $adb2c_api_baseurl = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_api_baseurl');
    $adb2c_api_version = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_api_version');
    $url = $adb2c_api_baseurl . $adb2c_api_version . '/users/';
    $authorization = $this->getAuthenticationOptions();
    $options = [
      'headers' => [
        'Content-Type' => 'application/json',
      ],
      'http_errors' => FALSE,
    ];
    $options = array_merge_recursive($options, $authorization);
    $issuer = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app_issuer') ?? '';
    $extension_id = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app_parent_client_id') ?? '';
    $data = [
      'accountEnabled' => TRUE,
      'displayName' => $user_info['displayName'],
      'givenName' => $user_info['givenName'],
      'surname' => $user_info['surname'],
      'country' => $user_info['country'],
      'extension_' . $extension_id . '_UserRole' => $user_info['userRole'],
      'extension_' . $extension_id . '_MobileNumber' => $user_info['mobileNumber'],
      'PasswordPolicies' => 'DisablePasswordExpiration',
      'passwordProfile' => [
        'forceChangePasswordNextSignIn' => FALSE,
        'password' => $user_info['password'],
      ],
      'identities' => [
        [
          'SignInType' => 'emailAddress',
          'Issuer' => $issuer,
          'IssuerAssignedId' => $user_info['email'],
        ],
      ],
    ];
    $options['body'] = json_encode($data);
    $response = $this->httpClient->post($url, $options)->getBody()->getContents();
    return json_decode($response, TRUE, 512, JSON_THROW_ON_ERROR);
  }

  /**
   * Update User on ADB2C tenant.
   *
   * @param array $user_id
   *   The user id.
   * @param array $user_info
   *   The user information.
   */
  public function updateUser($user_id, $user_info) {
    $adb2c_api_baseurl = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_api_baseurl');
    $adb2c_api_version = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_api_version');
    $url = $adb2c_api_baseurl . $adb2c_api_version . '/users/' . $user_id;
    $authorization = $this->getAuthenticationOptions();

    $options = [
      'headers' => [
        'Content-Type' => 'application/json',
      ],
      'http_errors' => FALSE,
    ];
    $options = array_merge_recursive($options, $authorization);

    $data = [];

    // Only include fields you want to update.
    if (!empty($user_info['displayName'])) {
      $data['displayName'] = $user_info['displayName'];
    }
    if (!empty($user_info['givenName'])) {
      $data['givenName'] = $user_info['givenName'];
    }
    if (!empty($user_info['surname'])) {
      $data['surname'] = $user_info['surname'];
    }
    if (!empty($user_info['country'])) {
      $data['country'] = $user_info['country'];
    }
    if (!empty($user_info['mobilePhone'])) {
      $data['mobilePhone'] = $user_info['mobilePhone'];
    }

    // Add more fields as needed (but not `identities`,
    // which can't be updated via PATCH).
    $options['body'] = json_encode($data);
    try {
      $response = $this->httpClient->patch($url, $options)
        ->getBody()
        ->getContents();
    }
    catch (RequestException $e) {
      $this->logger->error('HTTP PATCH request failed: @message', [
        '@message' => $e->getMessage(),
      ]);

      // Optional: Handle response body or status code from the exception
      if ($e->hasResponse()) {
        $error_body = $e->getResponse()->getBody()->getContents();
        // Log or return the error body if needed
        $this->logger->error('Error response: @body', ['@body' => $error_body]);
      }
    }
    if (!empty($response)) {
      $response = json_decode($response, TRUE, 512, JSON_THROW_ON_ERROR);
    }
    return $response;
  }

}
