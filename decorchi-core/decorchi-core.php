<?php
/**
 * Plugin Name:       Decorchi Core
 * Description:       Customer and partner accounts, groups and companies, personal/group/company discounts, user panel, notifications and pricing tools for the Decorchi shop.
 * Version:           0.4.1
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Decorchi
 * License:           GPL-2.0-or-later
 * Text Domain:       decorchi-core
 * Domain Path:       /languages
 *
 * @package DecorchiCore
 */

defined( 'ABSPATH' ) || exit;

define( 'DCCORE_VERSION', '0.4.1' );
define( 'DCCORE_FILE', __FILE__ );
define( 'DCCORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCCORE_URL', plugin_dir_url( __FILE__ ) );

/*
 * PSR-4 style autoloader:
 * Decorchi\Core\Sub\Class => src/Sub/Class.php
 */
spl_autoload_register(
	function ( $class ) {
		$prefix = 'Decorchi\\Core\\';

		if (
			0 !== strncmp(
				$class,
				$prefix,
				strlen( $prefix )
			)
		) {
			return;
		}

		$file = DCCORE_DIR .
			'src/' .
			str_replace(
				'\\',
				'/',
				substr( $class, strlen( $prefix ) )
			) .
			'.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

register_activation_hook(
	__FILE__,
	array(
		'Decorchi\\Core\\Install',
		'activate',
	)
);

register_deactivation_hook(
	__FILE__,
	array(
		'Decorchi\\Core\\Notices\\Digest',
		'unschedule',
	)
);

add_action(
	'before_woocommerce_init',
	function () {
		if (
			class_exists(
				'\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil'
			)
		) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				DCCORE_FILE,
				true
			);

			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				DCCORE_FILE,
				true
			);
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain(
			'decorchi-core',
			false,
			dirname( plugin_basename( DCCORE_FILE ) ) .
				'/languages'
		);

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' .
						esc_html__(
							'Decorchi Core requires WooCommerce.',
							'decorchi-core'
						) .
						'</p></div>';
				}
			);

			return;
		}

		Decorchi\Core\Plugin::boot();
	}
);