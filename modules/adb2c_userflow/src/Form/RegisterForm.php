<?php

namespace Drupal\adb2c_userflow\Form;

use Drupal\adb2c_userflow\ADB2CAuthentication;
use Drupal\adb2c_userflow\MailNotifier;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Locale\CountryManager;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Url;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Drupal\user\Entity\User;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Form for RegisterForm.
 */
class RegisterForm extends FormBase {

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
   * The ADB2C library.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * The Mail Notifier.
   *
   * @var \Drupal\adb2c_userflow\MailNotifier
   */
  protected $MailNotifier;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'adb2c_register_form';
  }

  /**
   * Constructs a new RegisterForm.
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
   *   The ADB2C library.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\adb2c_userflow\MailNotifier $mail_notifier
   *   The Mail Notifier.
   */
  public function __construct(
    ADB2CAuthentication $b2c_authenticate,
    ConfigFactoryInterface $config_factory,
    RequestStack $request_stack,
    LoggerChannelFactoryInterface $logger_factory,
    MessengerInterface $messenger,
    Adb2cLibrary $adb2c_library,
    EntityTypeManagerInterface $entity_type_manager,
    MailNotifier $mail_notifier,
  ) {
    $this->b2cAuthenticate = $b2c_authenticate;
    $this->configFactory = $config_factory;
    $this->requestStack = $request_stack;
    $this->loggerFactory = $logger_factory;
    $this->messenger = $messenger;
    $this->Adb2cLibrary = $adb2c_library;
    $this->entityTypeManager = $entity_type_manager;
    $this->MailNotifier = $mail_notifier;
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
      $container->get('adb2c_userflow.mail_notifier')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $brand_name = $this->configFactory->get('global_config.settings')->get('current_brand');
    $current_request = $this->requestStack->getCurrentRequest();
    $base_url = $current_request->getSchemeAndHttpHost();
    $form['#attributes']['class'][] = 'register-form adb2c-forms';

    // Two column wrapper.
    $form['twocolumn_markup_prefix'] = [
      '#type' => 'markup',
      '#markup' => '
      <div class="register-form__inner adb2c-register-forms__inner"> <div class="two-column-layout"> 
        <div class="column-1">
          <div class="logo"><a class="logo" href="/" title="Home" alt="Home"><img class="image" src="/themes/customs/fujibase/images/logo.svg" alt="Home" title="Home" width="206" height="46"></a></div>
          <h3 class="h3">Already have an account?</h3>',
      '#allowed_tags' => ['div', 'h3', 'img', 'a'],
    ];

    $form['login_button'] = [
      '#type' => 'submit',
      '#value' => $this->t('Login'),
      '#name' => 'login',
      '#prefix' => '<div class="login-cta"',
      '#suffix' => '</div></div>',
      '#limit_validation_errors' => [],
      '#submit' => ['::loginSubmitHandler'],
    ];

    // Markup field.
    $form['newcustomer_markup'] = [
      '#type' => 'markup',
      '#markup' => '<div class="column-2"><div class="form-inner"><h3 class="title">' . $this->t('New Customer') . '</h3>',
      '#allowed_tags' => ['div', 'h3', 'img', 'a'],
    ];

    // Email field.
    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#placeholder' => 'Email Address *',
    ];

    // Password field.
    $form['password'] = [
      '#type' => 'password',
      '#title' => $this->t('Password'),
      '#placeholder' => 'Password *',
      '#required' => TRUE,
    ];

    // Confirm password field.
    $form['confirm_password'] = [
      '#type' => 'password',
      '#title' => $this->t('Confirm Password'),
      '#placeholder' => 'Confirm Password *',
      '#required' => TRUE,
    ];

    // First name field.
    $form['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('First Name'),
      '#placeholder' => 'First Name *',
      '#required' => TRUE,
    ];

    // Last name field.
    $form['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Last Name'),
      '#placeholder' => 'Last Name *',
      '#required' => TRUE,
    ];

    $country_options=array_merge(['_none' => 'Country/Region *'],CountryManager::getStandardList());

    $form['country'] = [
      '#type' => 'select',
      '#title' => $this->t('Country'),
      '#options' => $country_options,
      '#default_value' =>  '_none',
    ];

    // Consent name field with dynamic brand name and base URL.
    $form['consent'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I agree to GC’s <a href=":terms_url" target="_blank">Terms</a> & <a href=":privacy_url" target="_blank">Privacy Policy</a>.', [
        ':terms_url' => $base_url . '/' . $brand_name . '/legal/terms',
        ':privacy_url' => $base_url . '/' . $brand_name . '/legal/privacy',
      ]),
      '#required' => TRUE,
      '#markup' => '<p>' . $this->t('By registering, you agree to our <a href=":terms_url" target="_blank">Terms of Service</a> and <a href=":privacy_url" target="_blank">Privacy Policy</a>.', [
        ':terms_url' => $base_url . '/' . $brand_name . '/legal/terms',
        ':privacy_url' => $base_url . '/' . $brand_name . '/legal/privacy',
      ]) . '</p>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Create Account'),
      '#markup' => '</div></div></div></div>',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    if ($form_state->getTriggeringElement()['#name'] != 'login') {

      $email = $form_state->getValue('email');
      $user = $this->entityTypeManager->getStorage('user')->loadByProperties(['mail' => $email]);
      if ($user) {
        $form_state->setErrorByName('email', $this->t('User with the given email already exsists.'));
      }
      $password = $form_state->getValue('password');
      $confirm_password = $form_state->getValue('confirm_password');

      // Check if password matches.
      if ($password !== $confirm_password) {
        $form_state->setErrorByName('confirm_password', $this->t('The passwords do not match.'));
      }

      // Check password strength.
      if (strlen($password) < 8) {
        $form_state->setErrorByName('password', $this->t('The password must be at least 8 characters long.'));
      }
      if (!preg_match('/[A-Za-z]/', $password)) {
        $form_state->setErrorByName('password', $this->t('The password must contain at least one letter.'));
      }
      if (!preg_match('/\d/', $password)) {
        $form_state->setErrorByName('password', $this->t('The password must contain at least one number.'));
      }

      $first_name = $form_state->getValue('first_name');
      if (!$first_name) {
        $form_state->setErrorByName('first_name', $this->t('Please enter First Name'));
      }
      $last_name = $form_state->getValue('last_name');
      if (!$last_name) {
        $form_state->setErrorByName('last_name', $this->t('Please enter Last Name'));
      }

      $country = $form_state->getValue('country');
      if ($country == '_none') {
        $form_state->setErrorByName('country', $this->t('Please enter Country/Region'));
      }
    }
  }

  /**
   * Second step submit handler (default form submission).
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    try {
      $destination = $this->requestStack->getCurrentRequest()->query->get('destination');
      $url = $this->getRedirectUrlFromDestination($destination);
      $first_name = $form_state->getValues()['first_name'];
      $last_name = $form_state->getValues()['last_name'];
      $email = $form_state->getValues()['email'];
      $password = $form_state->getValues()['password'];
      $country = $form_state->getValues()['country'];

      $user_info = [
        'displayName' => $first_name . ' ' . $last_name,
        'givenName' => $first_name,
        'surname' => $last_name,
        'email' => $email,
        'password' => $password,
        'country' => $country,
        'userRole' => 'event_customer',
        'mobileNumber' => '',
      ];
      // Log the user info (except password)
      $this->loggerFactory->get('adb2c_userflow')->info('Attempting to create user: @email', ['@email' => $email]);

      // Create user in ADB2C.
      $b2c_user = $this->b2cAuthenticate->createUser($user_info);
      if (
        isset($b2c_user['error']) &&
        isset($b2c_user['error']['details'][0]['code']) &&
        $b2c_user['error']['details'][0]['code'] == 'ObjectConflict' &&
        $b2c_user['error']['details'][0]['target'] == 'userPrincipalName'
      ) {
        throw new \Exception('User with same email id already exsist.');
      }
      elseif (isset($b2c_user['error'])) {
        $message = $b2c_user['error']['code'] . ' : ' . $email . ' : ' . $b2c_user['error']['message'];
        $this->loggerFactory->get('adb2c_userflow')->error('Error creating user: @message', ['@message' => $message]);
        throw new \Exception($message);
      }
      else {
        $this->loggerFactory->get('adb2c_userflow')->info('Successfully created user in ADB2C: @email', ['@email' => $email]);

        // If user does not exist, then create the user in Drupal.
        $user = User::create([
          'name' => $email,
          'mail' => $email,
          'status' => 1,
          'roles' => ['authenticated', 'event_customer'],
          'field_country' => $country,
          'field_first_name' => $first_name,
          'field_last_name' => $last_name,
        ]);
        $user->save();
        $data = [
          'email' => $email,
          'username' => $first_name . ' ' . $last_name,
        ];
        $this->MailNotifier->sendMail('user_creation_event_customer', $data);
        $this->loggerFactory->get('adb2c_userflow')->info('Successfully created user in Drupal: @email', ['@email' => $email]);
      }
      $client_name = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app') ?? '';
      $response = $this->Adb2cLibrary->redirectToOpenIdLogin($client_name, $url);
      $form_state->setResponse($response);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('adb2c_userflow')->error('Exception occurred during registration: @message', ['@message' => $e->getMessage()]);
      $this->messenger->addError($e->getMessage());
    }

  }

  /**
   * Submit handler for login button.
   */
  public function loginSubmitHandler(array &$form, FormStateInterface $form_state) {
    $destination = $this->requestStack->getCurrentRequest()->query->get('destination');
    $default = $this->configFactory->get('openid_connect.settings')->get('redirect_login') ?: NULL;
    $url = $destination ?? $default;
    $client_name = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app') ?? '';
    $response = $this->Adb2cLibrary->redirectToOpenIdLogin($client_name, $url);
    $form_state->setResponse($response);
  }

  /**
   * Helper function to generate redirect url.
   */
  public function getRedirectUrlFromDestination($destination) {
    if ($destination) {
      return Url::fromUserinput($destination)->toString();
    }
    else {
      $default = $this->configFactory->get('openid_connect.settings')->get('redirect_login') ?: '/';
      return $default ? Url::fromUserinput($default)->toString() : $default;
    }
    return NULL;
  }

}
