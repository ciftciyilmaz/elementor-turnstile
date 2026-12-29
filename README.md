# Cloudflare Turnstile for Elementor Forms

![Version](https://img.shields.io/badge/version-1.0.1-blue)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4)
![WordPress](https://img.shields.io/badge/WordPress-MU%20Plugin-21759B)
![Elementor](https://img.shields.io/badge/Elementor-Pro-92003B)
![Cloudflare](https://img.shields.io/badge/Cloudflare-Turnstile-F38020)
[![PHP Syntax Check](https://github.com/ciftciyilmaz/elementor-turnstile/actions/workflows/php-lint.yml/badge.svg)](https://github.com/ciftciyilmaz/elementor-turnstile/actions/workflows/php-lint.yml)
[![License: GPL v2+](https://img.shields.io/badge/License-GPL%20v2%2B-blue.svg)](LICENSE)

A lightweight, single-file Cloudflare Turnstile integration for Elementor Pro Forms, installed as a WordPress must-use plugin. No additional third-party WordPress plugin is required.

**Version:** 1.0.1 · **Declared PHP requirement:** 7.4 or later

## Features

- Dedicated Elementor Pro form field: **Cloudflare Turnstile (DITM)**.
- WordPress settings page with site key, secret key, additional hostnames and theme options.
- Server-side Siteverify validation, including hostname and action checks.
- Protected submissions are rejected when configuration or verification fails.
- Conditional loading of the Cloudflare API when a protected form is visible.
- Support designed for dynamic forms, popups, AJAX submissions and token refresh.
- English, German, Turkish and Spanish frontend messages.
- No Composer or npm dependencies.

## Requirements

- WordPress with Elementor and Elementor Pro (Forms module).
- PHP 7.4 or later, as declared by the plugin; test your exact environment before deployment.
- A Cloudflare Turnstile widget and its corresponding keys.
- Outbound HTTPS access to `challenges.cloudflare.com` from the WordPress server.

## Installation

1. Create a widget in the [Cloudflare dashboard](https://dash.cloudflare.com/) under Turnstile. Select Managed mode and authorize your site's hostname.
2. Copy `ditm-elementor-turnstile.php` into `wp-content/mu-plugins/`. Create the directory if it does not exist.
3. Open **Settings → DITM Turnstile** in WordPress and enter the site key and secret key. Save your changes.
4. Edit an Elementor Pro form and add exactly one **Cloudflare Turnstile (DITM)** field. Remove the existing reCAPTCHA field when switching protection.
5. Clear relevant page caches and test the form.

The WordPress home hostname is allowed automatically. Additional hostnames are optional; use one exact hostname per line, without a URL, port or wildcard. Authorize these hostnames in Cloudflare as well.

## Verification and testing

Live server-side security validation tests have been successfully completed in a WordPress and Elementor Pro environment. Automated PHP syntax checks have passed across PHP 7.4 through 8.5. Full runtime compatibility testing is still pending.

Before deploying to additional websites, verify the following scenarios in your environment:

- Valid form submission and expected email/webhook actions.
- Missing, invalid, expired and reused tokens (must be rejected).
- Missing keys or a failed Siteverify request (must be rejected).
- Popup reopening, multiple forms, multi-step forms and repeated AJAX submissions.
- Page caching, script optimization, and consent management configurations.

Only forms explicitly configured with the Turnstile field are protected. Turnstile does not guarantee elimination of all spam.

## Removal / rollback

Restore another form protection mechanism and remove the Turnstile fields from every affected form **before** deleting the MU plugin. Clear caches and retest submissions.

## Security Testing

The following security scenarios have been successfully tested
in a live WordPress and Elementor Pro environment.

| Test Case | Expected Result | Status |
| --- | --- | --- |
| Valid token | Accepted | PASS |
| Missing token | Rejected | PASS |
| Invalid token | Rejected | PASS |
| Token replay | Rejected | PASS |
| Popup form submission | Accepted | PASS |
| Popup reopening | Widget reinitialized | PASS |
| Token refresh on popup reopening | Successful | PASS |
| Multiple forms on the same page | Independent verification | PASS |

All four server-side validation tests passed.

PHP syntax checks also passed across PHP 7.4, 8.0, 8.1,
8.2, 8.3, 8.4 and 8.5.

These tests do not constitute a comprehensive security audit.

## Security and privacy

Do not commit real API credentials or production configuration. The secret is stored in the WordPress options database and is not echoed back into the settings form. Protect the database and its backups. Review your site's privacy notice for the use of Cloudflare Turnstile.

## Documentation

- [Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/)
- [Elementor developer documentation](https://developers.elementor.com/)
- [WordPress must-use plugins](https://developer.wordpress.org/advanced-administration/plugins/mu-plugins/)

## Author

**Halil Yılmaz Çiftçi**

- Website: [yilmazciftci.net](https://yilmazciftci.net)
- GitHub: [@ciftciyilmaz](https://github.com/ciftciyilmaz)

## License

Intended license: GNU General Public License v2.0 or later
(GPL-2.0-or-later).

See the [LICENSE](LICENSE) file.

## Acknowledgements

- Cloudflare Turnstile
- Elementor
- WordPress

## Disclaimer

This project is not officially affiliated with Cloudflare,
Elementor or WordPress.

## Publication status

Public redistribution is pending final third-party source
and licensing review.
