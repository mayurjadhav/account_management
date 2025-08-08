# ADB2C Userflow

## Overview
`adb2c_userflow` is a custom Drupal 10+ module that integrates Azure Active Directory B2C (ADB2C) user flows into a Drupal website.  
It provides:
- Custom authentication handling
- Post-SSO password reset
- Custom registration form
- Email notifications
- JavaScript enhancement for password toggle

This module is useful for sites that need to integrate with Azure AD B2C for Single Sign-On (SSO) and manage user interactions with a custom registration form.

---

## Features
- **Azure AD B2C Authentication** (`src/ADB2CAuthentication.php`)
- **Custom Registration Form** (`src/Form/RegisterForm.php`)
- **Post-SSO Password Reset Controller** (`src/Controller/PostSsoPasswordReset.php`)
- **Email Notifications** (`src/MailNotifier.php`)
- **Frontend Enhancement**: Password toggle (`js/password_toggle.js`)

---

## Requirements
- Drupal 10.x or later
- PHP 8.1+
- An active Azure AD B2C tenant
- Configured Azure B2C User Flow endpoints

