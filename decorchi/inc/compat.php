<?php
/**
 * Compatibility: multilingual plugins (Polylang, WPML) and body classes.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

function decorchi_language_switcher() {
	$label = esc_attr__( 'Language', 'decorchi' );
	if ( function_exists( 'pll_the_languages' ) ) {
		$items = pll_the_languages( array( 'echo' => 0, 'show_names' => 1, 'show_flags' => 0, 'display_names_as' => 'slug' ) );
		if ( $items ) {
			echo '<ul class="dc-lang" aria-label="' . $label . '">' . $items . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		return;
	}
	$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( is_array( $langs ) && count( $langs ) > 1 ) {
		echo '<ul class="dc-lang" aria-label="' . $label . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		foreach ( $langs as $lang ) {
			printf(
				'<li class="%1$s"><a href="%2$s" hreflang="%3$s">%4$s</a></li>',
				! empty( $lang['active'] ) ? 'is-active' : '',
				esc_url( $lang['url'] ),
				esc_attr( $lang['code'] ),
				esc_html( strtoupper( $lang['code'] ) )
			);
		}
		echo '</ul>';
	}
}

add_filter(
	'body_class',
	function ( $classes ) {
		$classes[] = 'dc-lang-' . sanitize_html_class( strtolower( substr( get_locale(), 0, 2 ) ) );
		if ( class_exists( 'WooCommerce' ) ) {
			$classes[] = 'dc-has-woo';
		}
		if ( is_singular() && function_exists( 'decorchi_is_elementor_page' ) && decorchi_is_elementor_page() ) {
			$classes[] = 'dc-builder-page';
		}
		return $classes;
	}
);
