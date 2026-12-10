<?php
/**
 * Assets. Order: tokens > base > components > woocommerce > style.css (child overrides).
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	function () {
		$v   = DECORCHI_VERSION;
		$css = DECORCHI_URI . '/assets/css/';
		$fs  = decorchi_opt( 'font_source', 'google' );

		if ( 'local' === $fs ) {
			wp_enqueue_style( 'decorchi-fonts', $css . 'fonts-local.css', array(), $v );
		} elseif ( 'google' === $fs ) {
			wp_enqueue_style( 'decorchi-fonts', 'https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Vazirmatn:wght@300;400;500;700;800&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		}

		wp_enqueue_style( 'decorchi-tokens', $css . 'tokens.css', array(), $v );
		wp_enqueue_style( 'decorchi-base', $css . 'base.css', array( 'decorchi-tokens' ), $v );
		wp_enqueue_style( 'decorchi-components', $css . 'components.css', array( 'decorchi-base' ), $v );

		$deps = array( 'decorchi-components' );

		if ( class_exists( 'WooCommerce' ) ) {
			wp_enqueue_style( 'decorchi-woocommerce', $css . 'woocommerce.css', array( 'decorchi-components' ), $v );
			$deps[] = 'decorchi-woocommerce';
		}

		if ( is_front_page() ) {
			wp_enqueue_style( 'decorchi-home', $css . 'home.css', $deps, $v );
			$deps[] = 'decorchi-home';
		}

		if ( 'clean' !== decorchi_opt( 'style', 'comic' ) ) {
			wp_enqueue_style( 'decorchi-comic', $css . 'comic.css', $deps, $v );
			$deps[] = 'decorchi-comic';
		}

		wp_enqueue_style( 'decorchi-style', get_stylesheet_uri(), $deps, $v );

		wp_enqueue_script( 'decorchi-main', DECORCHI_URI . '/assets/js/main.js', array(), $v, array( 'in_footer' => true, 'strategy' => 'defer' ) );

		wp_localize_script(
			'decorchi-main',
			'decorchi',
			array(
				'close' => __( 'Close', 'decorchi' ),
				'more'  => __( 'Increase quantity', 'decorchi' ),
				'less'  => __( 'Decrease quantity', 'decorchi' ),
			)
		);

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	},
	20
);

/**
 * Lazy + async for images below the fold.
 * Images explicitly marked fetchpriority=high are left untouched.
 */
add_filter(
	'wp_get_attachment_image_attributes',
	function ( $attr ) {
		if ( isset( $attr['fetchpriority'] ) && 'high' === $attr['fetchpriority'] ) {
			return $attr;
		}

		if ( empty( $attr['decoding'] ) ) {
			$attr['decoding'] = 'async';
		}

		if ( empty( $attr['loading'] ) ) {
			$attr['loading'] = 'lazy';
		}

		return $attr;
	},
	20
);

/**
 * Add decoding="async" to content images.
 */
add_filter(
	'wp_content_img_tag',
	function ( $filtered_image ) {
		if ( false === strpos( $filtered_image, 'decoding=' ) ) {
			$filtered_image = str_replace( '<img ', '<img decoding="async" ', $filtered_image );
		}

		return $filtered_image;
	},
	20
);