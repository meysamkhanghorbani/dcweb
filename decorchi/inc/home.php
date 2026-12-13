<?php
/**
 * Home page helpers: vector art sprite, product art placeholders, category tiles data, carousels, reviews, channels.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/** Raw SVG file of an art piece (assets/img/art/<name>.svg), or empty string. */
function decorchi_art_file( $name ) {
	$f = DECORCHI_DIR . '/assets/img/art/' . sanitize_file_name( $name ) . '.svg';
	return is_readable( $f ) ? (string) file_get_contents( $f ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Hidden SVG sprite with every art piece as <symbol id="a-name">, printed once. */
function decorchi_art_sprite() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$out  = '<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>';
	foreach ( (array) glob( DECORCHI_DIR . '/assets/img/art/*.svg' ) as $f ) {
		$svg = (string) file_get_contents( $f ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$a   = strpos( $svg, '>' );
		$b   = strrpos( $svg, '</svg>' );
		if ( false === $a || false === $b ) {
			continue;
		}
		$out .= '<symbol id="a-' . esc_attr( basename( $f, '.svg' ) ) . '" viewBox="0 0 240 240">' . substr( $svg, $a + 1, $b - $a - 1 ) . '</symbol>';
	}
	echo $out . '</defs></svg>'; // phpcs:ignore WordPress.Security.EscapeOutput -- theme files only.
}

/** Which vector art represents a product (by SKU prefix, then category). */
function decorchi_art_for_product( $product ) {
	$sku = strtoupper( (string) $product->get_sku() );
	$map = array(
		'DCK130' => 'clock-octagon', 'DCK131W' => 'clock-octagon', 'DCK131' => 'clock-diamond', 'DCK133' => 'clock-triangle', 'DCK137' => 'clock-arch', 'DCK138' => 'clock-octagon',
		'DCK139' => 'clock-keyhole', 'DCK140' => 'clock-arch', 'DCK141' => 'clock-diamond', 'DFP101' => 'planter-round', 'DFP102' => 'planter-hex', 'DFP103' => 'tealight-pomegranate',
		'DCN101' => 'tealight-stack', 'DCN103' => 'tealight-stack', 'DCN105' => 'planter-hex', 'DCN106' => 'tealight-pomegranate', 'DCN108' => 'lamp-lattice', 'DDL' => 'lamp-lattice',
		'DWB101' => 'panel-tree', 'DWB103' => 'lowpoly-bear', 'DST' => 'lowpoly-butterfly', 'DBL' => 'box-mandala', 'EB' => 'tissue-tile', 'DDS104' => 'planter-round', 'DDS' => 'puzzle-pair', 'DPS' => 'phone-sound',
	);
	foreach ( $map as $prefix => $art ) {
		if ( '' !== $sku && 0 === strpos( $sku, $prefix ) ) {
			return $art;
		}
	}
	$by_cat = array( 'clocks' => 'clock-arch', 'light-candles' => 'lamp-lattice', 'planters' => 'planter-round', 'wall-art' => 'panel-tree', 'wall-stickers' => 'lowpoly-butterfly', 'serving-boxes' => 'box-mandala', 'gifts' => 'gift-box' );
	foreach ( (array) get_the_terms( $product->get_id(), 'product_cat' ) as $t ) {
		if ( is_object( $t ) && isset( $by_cat[ $t->slug ] ) ) {
			return $by_cat[ $t->slug ];
		}
	}
	return 'gift-box';
}

/** Products without a photo show their vector art instead of the grey WooCommerce placeholder. */
add_filter(
	'woocommerce_placeholder_img_src',
	function ( $src ) {
		global $product;
		$p = $product instanceof WC_Product ? $product : ( is_singular( 'product' ) ? wc_get_product( get_the_ID() ) : null );
		if ( ! $p ) {
			return $src;
		}
		$svg = decorchi_art_file( decorchi_art_for_product( $p ) );
		return $svg ? 'data:image/svg+xml,' . rawurlencode( str_replace( ' width="240" height="240"', ' width="480" height="480"', $svg ) ) : $src;
	}
);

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

/** "N محصول" chip for a category tile; nothing when the category is empty or missing. */
function decorchi_cat_badge( $slug ) {
	$t = taxonomy_exists( 'product_cat' ) ? get_term_by( 'slug', $slug, 'product_cat' ) : false;
	if ( $t && ! is_wp_error( $t ) && $t->count > 0 ) {
		echo '<small>' . esc_html( number_format_i18n( $t->count ) ) . ' ' . esc_html__( 'products', 'decorchi' ) . '</small>';
	} else {
		echo '<span></span>';
	}
}

/** Product carousel section with the normal WooCommerce card. Prints nothing when there are no products. */
function decorchi_carousel( $args, $en, $fa ) {
	if ( ! function_exists( 'wc_get_template_part' ) ) {
		return;
	}
	$q = new WP_Query( wp_parse_args( $args, array( 'post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => 8, 'ignore_sticky_posts' => true, 'no_found_rows' => true ) ) );
	if ( ! $q->have_posts() ) {
		return;
	}
	echo '<section class="dch-sec"><div class="dch-head"><h2 class="dch-h"><small>' . esc_html( $en ) . '</small>' . esc_html( $fa ) . '</h2><div class="dch-nav"><button type="button" class="dch-prev" aria-label="' . esc_attr__( 'Previous', 'decorchi' ) . '">&rarr;</button><button type="button" class="dch-next" aria-label="' . esc_attr__( 'Next', 'decorchi' ) . '">&larr;</button></div></div><div class="woocommerce dch-carousel"><ul class="products dch-track">';
	wc_setup_loop( array( 'columns' => 4, 'name' => 'dch' ) );
	while ( $q->have_posts() ) {
		$q->the_post();
		wc_get_template_part( 'content', 'product' );
	}
	wc_reset_loop();
	wp_reset_postdata();
	echo '</ul></div></section>';
}

/** Latest good reviews, only when there are any. */
function decorchi_home_reviews() {
	$cs = get_comments( array( 'type' => 'review', 'status' => 'approve', 'number' => 6, 'meta_query' => array( array( 'key' => 'rating', 'value' => 4, 'compare' => '>=', 'type' => 'NUMERIC' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( ! $cs ) {
		return;
	}
	echo '<section class="dch-sec"><h2 class="dch-h"><small>What buyers say</small>نظر خریداران</h2><div class="dch-rev">';
	foreach ( $cs as $c ) {
		$r = (int) get_comment_meta( $c->comment_ID, 'rating', true );
		echo '<figure><div class="st">' . esc_html( str_repeat( '★', $r ) . str_repeat( '☆', max( 0, 5 - $r ) ) ) . '</div><blockquote>' . esc_html( wp_trim_words( wp_strip_all_tags( $c->comment_content ), 28 ) ) . '</blockquote><figcaption><b>' . esc_html( $c->comment_author ) . '</b> · <a href="' . esc_url( get_permalink( $c->comment_post_ID ) ) . '">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a></figcaption></figure>';
	}
	echo '</div></section>';
}

/** Contact channels that have values in the Customizer. Each: [latin label, persian label, value, url]. */
function decorchi_channels() {
	$out   = array();
	$phone = decorchi_opt( 'phone', '' );
	if ( $phone ) {
		foreach ( array_filter( array_map( 'trim', explode( '|', $phone ) ) ) as $i => $p ) {
			$out[] = array( 0 === $i ? 'Phone' : 'Mobile', 0 === $i ? 'تماس تلفنی' : 'موبایل', $p, 'tel:' . preg_replace( '/[^\d+]/', '', $p ) );
		}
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

function decorchi_channel_html( $c ) {
	$tag = $c[3] ? 'a href="' . esc_url( $c[3] ) . '" target="_blank" rel="noopener"' : 'div';
	echo '<' . $tag . ' class="dch-c"><small>' . esc_html( $c[0] ) . '</small><b>' . esc_html( $c[1] ) . '</b><span dir="auto">' . esc_html( $c[2] ) . '</span></' . ( $c[3] ? 'a' : 'div' ) . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- parts escaped above.
}
