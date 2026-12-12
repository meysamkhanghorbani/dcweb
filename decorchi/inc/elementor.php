<?php
/**
 * Elementor compatibility: theme locations (Pro) and builder-page detection.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'elementor/theme/register_locations',
	function ( $manager ) {
		$manager->register_all_core_location();
	}
);

/**
 * Render an Elementor Pro theme location. True when Elementor printed something.
 */
function decorchi_elementor_location( $location ) {
	return function_exists( 'elementor_theme_do_location' ) && elementor_theme_do_location( $location );
}

/**
 * Is the current post built with Elementor (free or Pro)?
 */
function decorchi_is_elementor_page() {
	if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}
	$doc = \Elementor\Plugin::$instance->documents->get( get_the_ID() );
	return $doc && $doc->is_built_with_elementor();
}
