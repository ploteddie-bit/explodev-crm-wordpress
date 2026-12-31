<?php
/**
 * Plugin Name: ExploDev CRM
 * Plugin URI: https://github.com/ploteddie-bit/explodev-crm-wordpress
 * Description: Connect WordPress forms (Contact Form 7, WPForms, Elementor, built-in shortcode) and WooCommerce orders to ExploDev CRM (Swiss-hosted, GDPR-first).
 * Version: 1.0.0
 * Author: DELTOPIDE S.L.
 * Author URI: https://explodev.dev
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: explodev-crm
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EXPLODEV_CRM_VERSION', '1.0.0' );
define( 'EXPLODEV_CRM_DIR', plugin_dir_path( __FILE__ ) );

require_once EXPLODEV_CRM_DIR . 'includes/class-explodev-client.php';
require_once EXPLODEV_CRM_DIR . 'includes/class-explodev-admin.php';
require_once EXPLODEV_CRM_DIR . 'includes/class-explodev-integrations.php';

function explodev_crm_bootstrap() {
	if ( is_admin() ) {
		new ExploDev_CRM_Admin();
	}
	new ExploDev_CRM_Integrations();
}
add_action( 'plugins_loaded', 'explodev_crm_bootstrap' );
