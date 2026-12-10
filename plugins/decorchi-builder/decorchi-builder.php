<?php
/**
 * Plugin Name:       Decorchi Builder
 * Description:       Elementor add-on and appearance manager for the Decorchi theme: product carousels (collection, category, tag), countdown offers, reward bar, latest reviews, partner logos, audience-based CTAs, section background patterns, product collections and appearance settings.
 * Version:           0.1.2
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

define( 'DCB_VERSION', '0.1.2' );
define( 'DCB_FILE', __FILE__ );
define( 'DCB_DIR', plugin_dir_path( __FILE__ ) );
define( 'DCB_URL', plugin_dir_url( __FILE__ ) );

spl_autoload_register(
	function ( $class ) {
		$prefix = 'Decorchi\\Builder\\';
		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$file = DCB_DIR . 'src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		load_plugin_textdomain( 'decorchi-builder', false, dirname( plugin_basename( DCB_FILE ) ) . '/languages' );
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', function () {
				echo '<div class="notice notice-error"><p>' . esc_html__( 'Decorchi Builder requires WooCommerce.', 'decorchi-builder' ) . '</p></div>';
			} );
			return;
		}
		Decorchi\Builder\Plugin::boot();
	}
);
