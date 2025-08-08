# ADB2C SSO Login

## Overview

The **ADB2C SSO Login** module provides seamless Single Sign-On (SSO) integration for Drupal websites using Azure AD B2C or other OpenID Connect-compatible identity providers.

This module automatically logs users in based on an encrypted token set as a cookie. It supports user creation, role assignment, and account linking using Drupal's `externalauth`, `openid_connect` and `openid_connect_windows_aad` modules.

---

## Features

- Automatic user login using an encrypted `sso_token` cookie.
- Supports Azure AD B2C or compatible OpenID Connect providers.
- Automatically creates Drupal user accounts if they don't exist.
- Assigns user roles based on token data.
- Links external identity provider accounts using `externalauth`.
- Secure token handling through a custom library service.
- Logout handling to clear tokens and redirect appropriately.

---

## Requirements

- [OpenID Connect](https://www.drupal.org/project/openid_connect)
- [OpenID Connect Microsoft Azure AD client](https://www.drupal.org/project/openid_connect)
- [ExternalAuth](https://www.drupal.org/project/externalauth)
- PHP 7.4+
- Drupal 9.x or 10.x

---

## Installation

1. Place this module in your `modules/custom` directory:
   ```bash
   modules/custom/adb2c_sso_login

2. Enable the module via the Drupal UI or Drush:
   drush en adb2c_sso_login

3. Ensure the openid_connect and externalauth modules are also enabled.

4. Configure your OpenID Connect client settings and Azure AD B2C appropriately.

---

## OpenID Connect Integration

1. Configuration → People → OpenID Connect Windows → Azure AD

2. Get the Client key from the Azure ADB2C App and add client key.

3. Get the Secret key from the Azure ADB2C App and store secret key in environment variable or store it in the configuration.

4. Add ADB2C Authorization, Session & Token endpoints along with the policy name.

5. Update the Logout & Redirect URL on the Azure ADB2C app.
