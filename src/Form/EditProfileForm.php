<?php

namespace Drupal\account_management\Form;

use Drupal\adb2c_userflow\ADB2CAuthentication;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\CloseModalDialogCommand;
use Drupal\Core\Ajax\RedirectCommand;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Locale\CountryManager;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\externalauth\AuthmapInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\adb2c_sso_login\UserUpdateApiService;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Form for EditProfileForm.
 */
class EditProfileForm extends FormBase {

  use StringTranslationTrait;

  /**
   * The configuration factory service.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The request stack service.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack
   */
  protected $requestStack;

  /**
   * The logger factory service.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * The  ADB2C library.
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
   * The external authmap service.
   *
   * @var \Drupal\externalauth\AuthmapInterface
   */
  protected $authmap;

  /**
   * The messenger service.
   *
   * @var \Drupal\Core\Messenger\MessengerInterface
   */
  protected $messenger;

  /**
   * The User Update Api Service.
   *
   * @var \Drupal\adb2c_sso_login\UserUpdateApiService
   */
  protected $userUpdateApiService;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'adb2c_edit_profile_form';
  }

  /**
   * Constructs a new EditProfileForm.
   *
   * @param \Drupal\adb2c_userflow\ADB2CAuthentication $b2c_authenticate
   *   The adb2c authenticate service.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The Config factory.
   * @param \Symfony\Component\HttpFoundation\RequestStack $request_stack
   *   The request stack service.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger service.
   * @param \Drupal\Core\Messenger\MessengerInterface $messenger
   *   The messenger service.
   * @param \Drupal\adb2c_sso_login\Adb2cLibrary $adb2c_library
   *   The  ADB2C library.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\externalauth\AuthmapInterface $authmap
   *   The external authmap service.
   * @param \Drupal\adb2c_sso_login\UserUpdateApiService $user_update_api_service
   *   The User Update Api service.
   */
  public function __construct(
    ADB2CAuthentication $b2c_authenticate,
    ConfigFactoryInterface $config_factory,
    RequestStack $request_stack,
    LoggerChannelFactoryInterface $logger_factory,
    MessengerInterface $messenger,
    Adb2cLibrary $adb2c_library,
    EntityTypeManagerInterface $entity_type_manager,
    AuthmapInterface $authmap,
    UserUpdateApiService $user_update_api_service,
  ) {
    $this->b2cAuthenticate = $b2c_authenticate;
    $this->configFactory = $config_factory;
    $this->requestStack = $request_stack;
    $this->loggerFactory = $logger_factory;
    $this->messenger = $messenger;
    $this->Adb2cLibrary = $adb2c_library;
    $this->entityTypeManager = $entity_type_manager;
    $this->authmap = $authmap;
    $this->userUpdateApiService = $user_update_api_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('adb2c_userflow.b2c_authenticate'),
      $container->get('config.factory'),
      $container->get('request_stack'),
      $container->get('logger.factory'),
      $container->get('messenger'),
      $container->get('adb2c_sso_login.library'),
      $container->get('entity_type.manager'),
      $container->get('externalauth.authmap'),
      $container->get('adb2c_sso_login.user_update_api_consumer_service'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $user = $this->entityTypeManager->getStorage('user')->load($this->currentUser()->id());
    $form['#attributes']['class'][] = 'register-form adb2c-forms';

    $form['profile_information_details'] = [
      '#type' => 'container',
      '#attributes' => [
        'class' => ['edit-my-profile'],
      ],
    ];

    $form['#attached']['library'][] = 'fujibase/edit-user-account';

    $form['profile_information_details']['edit_profile_link'] = [
      '#type' => 'markup',
      '#markup' => '<div class="edit-profile"></div>',
    ];

    $first_name = $user->get('field_first_name')->value;
    $form['profile_information_details']['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('First Name'),
      '#placeholder' => 'First Name',
      '#required' => TRUE,
      '#default_value' => $first_name,
      '#prefix' => '<div class="wrapper"><div class="my-profile__first-name">',
      '#suffix' => '</div>',
    ];

    $last_name = $user->get('field_last_name')->value;
    $form['profile_information_details']['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Last Name'),
      '#placeholder' => 'Last Name',
      '#required' => TRUE,
      '#default_value' => $last_name,
      '#prefix' => '<div class="my-profile__last-name">',
      '#suffix' => '</div></div>',
    ];

    $form['profile_information_details']['communication'] = [
      '#type' => 'markup',
      '#markup' => '<div class="emergency-contact"><div class="h6">Emergency Contact</div><p>In the event of an emergency, the  will contact participants directly</p></div>',
    ];

    $mobile_number = $user->get('field_mobile_number')->value;
    $form['profile_information_details']['field_mobile_number'] = [
      '#type' => 'phone_international',
      '#title' => $this->t('Mobile Number'),
      '#required' => TRUE,
      '#default_value' => $mobile_number,
      '#prefix' => '<div class="wrapper"><div class="my-profile__mobile-number">',
      '#suffix' => '</div>',
    ];
    if (empty($mobile_number)) {
      $form['profile_information_details']['field_mobile_number']['#country'] = 'BE';
    }

    $email = $user->getEmail();
    $form['profile_information_details']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#placeholder' => 'Email Address *',
      '#default_value' => $email,
      '#attributes' => ['disabled' => 'disabled'],
      '#prefix' => '<div class="my-profile__email">',
      '#suffix' => '</div>',
    ];

    $country = $user->get('field_country')->value;
    $form['profile_information_details']['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Country'),
      '#required' => TRUE,
      '#default_value' => $country,
      '#options' => CountryManager::getStandardList(),
      '#prefix' => '<div class="my-profile__country">',
      '#suffix' => '</div></div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Details'),
      '#ajax' => [
        'callback' => '::ajaxSubmitHandler',
        'wrapper' => 'ajax-message-wrapper',
        'method' => 'replace',
        'effect' => 'fade',
      ],
    ];

    $form['actions']['close_modal'] = [
      '#type' => 'button',
      '#value' => $this->t('Cancel'),
      '#attributes' => [
        'class' => ['close-modal-button'],
        'data-dismiss' => 'modal',
      ],
      '#ajax' => [
        'callback' => '::closeModalCallback',
        'event' => 'click',
      ],
      '#markup' => '</div>',
    ];
    $form['#prefix'] = '<div id="ajax-message-wrapper">';
    $form['#suffix'] = '</div>';
    $form['#attached']['library'][] = 'account_management/profile_redirect';
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    if (empty($form_state->getValue('first_name'))) {
      $form_state->setErrorByName('first_name', $this->t('Please enter First Name'));
    }
    if (empty($form_state->getValue('last_name'))) {
      $form_state->setErrorByName('last_name', $this->t('Please enter Last Name'));
    }
    if (empty($form_state->getValue('field_mobile_number'))) {
      $form_state->setErrorByName('field_mobile_number', $this->t('Please enter mobile number.'));
    }
    if (empty($form_state->getValue('country'))) {
      $form_state->setErrorByName('country', $this->t('Please select country.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {}

  /**
   * AJAX callback to update the form without page reload.
   */
  public function ajaxSubmitHandler(array &$form, FormStateInterface $form_state) {
    if ($form_state->getErrors()) {
      // Return the form with errors in the modal.
      return $form;
    }
    else {
      $response = new AjaxResponse();
      $user = $this->entityTypeManager->getStorage('user')->load($this->currentUser()->id());
      $email = $user->getEmail();

      if ($user) {
        $first_name = $form_state->getValue('first_name');
        $last_name = $form_state->getValue('last_name');
        $country = $form_state->getValue('country');
        $field_mobile_number = $form_state->getValue('field_mobile_number');
        $extension_id = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app_parent_client_id') ?? '';

        $user_info = [
          'displayName' => $first_name . ' ' . $last_name,
          'givenName' => $first_name,
          'surname' => $last_name,
          'country' => $country,
          'extension_' . $extension_id . '_MobileNumber' => $field_mobile_number,
        ];

        $adb2cid = $this->authmap->get($user->id(), 'openid_connect.ad_login');
        $this->loggerFactory->get('account_management')->info('User ADB2C ID: @adb2cid', ['@adb2cid' => $adb2cid]);

        $b2c_user = [];
        if ($adb2cid) {
          $b2c_user = $this->b2cAuthenticate->updateUser($adb2cid, $user_info);
        }

        if (isset($b2c_user['error'])) {
          $message = $b2c_user['error']['code'] . ' : ' . $email . ' : ' . $b2c_user['error']['message'];
          $this->loggerFactory->get('account_management')->error('Error updating user: @message', ['@message' => $message]);
          $this->messenger->addError($message);
          return $form;
        }
        else {
          $this->loggerFactory->get('account_management')->info('Successfully updated user in ADB2C: @email', ['@email' => $email]);
          $datatosync = [
            "email" => $email,
            "first_name" => $first_name,
            "last_name" => $last_name,
            "country" => $country,
            "mobile_number" => $field_mobile_number,
          ];
          $api_response = $this->userUpdateApiService->crossSiteUserUpdateRequest($datatosync);
          if (isset($api_response['status']) && $api_response['status'] === 'error') {
            $this->loggerFactory->get('account_management')->error('Error updating user in EMS site: @error', ['@error' => $response['error']]);
            $this->messenger->addError($api_response['error']);
            return $form;
          }
          else {
            $this->loggerFactory->get('account_management')->info('Successfully updated user on EMS: @email', ['@email' => $email]);
            $user->set('field_first_name', $first_name);
            $user->set('field_last_name', $last_name);
            $user->set('field_country', $country);
            $user->set('field_mobile_number', $field_mobile_number);
            $user->save();
            $this->loggerFactory->get('account_management')->info('Successfully updated user in Drupal: @email', ['@email' => $email]);
            $this->messenger->addStatus($this->t('Information saved successfully.'));

            $url = Url::fromRoute('account_management.user_my_profile_page')->toString();
            $response->addCommand(new CloseModalDialogCommand());
            $response->addCommand(new RedirectCommand($url));
            return $response;
          }
        }
      }
    }
  }

  /**
   * AJAX callback to Close modal form without page reload.
   */
  public function closeModalCallback(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $response->addCommand(new CloseModalDialogCommand());
    return $response;
  }

}
