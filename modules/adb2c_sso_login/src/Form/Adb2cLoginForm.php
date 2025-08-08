<?php

namespace Drupal\adb2c_sso_login\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\adb2c_sso_login\Adb2cLibrary;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Create AD B2C Login form.
 */
class Adb2cLoginForm extends FormBase {

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The ADB2C library.
   *
   * @var \Drupal\adb2c_sso_login\Adb2cLibrary
   */
  protected $Adb2cLibrary;

  /**
   * The constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\adb2c_sso_login\Adb2cLibrary $adb2c_library
   *   The ADB2C library.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    Adb2cLibrary $adb2c_library
  ) {
    $this->configFactory = $config_factory;
    $this->Adb2cLibrary = $adb2c_library;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): Adb2cLoginForm {
    return new static(
      $container->get('config.factory'),
      $container->get('adb2c_sso_login.library')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'adb2c_login_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state, $arg = NULL) {

    $app = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app') ?? '';
    $form['openid_connect_client_' . $app . '_login'] = [
      '#type' => 'submit',
      '#value' => $this->t('Log in'),
      '#name' => $app,
      '#prefix' => '<div>',
      '#suffix' => '</div>',
      '#attributes' => [
        'class' => ['btn', 'btn-primary', 's-logout-link'],
      ],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $client_name = $form_state->getTriggeringElement()['#name'];
    $response = $this->Adb2cLibrary->redirectToOpenIdLogin($client_name);
    $form_state->setResponse($response);
  }

}
