<?php

namespace Drupal\adb2c_sso_login\Plugin\rest\resource;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\rest\Plugin\ResourceBase;
use Drupal\rest\ResourceResponse;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a user update REST resource.
 *
 * @RestResource(
 *   id = "user_update_resource",
 *   label = @Translation("User Update Resource"),
 *   uri_paths = {
 *     "create" = "/api/userprofile/update"
 *   }
 * )
 */
class UserUpdateResource extends ResourceBase {

  /**
   * The logger service.
   *
   * @var \Psr\Log\LoggerInterface
   */
  protected $loggedUser;

  /**
   * The Entity Type Manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The ADB2C service.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * {@inheritdoc}
   */
  public function __construct(
    array $config,
    $module_id,
    $module_definition,
    array $serializer_formats,
    LoggerInterface $logger,
    AccountProxyInterface $current_user,
    EntityTypeManagerInterface $entity_type_manager,
    Adb2cLibrary $Adb2cLibrary
  ) {
    parent::__construct($config, $module_id, $module_definition, $serializer_formats, $logger);
    $this->loggedUser = $current_user;
    $this->entityTypeManager = $entity_type_manager;
    $this->Adb2cLibrary = $Adb2cLibrary;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $config, $module_id, $module_definition) {
    return new static(
      $config,
      $module_id,
      $module_definition,
      $container->getParameter('serializer.formats'),
      $container->get('logger.factory')->get('user_update_resource'),
      $container->get('current_user'),
      $container->get('entity_type.manager'),
      $container->get('adb2c_sso_login.library'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function post(Request $request) {
    return $this->updateUser($request);
  }

  /**
   * {@inheritdoc}
   */
  protected function updateUser(Request $request) {
    $response_data = [];
    try {
      $encryptedData = json_decode($request->getContent(), TRUE);
      $decryptData = $this->Adb2cLibrary->decryptData($encryptedData['data']);
      $data = json_decode($decryptData, TRUE);
      if (empty($data['first_name']) || empty($data['last_name']) || empty($data['country']) || empty($data['mobile_number'])) {
        throw new \Exception('Missing required fields: first_name, last_name, country, or mobile_number.');
      }

      $user_ids = $this->entityTypeManager->getStorage('user')->loadByProperties(['mail' => $data['email']]);
      if ($user_ids) {
        $uid = reset($user_ids);
        $user = $this->entityTypeManager->getStorage('user')->load($uid->id());
      }
      if (!$user) {
        $response_data = [
          'status' => 'success',
          'message' => 'No user found.',
        ];
        return new ResourceResponse($response_data);
      }

      $user->set('field_first_name', $data['first_name']);
      $user->set('field_last_name', $data['last_name']);
      $user->set('field_country', $data['country']);
      $user->set('field_mobile_number', $data['mobile_number']);
      $user->save();

      $response_data = [
        'status' => 'success',
        'message' => 'User updated successfully.',
      ];
    }
    catch (\Exception $e) {
      $this->logger->error('Error: @message', ['@message' => $e->getMessage()]);
      $response_data = [
        'status' => 'error',
        'message' => $e->getMessage(),
      ];
    }

    return new ResourceResponse($response_data);
  }

}
