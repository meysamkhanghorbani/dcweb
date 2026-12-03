<?php
/**
 * Plugin Name:       Decorchi Starter
 * Description:       One-click demo setup for the Decorchi shop: categories, 29 catalog products with photos, home page images, pages, menus and basic settings. Safe to run again (skips what exists).
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Decorchi
 * License:           GPL-2.0-or-later
 * Text Domain:       decorchi-starter
 *
 * @package DecorchiStarter
 */

defined( 'ABSPATH' ) || exit;

define( 'DCS_VERSION', '0.1.0' );
define( 'DCS_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCS_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-error"><p>Decorchi Starter requires WooCommerce.</p></div>';
			} );
			return;
		}
		require_once DCS_DIR . 'includes/class-installer.php';
		Decorchi_Starter_Installer::init();
	}
);
