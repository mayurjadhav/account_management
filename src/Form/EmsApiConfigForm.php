<?php

namespace Drupal\gc_account_management\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure EMS Event settings for this site.
 */
class EmsApiConfigForm extends ConfigFormBase {

  /**
   * Config settings.
   *
   * @var string
   */
  const SETTINGS = 'gc_account_management.settings';

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'gc_account_management_ems_api_config_form';
  }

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
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(static::SETTINGS);
    $form['event_endpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('EMS Event Endpoint'),
      '#description' => $this->t('This is the API Endpoint to get the Event list.'),
      '#default_value' => $config->get('event_endpoint'),
    ];

    $form['cross_site_user_update_endpoint'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Cross Site User Update Endpoint'),
      '#description' => $this->t('This is the API Endpoint to update the details across sites.'),
      '#default_value' => $config->get('cross_site_user_update_endpoint'),
    ];

    $form['ems_base_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('EMS Base URL'),
      '#description' => $this->t('Please enter the EMS Base URL without a trailing slash'),
      '#default_value' => $config->get('ems_base_url'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    // Retrieve the configuration.
    $this->configFactory->getEditable(static::SETTINGS)
      ->set('event_endpoint', $form_state->getValue('event_endpoint'))
      ->set('cross_site_user_update_endpoint', $form_state->getValue('cross_site_user_update_endpoint'))
      ->set('ems_base_url', $form_state->getValue('ems_base_url'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
