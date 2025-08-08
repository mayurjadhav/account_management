<?php

namespace Drupal\adb2c_sso_login\Form;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure AD B2C settings for this site.
 */
class Adb2cConfigForm extends ConfigFormBase {

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Class constructor.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The factory for configuration objects.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(ConfigFactoryInterface $config_factory, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($config_factory);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('config.factory'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * Config settings.
   *
   * @var string
   */
  const SETTINGS = 'adb2c_sso_login.settings';

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [
      static::SETTINGS,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'adb2c_sso_login';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(static::SETTINGS);

    $clients = $this->entityTypeManager->getStorage('openid_connect_client')->loadByProperties(['status' => TRUE]);

    foreach ($clients as $client_id => $client) {
      $options[$client_id] = $client->label();
    }

    $form['adb2c_app'] = [
      '#title' => $this->t('Azure AD B2C App'),
      '#description' => $this->t('Add the Azure AD B2C App for current site.'),
      '#type' => 'select',
      '#options' => $options,
      '#default_value' => $config->get('adb2c_app') ?? '',
    ];

    $form['adb2c_app_token_url'] = [
      '#title' => $this->t('Azure AD B2C App Token Url'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_app_token_url') ?? '',
    ];

    $form['adb2c_app_parent_client_id'] = [
      '#title' => $this->t('Azure AD B2C Parent Client ID.'),
      '#description' => $this->t('Client id of application which is mentioned as "b2c-extensions-app. Do not modify. Used by AADB2C for storing user data.". It should be added without hypens.'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_app_parent_client_id') ?? '',
    ];

    $form['adb2c_app_issuer'] = [
      '#title' => $this->t('Azure AD B2C App Issuer'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_app_issuer') ?? '',
    ];

    $form['adb2c_api_baseurl'] = [
      '#title' => $this->t('Azure AD B2C API base URL'),
      '#description' => $this->t('Base URL of the Azure AD B2C API. This is used to construct the API endpoints.'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_api_baseurl') ?? 'https://graph.microsoft.com/',
    ];

    $form['adb2c_api_version'] = [
      '#title' => $this->t('Azure AD B2C API Version'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_api_version') ?? 'v1.0',
    ];

    $form['adb2c_app_reset_password_url'] = [
      '#title' => $this->t('Azure AD B2C Reset Password URL.'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_app_reset_password_url') ?? '',
    ];

    $form['adb2c_host_domain'] = [
      '#title' => $this->t('Azure AD B2C Host Domain'),
      '#description' => $this->t('URL of Host domain.'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_host_domain') ?? '',
    ];

    $form['adb2c_registration_url'] = [
      '#title' => $this->t('Azure AD B2C registration path'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_registration_url') ?? '',
    ];

    $form['adb2c_employee_ad_app'] = [
      '#title' => $this->t('AD Employee AD App'),
      '#type' => 'select',
      '#options' => $options,
      '#default_value' => $config->get('adb2c_employee_ad_app') ?? '',
    ];

    $form['adb2c_employee_login_url'] = [
      '#title' => $this->t('AD Employee Login URL'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_employee_login_url') ?? '',
    ];

    $form['adb2c_partner_domain'] = [
      '#title' => $this->t('Azure AD B2C Partner Domain'),
      '#description' => $this->t('URL of partner domain with which the SSO should work.'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_partner_domain') ?? '',
    ];

    $form['adb2c_partner_domain_logout_url'] = [
      '#title' => $this->t('Azure AD B2C Partner Domain Logout URL'),
      '#type' => 'textfield',
      '#default_value' => $config->get('adb2c_partner_domain_logout_url') ?? '',
    ];

    $form['adb2c_redirect_to_partner_domain'] = [
      '#title' => $this->t('After logout redirect user to partner domain.'),
      '#type' => 'checkbox',
      '#default_value' => $config->get('adb2c_redirect_to_partner_domain') ?? '',
    ];
    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->configFactory->getEditable(static::SETTINGS)
      ->set('adb2c_app', $form_state->getValue('adb2c_app'))
      ->set('adb2c_app_parent_client_id', $form_state->getValue('adb2c_app_parent_client_id'))
      ->set('adb2c_app_reset_password_url', $form_state->getValue('adb2c_app_reset_password_url'))
      ->set('adb2c_app_token_url', $form_state->getValue('adb2c_app_token_url'))
      ->set('adb2c_app_issuer', $form_state->getValue('adb2c_app_issuer'))
      ->set('adb2c_api_baseurl', $form_state->getValue('adb2c_api_baseurl'))
      ->set('adb2c_api_version', $form_state->getValue('adb2c_api_version'))
      ->set('adb2c_host_domain', $form_state->getValue('adb2c_host_domain'))
      ->set('adb2c_registration_url', $form_state->getValue('adb2c_registration_url'))
      ->set('adb2c_employee_ad_app', $form_state->getValue('adb2c_employee_ad_app'))
      ->set('adb2c_employee_login_url', $form_state->getValue('adb2c_employee_login_url'))
      ->set('adb2c_partner_domain', $form_state->getValue('adb2c_partner_domain'))
      ->set('adb2c_partner_domain_logout_url', $form_state->getValue('adb2c_partner_domain_logout_url'))
      ->set('adb2c_redirect_to_partner_domain', $form_state->getValue('adb2c_redirect_to_partner_domain'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
