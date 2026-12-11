<?php
/**
 * Plugin Name:       Decorchi Builder
 * Description:       Dynamic homepage sections, Elementor and WPBakery integrations, appearance management and product presentation tools for Decorchi.
 * Version:           0.3.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Decorchi
 * License:           GPL-2.0-or-later
 * Text Domain:       decorchi-builder
 * Domain Path:       /languages
 *
 * @package DecorchiBuilder
 */

defined( 'ABSPATH' ) || exit;

define( 'DCB_VERSION', '0.3.1' );
define( 'DCB_FILE', __FILE__ );
define( 'DCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCB_URL', plugin_dir_url( __FILE__ ) );

/**
 * PSR-4 style autoloader.
 *
 * Decorchi\Builder\Home\Registry maps to:
 * src/Home/Registry.php
 */
spl_autoload_register(
	static function ( $class ) {
		$prefix = 'Decorchi\\Builder\\';

		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );

		if ( false !== strpos( $relative, '..' ) ) {
			return;
		}

		$file = DCB_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	static function () {
		update_option( 'dcb_flush', 1, false );

		if ( false === get_option( 'dcb_home_schema_version', false ) ) {
			add_option( 'dcb_home_schema_version', 1, '', false );
		}
	}
);

register_deactivation_hook(
	__FILE__,
	static function () {
		wp_clear_scheduled_hook( 'dcb_cleanup_previews' );
	}
);

add_action(
	'before_woocommerce_init',
	static function () {
		if (
			class_exists(
				'\Automattic\WooCommerce\Utilities\FeaturesUtil'
			)
		) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				DCB_FILE,
				true
			);

			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				DCB_FILE,
				true
			);
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		load_plugin_textdomain(
			'decorchi-builder',
			false,
			dirname( plugin_basename( DCB_FILE ) ) . '/languages'
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function () {
					echo '<div class="notice notice-error"><p>' .
						esc_html__(
							'Decorchi Builder requires WooCommerce.',
							'decorchi-builder'
						) .
						'</p></div>';
				}
			);

			return;
		}

		Decorchi\Builder\Plugin::boot();
	}
);