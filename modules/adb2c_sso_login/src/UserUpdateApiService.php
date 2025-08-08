<?php

namespace Drupal\adb2c_sso_login;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use GuzzleHttp\ClientInterface;

/**
 * Class ApiService.
 *
 * @package Drupal\membership_consumer\Service
 */
class UserUpdateApiService {

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The logger service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $logger;

  /**
   * The config service.
   *
   * @var \Drupal\Core\Config\ConfigFactory
   */
  protected $configFactory;

  /**
   * The entity manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The current user service.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The JWT token validator service.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $jwtTokenValidator;

  /**
   * ApiService constructor.
   */
  public function __construct(
    ClientInterface $http_client,
    LoggerChannelFactoryInterface $loggerFactory,
    ConfigFactory $configFactory,
    EntityTypeManagerInterface $entity_type_manager,
    AccountProxyInterface $currentUser,
    Adb2cLibrary $jwt_token_validator
  ) {
    $this->httpClient = $http_client;
    $this->logger = $loggerFactory->get('user_update_api_service');
    $this->configFactory = $configFactory;
    $this->entityTypeManager = $entity_type_manager;
    $this->currentUser = $currentUser;
    $this->jwtTokenValidator = $jwt_token_validator;
  }

  /**
   * Makes a POST request to an external API.
   *
   * @param array $data
   *   The user detail array to send in the POST request.
   *
   * @return array
   *   The response data from the API.
   */
  public function crossSiteUserUpdateRequest($data) {
    $result = [];
    try {
      $base_url = $this->configFactory->get('account_management.settings')->get('ems_base_url');
      $endpoint = $base_url . $this->configFactory->get('account_management.settings')->get('cross_site_user_update_endpoint');
      $mail = $this->currentUser->getEmail();
      $token = $this->jwtTokenValidator->generateJwtTokenForUser(['mail' => $mail]);
      $encryptedData = $this->jwtTokenValidator->encryptData(json_encode($data, TRUE));
      $this->logger->error('Encrypted data: @data', ['@data' => $encryptedData]);
      $req_body = json_encode([
        'data' => $encryptedData,
      ], TRUE);
      if (empty($endpoint)) {
        throw new \Exception('Endpoint is not available.');
      }
      $headers = [
        'Authorization' => 'Bearer ' . $token,
        'Content-Type' => 'application/json',
        'Accept' => 'application/json;odata=verbose',
      ];
      $response_body = $this->httpClient->request('POST', $endpoint, [
        'headers' => $headers,
        'verify' => FALSE,
        'body' => $req_body,
      ]);
      $result = json_decode($response_body->getBody(), TRUE);
      $this->logger->debug('Response body: @body', ['@body' => $response_body->getBody()]);
    }
    catch (\Exception $exception) {
      $this->logger->error('Error during API request: @message', ['@message' => $exception->getMessage()]);
    }
    catch (GuzzleException $exception) {
      $this->logger->error('Error during API request: @message', ['@message' => $exception->getMessage()]);
    }

    return $result;
  }

}
