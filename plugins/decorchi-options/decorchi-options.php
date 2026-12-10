<?php
/**
 * Plugin Name:       Decorchi Options
 * Description:       Category-based product option groups for WooCommerce: choices, add-ons, logo upload, price rules, carton quantities, tiered pricing (by units or cartons) and named extra fees.
 * Version:           0.2.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Decorchi
 * License:           GPL-2.0-or-later
 * Text Domain:       decorchi-options
 * Domain Path:       /languages
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

define( 'DCOPT_VERSION', '0.2.0' );
define( 'DCOPT_FILE', __FILE__ );
define( 'DCOPT_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCOPT_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', DCOPT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', DCOPT_FILE, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain( 'decorchi-options', false, dirname( plugin_basename( DCOPT_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Decorchi Options requires WooCommerce.', 'decorchi-options' ) . '</p></div>';
				}
			);
			return;
		}

		foreach ( array( 'config', 'calculator', 'cart', 'rest', 'frontend', 'admin' ) as $file ) {
			require_once DCOPT_DIR . 'includes/class-' . $file . '.php';
		}

		Decorchi_Options_Config::init();
		Decorchi_Options_Cart::init();
		Decorchi_Options_Rest::init();
		Decorchi_Options_Frontend::init();
		if ( is_admin() ) {
			Decorchi_Options_Admin::init();
		}
	}
);
