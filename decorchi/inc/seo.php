<?php
/**
 * Light SEO layer for Decorchi.
 *
 * Everything below is a FALLBACK. When a real SEO plugin (Yoast,
 * Rank Math, AIOSEO, SEOPress, TSF) is active, each block is skipped,
 * so Decorchi never prints duplicate tags or fights the plugin.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is a dedicated SEO plugin handling meta, canonical and schema?
 *
 * @return bool
 */
function decorchi_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'SEOPRESS_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

/**
 * Read a Decorchi option safely, even if the helper is missing.
 *
 * @param string $key     Option key.
 * @param string $default Default.
 * @return string
 */
function decorchi_seo_opt( $key, $default = '' ) {
	return function_exists( 'decorchi_opt' )
		? (string) decorchi_opt( $key, $default )
		: $default;
}

/**
 * Should the current request be noindexed by the fallback layer?
 *
 * @return bool
 */
function decorchi_should_noindex_fallback() {
	if ( is_search() || is_author() || is_feed() || is_attachment() ) {
		return true;
	}

	if (
		function_exists( 'is_account_page' ) &&
		( is_account_page() || is_cart() || is_checkout() )
	) {
		return true;
	}

	$params = array(
		'orderby', 'min_price', 'max_price', 'rating_filter', 'add-to-cart',
		'dc_ref', 'dc_via', 'utm_source', 'utm_medium', 'utm_campaign',
		'utm_term', 'utm_content', 'fbclid', 'gclid',
	);

	foreach ( $params as $param ) {
		if ( isset( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
	}

	foreach ( array_keys( (array) $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 0 === strpos( (string) $key, 'filter_' ) || 0 === strpos( (string) $key, 'query_type_' ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Build a clean self-referencing canonical URL.
 *
 * Tracking/filter params are stripped. Paginated archives get their own
 * canonical, not page 1.
 *
 * @return string
 */
function decorchi_fallback_canonical_url() {
	$canonical = '';
	$paged     = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );

	if ( is_front_page() ) {
		$canonical = $paged > 1 ? get_pagenum_link( $paged ) : home_url( '/' );
	} elseif ( is_home() ) {
		$canonical = $paged > 1 ? get_pagenum_link( $paged ) : get_permalink( (int) get_option( 'page_for_posts' ) );
	} elseif ( is_singular() ) {
		$canonical = get_permalink( get_queried_object_id() );

		if ( $paged > 1 ) {
			$canonical = trailingslashit( $canonical ) . $paged . '/';
		}
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$link = get_term_link( get_queried_object() );

		if ( ! is_wp_error( $link ) ) {
			$canonical = $paged > 1 ? get_pagenum_link( $paged ) : $link;
		}
	} elseif ( is_post_type_archive() ) {
		$link = get_post_type_archive_link( get_post_type() );

		if ( $link ) {
			$canonical = $paged > 1 ? get_pagenum_link( $paged ) : $link;
		}
	}

	if ( ! $canonical ) {
		return '';
	}

	$remove = array(
		'orderby', 'min_price', 'max_price', 'rating_filter', 'add-to-cart',
		'dc_ref', 'dc_via', 'utm_source', 'utm_medium', 'utm_campaign',
		'utm_term', 'utm_content', 'fbclid', 'gclid',
	);

	foreach ( array_keys( (array) $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 0 === strpos( (string) $key, 'filter_' ) || 0 === strpos( (string) $key, 'query_type_' ) ) {
			$remove[] = $key;
		}
	}

	return esc_url_raw( remove_query_arg( array_unique( $remove ), $canonical ) );
}

/*
 * theme-color always prints (SEO plugins do not manage it).
 */
add_action(
	'wp_head',
	function () {
		$color = sanitize_hex_color( (string) get_theme_mod( 'decorchi_color_primary', '#0B6B47' ) );
		echo '<meta name="theme-color" content="' . esc_attr( $color ? $color : '#0B6B47' ) . '">' . "\n";
	},
	5
);

/*
 * Meta description + basic OpenGraph. Skipped with an SEO plugin.
 */
add_action(
	'wp_head',
	function () {
		if ( decorchi_has_seo_plugin() ) {
			return;
		}

		$title = wp_get_document_title();
		$desc  = '';
		$url   = '';

		if ( is_front_page() ) {
			$desc = get_bloginfo( 'description' );
			$url  = home_url( '/' );
		} elseif ( is_singular() ) {
			$post = get_queried_object();

			if ( $post instanceof WP_Post ) {
				$url  = get_permalink( $post );
				$desc = has_excerpt( $post )
					? get_the_excerpt( $post )
					: wp_trim_words( wp_strip_all_tags( strip_shortcodes( (string) $post->post_content ) ), 32, '…' );
			}
		} elseif ( is_tax() || is_category() || is_tag() ) {
			$term = get_queried_object();

			if ( $term instanceof WP_Term ) {
				$link = get_term_link( $term );
				$url  = is_wp_error( $link ) ? '' : $link;
				$desc = $term->description ? wp_strip_all_tags( $term->description ) : '';
			}
		}

		$desc = trim( preg_replace( '/\s+/', ' ', (string) $desc ) );

		if ( $desc ) {
			$desc = mb_substr( $desc, 0, 160 );
			echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		}

		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:type" content="' . esc_attr( is_singular( 'product' ) ? 'product' : ( is_singular() ? 'article' : 'website' ) ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";

		if ( $desc ) {
			echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		}

		if ( $url ) {
			echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
		}

		$img = '';

		if ( is_singular() && has_post_thumbnail() ) {
			$img = get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
		} elseif ( get_theme_mod( 'custom_logo' ) ) {
			$img = wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
		}

		if ( $img ) {
			echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		}
	},
	6
);

/*
 * Canonical fallback. Skipped with an SEO plugin.
 */
add_action(
	'wp_head',
	function () {
		if ( decorchi_has_seo_plugin() ) {
			return;
		}

		$canonical = decorchi_fallback_canonical_url();

		if ( $canonical ) {
			echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
		}
	},
	7
);

/*
 * Organization / LocalBusiness schema on the front page.
 * Skipped with an SEO plugin.
 */
add_action(
	'wp_head',
	function () {
		if ( decorchi_has_seo_plugin() || ! is_front_page() ) {
			return;
		}

		$same = array();

		foreach ( array( 'instagram', 'telegram', 'eitaa', 'bale' ) as $n ) {
			$u = decorchi_seo_opt( 'social_' . $n, '' );

			if ( $u ) {
				$same[] = esc_url_raw( $u );
			}
		}

		$logo = get_theme_mod( 'custom_logo' )
			? wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' )
			: '';

		$phone    = decorchi_seo_opt( 'contact_phone', '' );
		$street   = decorchi_seo_opt( 'contact_address', '' );
		$city     = decorchi_seo_opt( 'contact_city', 'ملارد' );
		$region   = decorchi_seo_opt( 'contact_region', 'تهران' );
		$is_local = (bool) ( $phone || $street );

		$data = array(
			'@context' => 'https://schema.org',
			'@type'    => $is_local ? 'LocalBusiness' : 'Organization',
			'name'     => get_bloginfo( 'name' ),
			'url'      => home_url( '/' ),
		);

		if ( $logo ) {
			$data['logo']  = $logo;
			$data['image'] = $logo;
		}

		if ( $same ) {
			$data['sameAs'] = array_values( array_unique( $same ) );
		}

		if ( $is_local ) {
			$address = array( '@type' => 'PostalAddress' );

			if ( $street ) {
				$address['streetAddress'] = $street;
			}

			$address['addressLocality'] = $city;
			$address['addressRegion']   = $region;
			$address['addressCountry']  = 'IR';

			$data['address'] = $address;

			if ( $phone ) {
				$data['telephone'] = $phone;
			}

			$data['priceRange'] = decorchi_seo_opt( 'price_range', '$$' );
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	8
);

/*
 * Lightweight prev/next for paginated archives. Skipped with an SEO plugin.
 */
add_action(
	'wp_head',
	function () {
		if ( decorchi_has_seo_plugin() || is_singular() ) {
			return;
		}

		global $wp_query;

		if ( empty( $wp_query ) || empty( $wp_query->max_num_pages ) || $wp_query->max_num_pages < 2 ) {
			return;
		}

		$paged = max( 1, (int) get_query_var( 'paged' ) );

		if ( $paged > 1 ) {
			echo '<link rel="prev" href="' . esc_url( get_pagenum_link( $paged - 1 ) ) . '">' . "\n";
		}

		if ( $paged < (int) $wp_query->max_num_pages ) {
			echo '<link rel="next" href="' . esc_url( get_pagenum_link( $paged + 1 ) ) . '">' . "\n";
		}
	},
	9
);

/*
 * robots: noindex low-value internal/parameter pages. Skipped with an SEO plugin.
 */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( decorchi_has_seo_plugin() ) {
			return $robots;
		}

		if ( decorchi_should_noindex_fallback() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;

			unset( $robots['index'], $robots['nofollow'] );
		}

		return $robots;
	},
	20
);