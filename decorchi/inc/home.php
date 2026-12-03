<?php
/**
 * Home page helpers: images (from Decorchi Starter or illustrated fallbacks), category tiles, product carousels, contact channels.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/** Home image by key (attachment IDs saved by Decorchi Starter in option dcs_images) or an illustrated fallback. */
function decorchi_home_img( $key, $size = 'large', $alt = '' ) {
	$map = get_option( 'dcs_images', array() );
	$id  = isset( $map[ $key ] ) ? (int) $map[ $key ] : 0;
	if ( $id && wp_attachment_is_image( $id ) ) {
		return wp_get_attachment_image( $id, $size, false, array( 'alt' => $alt, 'loading' => 'lazy', 'class' => 'dch-img' ) );
	}
	$f = DECORCHI_DIR . '/assets/img/fallback/' . sanitize_file_name( $key ) . '.svg';
	if ( ! is_readable( $f ) ) {
		$f = DECORCHI_DIR . '/assets/img/fallback/generic.svg';
	}
	return '<span class="dch-fb" role="img" aria-label="' . esc_attr( $alt ) . '">' . file_get_contents( $f ) . '</span>'; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

function decorchi_cat_url( $slug ) {
	$t = taxonomy_exists( 'product_cat' ) ? get_term_by( 'slug', $slug, 'product_cat' ) : false;
	if ( $t && ! is_wp_error( $t ) ) {
		return get_term_link( $t );
	}
	return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
}

function decorchi_page_url( $slug, $fallback = '' ) {
	$p = get_page_by_path( $slug );
	return $p ? get_permalink( $p ) : ( $fallback ? $fallback : home_url( '/' ) );
}

/** Heading with a small English line above the Persian title. */
function decorchi_heading( $en, $fa, $tag = 'h2' ) {
	printf( '<%1$s class="dch-h"><i>%2$s</i><b>%3$s</b></%1$s>', esc_attr( $tag ), esc_html( $en ), esc_html( $fa ) );
}

/** Product carousel using the normal WooCommerce product card. Returns nothing when there are no products. */
function decorchi_carousel( $args, $en, $fa, $url = '' ) {
	if ( ! function_exists( 'wc_get_template_part' ) ) {
		return;
	}
	$q = new WP_Query( wp_parse_args( $args, array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 8, 'ignore_sticky_posts' => true, 'no_found_rows' => true ) ) );
	if ( ! $q->have_posts() ) {
		return;
	}
	echo '<section class="dch-sec dc-container dc-reveal"><div class="dch-head">';
	decorchi_heading( $en, $fa );
	echo '<div class="dch-nav"><button type="button" class="dch-prev" aria-label="' . esc_attr__( 'Previous', 'decorchi' ) . '">&rarr;</button><button type="button" class="dch-next" aria-label="' . esc_attr__( 'Next', 'decorchi' ) . '">&larr;</button></div></div><div class="woocommerce dch-carousel"><ul class="products dch-track">';
	wc_setup_loop( array( 'columns' => 4, 'name' => 'dch' ) );
	while ( $q->have_posts() ) {
		$q->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	wc_reset_loop();
	wp_reset_postdata();
	echo '</ul></div>';
	if ( $url ) {
		echo '<p class="dch-more"><a class="dc-btn dc-btn--ghost" href="' . esc_url( $url ) . '">' . esc_html__( 'View all', 'decorchi' ) . '</a></p>';
	}
	echo '</section>';
}

/** Category tiles: term thumbnail or a gradient. */
function decorchi_home_cats( $limit = 6 ) {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true, 'number' => $limit, 'orderby' => 'count', 'order' => 'DESC', 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return;
	}
	echo '<section class="dch-sec dc-container dc-reveal">';
	decorchi_heading( 'Shop by category', 'خرید بر اساس دسته' );
	echo '<div class="dch-cats">';
	foreach ( $terms as $t ) {
		$img = (int) get_term_meta( $t->term_id, 'thumbnail_id', true );
		echo '<a class="dch-cat" href="' . esc_url( get_term_link( $t ) ) . '">' . ( $img ? wp_get_attachment_image( $img, 'medium', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '' ) . '<span><b>' . esc_html( $t->name ) . '</b><small>' . esc_html( number_format_i18n( $t->count ) ) . '</small></span></a>';
	}
	echo '</div></section>';
}

/** Contact channels that have values in the Customizer. */
function decorchi_channels() {
	$out   = array();
	$phone = decorchi_opt( 'phone', '' );
	if ( $phone ) {
		$out[] = array( __( 'Phone', 'decorchi' ), 'تماس تلفنی', $phone, 'tel:' . preg_replace( '/[^\d+]/', '', explode( '|', $phone )[0] ) );
	}
	if ( decorchi_whatsapp_url() ) {
		$out[] = array( 'WhatsApp', 'واتساپ', __( 'Fast replies', 'decorchi' ), decorchi_whatsapp_url() );
	}
	if ( decorchi_telegram_url() ) {
		$out[] = array( 'Telegram', 'تلگرام', '@' . ltrim( decorchi_opt( 'telegram', '' ), '@' ), decorchi_telegram_url() );
	}
	foreach ( array( 'instagram' => array( 'Instagram', 'اینستاگرام' ), 'eitaa' => array( 'Eitaa', 'ایتا' ), 'bale' => array( 'Bale', 'بله' ) ) as $k => $l ) {
		$u = decorchi_opt( 'social_' . $k, '' );
		if ( $u ) {
			$out[] = array( $l[0], $l[1], basename( untrailingslashit( $u ) ), $u );
		}
	}
	$addr = decorchi_opt( 'address', '' );
	if ( $addr ) {
		$out[] = array( 'Workshop', 'کارگاه', $addr, '' );
	}
	return $out;
}
