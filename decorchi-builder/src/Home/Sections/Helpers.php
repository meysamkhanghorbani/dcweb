<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Shared helpers for homepage sections.
 *
 * Sections reuse the theme's art sprite and CSS when available, so the
 * dynamic homepage looks identical to the current hand-built design.
 */
class Helpers {

	/**
	 * Print the theme art sprite once per request.
	 *
	 * @return void
	 */
	public static function art_sprite() {
		static $done = false;

		if ( $done ) {
			return;
		}

		$done = true;

		if ( function_exists( 'decorchi_art_sprite' ) ) {
			decorchi_art_sprite();
		}
	}

	/**
	 * Resolve a CTA target.
	 *
	 * Accepts: a URL, "shop", "request", "partners", or a page ID string.
	 *
	 * @param string $value   Raw target.
	 * @param string $default Fallback URL.
	 * @return string
	 */
	public static function link( $value, $default = '' ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return $default;
		}

		if ( preg_match( '#^https?://#i', $value ) ) {
			return esc_url_raw( $value );
		}

		switch ( $value ) {
			case 'shop':
				return function_exists( 'wc_get_page_permalink' )
					? wc_get_page_permalink( 'shop' )
					: home_url( '/' );

			case 'account':
				return function_exists( 'wc_get_page_permalink' )
					? wc_get_page_permalink( 'myaccount' )
					: wp_login_url();

			case 'request':
				return function_exists( 'decorchi_page_url' )
					? decorchi_page_url( 'request', home_url( '/' ) )
					: home_url( '/' );

			case 'partners':
				return function_exists( 'decorchi_page_url' )
					? decorchi_page_url( 'partners', home_url( '/' ) )
					: home_url( '/' );
		}

		if ( ctype_digit( $value ) ) {
			$url = get_permalink( (int) $value );

			if ( $url ) {
				return $url;
			}
		}

		return $default;
	}

	/**
	 * Category permalink by slug using the theme helper when present.
	 *
	 * @param string $slug Category slug.
	 * @return string
	 */
	public static function category_url( $slug ) {
		$slug = sanitize_title( $slug );

		if ( function_exists( 'decorchi_cat_url' ) ) {
			return decorchi_cat_url( $slug );
		}

		$term = get_term_by( 'slug', $slug, 'product_cat' );

		if ( $term && ! is_wp_error( $term ) ) {
			$url = get_term_link( $term );

			if ( ! is_wp_error( $url ) ) {
				return $url;
			}
		}

		return function_exists( 'wc_get_page_permalink' )
			? wc_get_page_permalink( 'shop' )
			: home_url( '/' );
	}

	/**
	 * Section heading markup.
	 *
	 * @param string $small Small eyebrow label.
	 * @param string $title Main title.
	 * @return string
	 */
	public static function heading( $small, $title ) {
		$html = '<h2 class="dch-h">';

		if ( '' !== $small ) {
			$html .= '<small>' . esc_html( $small ) . '</small>';
		}

		$html .= esc_html( $title ) . '</h2>';

		return $html;
	}

	/**
	 * Return a safe inline SVG symbol reference used by the theme sprite.
	 *
	 * @param string $symbol Symbol id without the leading hash.
	 * @return string
	 */
	public static function sprite_use( $symbol ) {
		$symbol = preg_replace( '/[^a-z0-9\-]/', '', (string) $symbol );

		if ( '' === $symbol ) {
			return '';
		}

		return '<svg class="art" viewBox="0 0 240 240" aria-hidden="true"><use href="#' .
			esc_attr( $symbol ) . '"/></svg>';
	}
}