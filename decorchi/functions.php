<?php
/**
 * Decorchi theme bootstrap. Each concern lives in /inc and can be replaced or extended from a child theme.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

define( 'DECORCHI_VERSION', '0.6.0' );
define( 'DECORCHI_DIR', get_template_directory() );
define( 'DECORCHI_URI', get_template_directory_uri() );

$decorchi_modules = array( 'setup', 'enqueue', 'hooks', 'template-tags', 'appearance', 'home', 'customizer', 'widgets', 'compat', 'elementor', 'seo', 'seo-compat', 'woocommerce', 'skins', 'kits' );

foreach ( $decorchi_modules as $decorchi_module ) {
	$decorchi_file = DECORCHI_DIR . '/inc/' . $decorchi_module . '.php';

	if ( is_readable( $decorchi_file ) ) {
		require_once $decorchi_file;
	}
}