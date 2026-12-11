<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Renders individual header elements.
 *
 * Elements reuse theme helpers when present and fall back to safe,
 * accessible defaults otherwise.
 */
class Parts {

	/**
	 * Logo element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function logo( $settings = array() ) {
		unset( $settings );

		echo '<a class="dcb-logo" href="' . esc_url( home_url( '/' ) ) . '" rel="home">';

		if ( function_exists( 'the_custom_logo' ) && has_custom_logo() ) {
			the_custom_logo();
		} else {
			echo '<span class="dcb-logo__text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
		}

		echo '</a>';
	}

	/**
	 * Menu element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function menu( $settings = array() ) {
		$location = isset( $settings['location'] ) ? sanitize_key( $settings['location'] ) : 'primary';
		$mobile   = ! empty( $settings['mobile'] );

		if ( ! has_nav_menu( $location ) ) {
			$location = 'primary';
		}

		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => 'nav',
				'container_class' => $mobile ? 'dcb-nav dcb-nav--mobile' : 'dcb-nav',
				'menu_class'     => 'dcb-menu',
				'depth'          => 2,
				'fallback_cb'    => false,
			)
		);
	}

	/**
	 * Search element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function search( $settings = array() ) {
		unset( $settings );

		$action = function_exists( 'wc_get_page_permalink' )
			? wc_get_page_permalink( 'shop' )
			: home_url( '/' );

		echo '<form class="dcb-search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">';
		echo '<input type="search" name="s" placeholder="' . esc_attr__( 'جستجو…', 'decorchi-builder' ) . '" aria-label="' . esc_attr__( 'Search', 'decorchi-builder' ) . '">';

		if ( class_exists( 'WooCommerce' ) ) {
			echo '<input type="hidden" name="post_type" value="product">';
		}

		echo '<button type="submit" aria-label="' . esc_attr__( 'Search', 'decorchi-builder' ) . '">';
		echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		echo '</button></form>';

		unset( $action );
	}

	/**
	 * Account element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function account( $settings = array() ) {
		unset( $settings );

		$url = function_exists( 'wc_get_page_permalink' )
			? wc_get_page_permalink( 'myaccount' )
			: wp_login_url();

		echo '<a class="dcb-icon-btn dcb-account" href="' . esc_url( $url ) . '" aria-label="' . esc_attr__( 'Account', 'decorchi-builder' ) . '">';
		echo '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
		echo '</a>';
	}

	/**
	 * Cart element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function cart( $settings = array() ) {
		unset( $settings );

		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_cart_url' ) ) {
			return;
		}

		$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

		echo '<a class="dcb-icon-btn dcb-cart" href="' . esc_url( wc_get_cart_url() ) . '" aria-label="' . esc_attr__( 'Cart', 'decorchi-builder' ) . '">';
		echo '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.5 12h10l2-8H6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9" cy="20" r="1.4" fill="currentColor"/><circle cx="18" cy="20" r="1.4" fill="currentColor"/></svg>';
		echo '<span class="dcb-cart__count" data-dcb-cart-count>' . esc_html( number_format_i18n( $count ) ) . '</span>';
		echo '</a>';
	}

	/**
	 * Partner CTA element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function partner_cta( $settings = array() ) {
		$label = isset( $settings['label'] ) && '' !== $settings['label']
			? $settings['label']
			: __( 'قیمت همکاری', 'decorchi-builder' );

		$url = function_exists( 'decorchi_page_url' )
			? decorchi_page_url( 'partners', home_url( '/' ) )
			: home_url( '/' );

		echo '<a class="dcb-btn dcb-btn--partner" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * Phone element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function phone( $settings = array() ) {
		$number = isset( $settings['number'] ) ? trim( (string) $settings['number'] ) : '';

		if ( '' === $number ) {
			return;
		}

		$tel = preg_replace( '/[^0-9+]/', '', $number );

		echo '<a class="dcb-phone" href="tel:' . esc_attr( $tel ) . '" dir="ltr">' . esc_html( $number ) . '</a>';
	}

	/**
	 * Social icons element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function social( $settings = array() ) {
		unset( $settings );

		if ( ! function_exists( 'decorchi_social_links' ) ) {
			return;
		}

		$links = decorchi_social_links();

		if ( ! is_array( $links ) || ! $links ) {
			return;
		}

		echo '<div class="dcb-social">';

		foreach ( $links as $network => $url ) {
			if ( ! $url ) {
				continue;
			}

			echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $network ) ) . '">';
			echo esc_html( ucfirst( substr( (string) $network, 0, 2 ) ) );
			echo '</a>';
		}

		echo '</div>';
	}

	/**
	 * Free text element.
	 *
	 * @param array $settings Element settings.
	 * @return void
	 */
	public static function text( $settings = array() ) {
		$content = isset( $settings['content'] ) ? $settings['content'] : '';

		if ( '' === $content ) {
			return;
		}

		echo '<span class="dcb-htext">' . esc_html( $content ) . '</span>';
	}
}