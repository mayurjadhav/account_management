<?php

namespace Drupal\adb2c_sso_login\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Routing\TrustedRedirectResponse;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Response;

/**
 * Controller for Dealer and Clinical Information.
 */
class PartnerSiteLogout extends ControllerBase {

  /**
   * Clinical Info Update.
   */
  public function performPartnerLogout() {
    // Get partner site logout url.
    $config = $this->config('adb2c_sso_login.settings');
    $partner_domain_logout_url = $config->get('adb2c_partner_domain_logout_url') ?? '';
    if (!$partner_domain_logout_url) {
      throw new \Exception('Partner domain logout url not set.');
    }
    $partner_domain_logout_url .= '?sso_logout=1';
    // Get endsession endpoint of SSO Client.
    $app = $config->get('adb2c_app') ?? '';
    if (!$app) {
      throw new \Exception('ADB2C app config not set.');
    }
    $client = $this->entityTypeManager()->getStorage('openid_connect_client')->loadByProperties(['id' => $app]);
    $client = reset($client);
    $end_session_endpoint = $client->getPlugin()->getEndpoints()['end_session'];

    // Create sso logout url with redirect url of current site.
    $language = $this->languageManager()->getCurrentLanguage();
    $default_url = Url::fromRoute(
      'adb2c_sso_login.redirect_to_regional_site',
      [],
      [
        'language' => $language,
        'absolute' => TRUE,
      ],
    )->toString(TRUE);
    $url_options['query']['post_logout_redirect_uri'] = $default_url->getGeneratedUrl();
    $end_session_endpoint = Url::fromUri($end_session_endpoint, $url_options)->toString(TRUE)->getGeneratedUrl();

    // Show custom html with redirection after 5 seconds.
    $html = <<<EOT
    <!DOCTYPE html>
    <html>
      <head>
        <meta http-equiv="refresh" content="5; url=$end_session_endpoint">
        <title>Redirecting...</title>
      </head>
      <body>
        <img style="display: none;" src="$partner_domain_logout_url"/>
        <p>Logging out. Please wait. You will be redirected in 5 seconds. If not, <a href="$end_session_endpoint">click here</a>.</p>
      </body>
    </html>
    EOT;

    // Return the response.
    $response = new Response($html);
    return $response;
  }

  /**
   * Clinical Info Update.
   */
  public function redirectToRegionalSite() {
    $url = NULL;
    $config = $this->config('adb2c_sso_login.settings');

    if ($config->get('adb2c_redirect_to_partner_domain')) {
      $url = $this->config('adb2c_sso_login.settings')->get('adb2c_partner_domain') ?? NULL;
    }

    if (!$url) {
      $redirect_logout = $this->config('openid_connect.settings')->get('redirect_logout') ?? '';
      if ($redirect_logout) {
        $url = Url::fromUri('internal:/' . ltrim($redirect_logout, '/'))->toString();
      }
      else {
        $url = Url::fromRoute('<front>')->toString();
      }
    }
    $response = new TrustedRedirectResponse($url);
    $response->send();
  }

}
