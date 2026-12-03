<?php
/**
 * Reusable template functions. Output is escaped here so templates stay thin.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

function decorchi_opt( $key, $default = '' ) {
	return get_theme_mod( 'decorchi_' . $key, $default );
}

/**
 * Inline SVG icon from /assets/icons (stroke uses currentColor).
 */
function decorchi_icon( $name, $size = 24 ) {
	$file = DECORCHI_DIR . '/assets/icons/' . sanitize_file_name( $name ) . '.svg';
	if ( ! is_readable( $file ) ) {
		return '';
	}
	$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	return preg_replace( '/width="\d+" height="\d+"/', 'width="' . (int) $size . '" height="' . (int) $size . '" aria-hidden="true" focusable="false"', $svg, 1 );
}

function decorchi_logo() {
	if ( has_custom_logo() ) {
		echo wp_kses_post( get_custom_logo() );
		return;
	}
	printf( '<a class="dc-logo-text" href="%s" rel="home">%s</a>', esc_url( home_url( '/' ) ), esc_html( get_bloginfo( 'name' ) ) );
}

/**
 * Breadcrumbs: Yoast, then Rank Math, then WooCommerce.
 */
function decorchi_breadcrumbs() {
	if ( is_front_page() ) {
		return;
	}
	$label = esc_attr__( 'Breadcrumb', 'decorchi' );
	if ( function_exists( 'yoast_breadcrumb' ) ) {
		yoast_breadcrumb( '<nav class="dc-breadcrumb" aria-label="' . $label . '">', '</nav>' );
	} elseif ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
		echo '<nav class="dc-breadcrumb" aria-label="' . $label . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
		rank_math_the_breadcrumbs();
		echo '</nav>';
	} elseif ( function_exists( 'woocommerce_breadcrumb' ) && function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
		woocommerce_breadcrumb(
			array(
				'wrap_before' => '<nav class="dc-breadcrumb" aria-label="' . $label . '">',
				'wrap_after'  => '</nav>',
				'delimiter'   => ' / ',
			)
		);
	}
}

function decorchi_whatsapp_url( $text = '' ) {
	$n = preg_replace( '/\D+/', '', (string) decorchi_opt( 'whatsapp', '' ) );
	return $n ? 'https://wa.me/' . $n . ( $text ? '?text=' . rawurlencode( $text ) : '' ) : '';
}

function decorchi_telegram_url() {
	$u = ltrim( (string) decorchi_opt( 'telegram', '' ), '@' );
	return $u ? 'https://t.me/' . rawurlencode( $u ) : '';
}

function decorchi_contact_buttons( $message = '' ) {
	$wa = decorchi_whatsapp_url( $message );
	$tg = decorchi_telegram_url();
	if ( ! $wa && ! $tg ) {
		return;
	}
	echo '<div class="dc-contact-buttons">';
	if ( $wa ) {
		printf( '<a class="dc-btn dc-btn--ghost" href="%s" target="_blank" rel="noopener">%s<span>%s</span></a>', esc_url( $wa ), decorchi_icon( 'chat', 20 ), esc_html__( 'Order via WhatsApp', 'decorchi' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	if ( $tg ) {
		printf( '<a class="dc-btn dc-btn--ghost" href="%s" target="_blank" rel="noopener">%s<span>%s</span></a>', esc_url( $tg ), decorchi_icon( 'chat', 20 ), esc_html__( 'Telegram', 'decorchi' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div>';
}

function decorchi_social_links() {
	$networks = array(
		'instagram' => __( 'Instagram', 'decorchi' ),
		'telegram'  => __( 'Telegram', 'decorchi' ),
		'eitaa'     => __( 'Eitaa', 'decorchi' ),
		'bale'      => __( 'Bale', 'decorchi' ),
	);
	$out = '';
	foreach ( $networks as $key => $label ) {
		$url = decorchi_opt( 'social_' . $key, '' );
		if ( $url ) {
			$out .= sprintf( '<li><a href="%s" rel="noopener" target="_blank">%s</a></li>', esc_url( $url ), esc_html( $label ) );
		}
	}
	if ( $out ) {
		echo '<ul class="dc-social">' . $out . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

function decorchi_fallback_menu() {
	echo '<ul class="dc-menu">';
	printf( '<li><a href="%s">%s</a></li>', esc_url( home_url( '/' ) ), esc_html__( 'Home', 'decorchi' ) );
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( wc_get_page_permalink( 'shop' ) ), esc_html__( 'Shop', 'decorchi' ) );
	}
	echo '</ul>';
}

function decorchi_pagination() {
	the_posts_pagination(
		array(
			'mid_size'  => 1,
			'prev_text' => is_rtl() ? '&rarr;' : '&larr;',
			'next_text' => is_rtl() ? '&larr;' : '&rarr;',
		)
	);
}

/**
 * Container class: wide for shop pages, narrow for reading.
 */
function decorchi_container_class() {
	$wide = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() );
	return $wide ? 'dc-container' : 'dc-container dc-container--narrow';
}
