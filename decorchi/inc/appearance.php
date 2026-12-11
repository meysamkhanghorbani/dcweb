<?php
/**
 * Appearance options (style, radius, shop layout). Values come from theme mods and are edited in
 * Decorchi > Appearance (Decorchi Builder plugin) or in the Customizer.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'body_class',
	function ( $classes ) {
		$style     = decorchi_opt( 'style', 'comic' );
		$classes[] = 'dc-style-' . sanitize_html_class( 'clean' === $style ? 'clean' : 'comic' );
		return $classes;
	}
);

add_action(
	'wp_head',
	function () {
		$map = array( 'sm' => array( 10, 6 ), 'md' => array( 18, 10 ), 'lg' => array( 28, 14 ) );
		$r   = $map[ decorchi_opt( 'radius', 'md' ) ] ?? $map['md'];
		echo '<style id="decorchi-shape">:root{--dc-radius:' . (int) $r[0] . 'px;--dc-radius-sm:' . (int) $r[1] . 'px}</style>' . "\n";
	},
	6
);

add_filter( 'decorchi_shop_columns', function ( $c ) { return max( 2, min( 5, (int) decorchi_opt( 'shop_columns', $c ) ) ); } );
add_filter( 'decorchi_shop_per_page', function ( $n ) { return max( 4, min( 60, (int) decorchi_opt( 'shop_per_page', $n ) ) ); } );
