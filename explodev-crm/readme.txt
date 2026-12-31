=== ExploDev CRM ===
Contributors: eddieplot
Tags: crm, leads, woocommerce, contact-form-7, gdpr
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect WordPress lead forms (Contact Form 7, WPForms, Elementor, built-in shortcode) and WooCommerce orders to ExploDev CRM.

== Description ==

**ExploDev CRM** connects your WordPress site and WooCommerce store to your Swiss-hosted, GDPR-first [ExploDev CRM](https://explodev.dev) workspace via the official REST API v1.

Features:
* Automatic lead capture from **Contact Form 7**, **WPForms**, and **Elementor Pro Forms**
* Optional **WooCommerce** order sync (creates prospect + pipeline deal)
* Built-in GDPR-ready lead capture shortcode: `[explodev_crm_form]`
* One-click API connection test in **Settings → ExploDev CRM**
* Zero external scripts, zero tracking cookies, zero third-party CDNs

== External services ==

This plugin connects to the **ExploDev CRM REST API v1** (`https://crm.explodev.dev/api/v1`) when:
* An administrator clicks "Test ExploDev Connection" (sends a GET request to `/api/v1/dashboard`).
* A visitor submits an enabled form or places a WooCommerce order (sends contact/order fields to `/api/v1/prospects` and optionally `/api/v1/deals`).

Service provider: DELTOPIDE S.L. (ExploDev CRM)
* Privacy & Swiss hosting policy: https://explodev.dev/securite-suisse-rgpd.html
* Legal notice & terms: https://explodev.dev/mentions-legales.html

== Installation ==

1. Upload the `explodev-crm` folder to `/wp-content/plugins/` or install the ZIP file in WordPress.
2. Activate the plugin through the **Plugins** menu.
3. Open **Settings → ExploDev CRM**, enter your API v1 Bearer token from `https://crm.explodev.dev/integrations`, and click **Test ExploDev Connection**.

== Changelog ==

= 1.0.0 =
* Initial release supporting Contact Form 7, WPForms, Elementor Pro Forms, WooCommerce orders, and `[explodev_crm_form]` shortcode.
