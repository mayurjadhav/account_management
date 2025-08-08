<?php

namespace Drupal\account_management\Controller;

use Drupal\Core\Config\ConfigFactory;
use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides controller for managing events.
 */
class ManageEventsController extends ControllerBase {

  /**
   * The HTTP client.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The logger channel.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $logger;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactory
   */
  protected $configFactory;

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountProxyInterface
   */
  protected $currentUser;

  /**
   * The Adb2c Token validator.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $jwtTokenValidator;

  /**
   * Constructs the controller.
   */
  public function __construct(
    ClientInterface $http_client,
    LoggerChannelFactoryInterface $loggerFactory,
    ConfigFactory $configFactory,
    AccountProxyInterface $current_user,
    Adb2cLibrary $jwtTokenValidator
  ) {
    $this->httpClient = $http_client;
    $this->logger = $loggerFactory->get('account_management');
    $this->configFactory = $configFactory;
    $this->currentUser = $current_user;
    $this->jwtTokenValidator = $jwtTokenValidator;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('http_client'),
      $container->get('logger.factory'),
      $container->get('config.factory'),
      $container->get('current_user'),
      $container->get('adb2c_sso_login.library')
    );
  }

  /**
   * Builds the event listing page based on event type.
   *
   * @param string $eventType
   *   The type of event to fetch (upcomingEvents|pastEvents).
   *
   * @return array
   *   A render array for the events page.
   */
  public function build($eventType) {
    $events = [
      'Upcoming Events' => [],
      'Past Events' => [],
    ];

    try {
      $endpoint = $this->configFactory->get('account_management.settings')->get('event_endpoint');
      $mail = $this->currentUser->getEmail();
      $token = $this->jwtTokenValidator->generateJwtTokenForUser(['mail' => $mail]);
      $headers = [
        'Authorization' => 'Bearer ' . $token,
        'Content-Type' => 'application/json',
        'Accept' => 'application/json;odata=verbose',
      ];

      $response = $this->httpClient->request('GET', $endpoint, [
        'headers' => $headers,
        'verify' => FALSE,
      ]);

      $data = json_decode($response->getBody());
    }
    catch (GuzzleException $exception) {
      $this->logger->error('GuzzleException: @message', ['@message' => $exception->getMessage()]);
      return [
        '#theme' => 'account_management_events',
        '#response' => ['events' => $events],
      ];
    }

    if (!empty($data)) {
      $ems_base_url = $this->configFactory->get('account_management.settings')->get('ems_base_url');
      foreach ($data as $event) {
        $event->event_detail_link = $ems_base_url . '/order/' . $event->order_id . '/summary';
        if ($event->event_schedule === 'upcoming' && $eventType === 'upcomingEvents') {
          $events['Upcoming Events'][] = $event;
        }
        elseif ($event->event_schedule === 'past' && $eventType === 'pastEvents') {
          $events['Past Events'][] = $event;
        }
      }
    }

    return [
      '#theme' => 'account_management_events',
      '#response' => [
        'events' => $events,
        'event_type' => $eventType,
      ],
    ];
  }

  /**
   * Builds upcoming events.
   *
   * @return array
   *   A render array for the upcoming events page.
   */
  public function buildUpcomingEvents() {
    return $this->build('upcomingEvents');
  }

  /**
   * Builds past events.
   *
   * @return array
   *   A render array for the past events page.
   */
  public function buildPastEvents() {
    return $this->build('pastEvents');
  }

}
