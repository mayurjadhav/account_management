<?php

namespace Drupal\adb2c_userflow;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\message\Entity\Message;
use Drupal\message_notify\MessageNotifier;

/**
 * Base Class for EmsNotificationsService.
 *
 * @package Drupal\adb2c_sso_login
 */
class MailNotifier {

  /**
   * Message Notifier.
   *
   * @var \Drupal\message_notify\MessageNotifier
   */
  protected $messageNotifier;

  /**
   * Drupal\Core\Config\ConfigFactoryInterface definition.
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
   * EmsNotifications constructor.
   *
   * @param \Drupal\message_notify\MessageNotifier $message_notifier
   *   The Message Notifier.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   Configuration Interface.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   */
  public function __construct(
    MessageNotifier $message_notifier,
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
  ) {
    $this->messageNotifier = $message_notifier;
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * Implements function to send email.
   */
  public function sendMail($template, $data = []) {
    $site_mail = $this->configFactory->get('system.site')->get('mail');

    switch ($template) {
      case 'user_creation_kol':
      case 'user_creation_dealer':
        $message = Message::create(['template' => $template]);
        $options = [
          'mail' => $data['email'],
          'from' => $site_mail,
        ];
        $message->set('field_user_name', $data['username']);
        $message->set('field_reset_password', $this->getResetPasswordUrl());
        $message->save();
        // Send message to message creator(in this case = node author).
        $this->messageNotifier->send($message, $options);
        break;

      case 'user_creation_event_customer':
        $message = Message::create(['template' => $template]);
        $options = [
          'mail' => $data['email'],
          'from' => $site_mail,
        ];
        $message->set('field_user_name', $data['username']);
        $config = $this->configFactory->get('adb2c_sso_login.settings');
        $message->set('field_user_one_time_login', $config->get('adb2c_host_domain'));
        $message->save();
        // Send message to message creator(in this case = node author).
        $this->messageNotifier->send($message, $options);
        break;
    }

  }

  /**
   * Helper function to create ADB2C reset password url.
   */
  public function getResetPasswordUrl() {
    $config = $this->configFactory->get('adb2c_sso_login.settings');
    $reset_password_url = $config->get('adb2c_app_reset_password_url');
    $adb2c_app = $this->configFactory->get('adb2c_sso_login.settings')->get('adb2c_app') ?? '';
    $client = $this->entityTypeManager->getStorage('openid_connect_client')
      ->loadByProperties(['id' => $adb2c_app])[$adb2c_app];
    $settings = $client->get('settings');
    $client_id = $settings['client_id'];
    $query = [
      'client_id' => $client_id,
      'nonce' => 'defaultNonce',
      'redirect_uri' => $config->get('adb2c_host_domain') . '/customer/post_password_reset',
      'scope' => 'openid',
      'response_type' => 'id_token',
      'prompt' => 'login',
    ];
    $query = http_build_query($query);
    $reset_password_url = $reset_password_url . '&' . $query;
    return $reset_password_url;
  }

}
