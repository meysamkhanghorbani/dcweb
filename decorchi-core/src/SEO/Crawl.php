<?php
namespace Decorchi\Core\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Crawl policy for faceted navigation and low-value URLs.
 *
 * This class owns the policy inside the plugin so it keeps working
 * even if the theme changes. It never prints its own robots meta tag;
 * it only feeds the core wp_robots filter and the SEO plugin filters,
 * so the page still ends up with exactly one robots tag.
 */
class Crawl {

	/**
	 * Query parameters that make a URL low-value for search engines.
	 *
	 * @return array
	 */
	public static function noindex_params() {
		return array(
			'orderby',
			'min_price',
			'max_price',
			'rating_filter',
			'add-to-cart',
			'removed_item',
			'dc_ref',
			'dc_via',
			'utm_source',
			'utm_medium',
			'utm_campaign',
			'utm_term',
			'utm_content',
			'fbclid',
			'gclid',
			'msclkid',
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 30 );
		add_filter( 'wpseo_robots_array', array( __CLASS__, 'yoast_robots' ), 40 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'rank_math_robots' ), 40 );

		add_filter( 'woocommerce_layered_nav_term_html', array( __CLASS__, 'nofollow_layered_nav' ), 20, 4 );

		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), 20, 2 );
	}

	/**
	 * Is the current request a filtered, sorted or tracked URL?
	 *
	 * @return bool
	 */
	public static function is_filtered_request() {
		if ( is_admin() ) {
			return false;
		}

		foreach ( self::noindex_params() as $param ) {
			if ( isset( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return true;
			}
		}

		foreach ( array_keys( (array) $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$key = (string) $key;

			if (
				0 === strpos( $key, 'filter_' ) ||
				0 === strpos( $key, 'query_type_' ) ||
				0 === strpos( $key, 'pa_' )
			) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Is the current request a commerce page that must stay out of search?
	 *
	 * @return bool
	 */
	public static function is_private_commerce_page() {
		if ( ! function_exists( 'is_account_page' ) ) {
			return false;
		}

		return is_account_page() || is_cart() || is_checkout();
	}

	/**
	 * Should the current request be noindexed?
	 *
	 * @return bool
	 */
	public static function should_noindex() {
		if ( is_search() || is_author() || is_attachment() ) {
			return true;
		}

		if ( self::is_private_commerce_page() ) {
			return true;
		}

		return self::is_filtered_request();
	}

	/**
	 * Core robots filter.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function robots( $robots ) {
		if ( ! self::should_noindex() ) {
			return $robots;
		}

		$robots['noindex'] = true;
		$robots['follow']  = true;

		unset( $robots['index'], $robots['nofollow'] );

		return $robots;
	}

	/**
	 * Yoast robots filter.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function yoast_robots( $robots ) {
		if ( self::should_noindex() ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}

		return $robots;
	}

	/**
	 * Rank Math robots filter.
	 *
	 * @param array $robots Robots directives.
	 * @return array
	 */
	public static function rank_math_robots( $robots ) {
		if ( self::should_noindex() ) {
			$robots['index'] = 'noindex';
		}

		return $robots;
	}

	/**
	 * Add rel="nofollow" to WooCommerce layered navigation links.
	 *
	 * Filter links create endless crawl paths. Users keep them, crawlers
	 * stop following them.
	 *
	 * @param string   $term_html Term markup.
	 * @param \WP_Term $term      Term object.
	 * @param string   $link      Filter link.
	 * @param int      $count     Product count.
	 * @return string
	 */
	public static function nofollow_layered_nav( $term_html, $term, $link, $count ) {
		unset( $term, $link, $count );

		if ( false === strpos( $term_html, '<a ' ) ) {
			return $term_html;
		}

		if ( false !== strpos( $term_html, 'rel=' ) ) {
			return $term_html;
		}

		return str_replace( '<a ', '<a rel="nofollow" ', $term_html );
	}

	/**
	 * Extend the virtual robots.txt.
	 *
	 * Only applies when WordPress serves robots.txt itself (no static file).
	 *
	 * @param string $output Current robots.txt body.
	 * @param bool   $public Whether the site is public.
	 * @return string
	 */
	public static function robots_txt( $output, $public ) {
		if ( ! $public ) {
			return $output;
		}

		$rules = array(
			'',
			'# Decorchi crawl policy',
			'Disallow: /*?*orderby=',
			'Disallow: /*?*filter_',
			'Disallow: /*?*query_type_',
			'Disallow: /*?*min_price=',
			'Disallow: /*?*max_price=',
			'Disallow: /*?*rating_filter=',
			'Disallow: /*?*add-to-cart=',
			'Disallow: /*?*dc_ref=',
			'Disallow: /*?*dc_via=',
			'Disallow: /cart/',
			'Disallow: /checkout/',
			'Disallow: /my-account/',
			'',
		);

		return $output . implode( "\n", $rules );
	}
}