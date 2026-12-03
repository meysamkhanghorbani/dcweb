<?php
/**
 * Light SEO helpers. Organization schema is skipped when an SEO plugin is active.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

function decorchi_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' );
}

add_action(
	'wp_head',
	function () {
		$color = sanitize_hex_color( (string) get_theme_mod( 'decorchi_color_primary', '#0B6B47' ) );
		echo '<meta name="theme-color" content="' . esc_attr( $color ? $color : '#0B6B47' ) . '">' . "\n";

		if ( decorchi_has_seo_plugin() || ! is_front_page() ) {
			return;
		}
		$same = array();
		foreach ( array( 'instagram', 'telegram', 'eitaa', 'bale' ) as $n ) {
			$u = decorchi_opt( 'social_' . $n, '' );
			if ( $u ) {
				$same[] = esc_url_raw( $u );
			}
		}
		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Organization',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);
		$logo = get_theme_mod( 'custom_logo' ) ? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' ) : '';
		if ( $logo ) {
			$data['logo'] = $logo;
		}
		if ( $same ) {
			$data['sameAs'] = $same;
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	6
);
