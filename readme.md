# Account Management

## Module Structure

```basah
account_management/
│
├── account_management.info.yml
├── account_management.module
├── account_management.routing.yml
├── account_management.links.menu.yml
├── account_management.services.yml
│
├── modules/
│   ├── adb2c_sso_login/      → Handles Azure AD B2C SSO login, JWT auth, and user updates.
│   └── adb2c_userflow/       → Manages user registration, password reset, and related flows.
│
└── src/
    └── AccountManagementLibrary.php
```

## Dependencies

1. Drupal Core 9/10+

2. PHP 8.1+ (Recommended)

3. Any required dependencies of the submodules (see their individual readme.md files).

## Installation

1. Copy the account_management folder into your Drupal site's modules/custom directory.

2. Enable the parent module along with required submodules:
   ```bash
   drush en account_management adb2c_sso_login adb2c_userflow
   drush cr

3. Configure submodules individually as per their README instructions.

## Submodules

1. ADB2C SSO Login (adb2c_sso_login)

   - Integrates Azure AD B2C with Drupal.

   - Provides JWT authentication, user auto-login, and logout handling.

   - Offers REST API endpoints for updating user data.

### See: modules/adb2c_sso_login/readme.md

2. ADB2C User Flow (adb2c_userflow)

   - Implements custom Azure AD B2C user flows.

   - Includes registration form, password reset functionality, and email notifications.

   - Supports frontend enhancements like password toggle visibility.

### See: modules/adb2c_userflow/readme.md

## Configuration

1. After enabling modules, navigate to:

   - Configuration → People → ADB2C Settings (from adb2c_sso_login)

   - Configuration → People → User Flow Settings (from adb2c_userflow)

2. Enter Azure AD B2C tenant details, client ID, and related settings as per your application requirements.
