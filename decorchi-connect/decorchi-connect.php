<?php
/**
 * Plugin Name:       Decorchi Connect
 * Description:       Messenger notifications (Telegram, Bale or a relay) for shop activity with per-event settings and templates, customer account linking, order/quote request form, new-product channel posts and a daily report.
 * Version:           0.1.2
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Decorchi
 * License:           GPL-2.0-or-later
 * Text Domain:       decorchi-connect
 * Domain Path:       /languages
 *
 * @package DecorchiConnect
 */

defined( 'ABSPATH' ) || exit;

define( 'DCC_VERSION', '0.1.2' );
define( 'DCC_FILE', __FILE__ );
define( 'DCC_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCC_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	function ( $class ) {
		$prefix = 'Decorchi\\Connect\\';

		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$file = DCC_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	function () {
		update_option( 'dcc_flush', 1 );
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'dcc_daily' );
	}
);

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				DCC_FILE,
				true
			);

			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				DCC_FILE,
				true
			);
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain(
			'decorchi-connect',
			false,
			dirname( plugin_basename( DCC_FILE ) ) . '/languages'
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' .
						esc_html__(
							'Decorchi Connect requires WooCommerce.',
							'decorchi-connect'
						) .
						'</p></div>';
				}
			);

			return;
		}

		Decorchi\Connect\Plugin::boot();
	}
);