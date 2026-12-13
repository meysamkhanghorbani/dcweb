<?php
namespace Decorchi\Core\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Sitemap hygiene.
 *
 * Keeps noindex term archives and private commerce pages out of every
 * sitemap: WordPress core, Yoast and Rank Math.
 */
class Sitemap {

	const CACHE_KEY = 'dccore_noindex_term_ids';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_sitemaps_taxonomies_query_args', array( __CLASS__, 'core_exclude_terms' ), 20, 2 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'core_exclude_posts' ), 20, 2 );

		add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( __CLASS__, 'yoast_exclude_terms' ), 20 );
		add_filter( 'wpseo_exclude_from_sitemap_by_post_ids', array( __CLASS__, 'yoast_exclude_posts' ), 20 );

		add_filter( 'rank_math/sitemap/exclude_term_ids', array( __CLASS__, 'rank_math_exclude_terms' ), 20 );
		add_filter( 'rank_math/sitemap/exclude_post_ids', array( __CLASS__, 'rank_math_exclude_posts' ), 20 );

		foreach ( TermMeta::taxonomies() as $tax ) {
			add_action( 'edited_' . $tax, array( __CLASS__, 'flush_cache' ) );
			add_action( 'created_' . $tax, array( __CLASS__, 'flush_cache' ) );
			add_action( 'delete_' . $tax, array( __CLASS__, 'flush_cache' ) );
		}
	}

	/**
	 * Term IDs manually marked as noindex.
	 *
	 * @return array
	 */
	public static function noindex_term_ids() {
		$cached = get_transient( self::CACHE_KEY );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$ids = get_terms(
			array(
				'taxonomy'   => TermMeta::taxonomies(),
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => TermMeta::META_INDEX,
						'value'   => 'noindex',
						'compare' => '=',
					),
				),
			)
		);

		if ( is_wp_error( $ids ) || ! is_array( $ids ) ) {
			$ids = array();
		}

		$ids = array_values( array_map( 'absint', $ids ) );

		set_transient( self::CACHE_KEY, $ids, DAY_IN_SECONDS );

		return $ids;
	}

	/**
	 * Page IDs that should never appear in a sitemap.
	 *
	 * @return array
	 */
	public static function private_page_ids() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return array();
		}

		$ids = array(
			(int) wc_get_page_id( 'cart' ),
			(int) wc_get_page_id( 'checkout' ),
			(int) wc_get_page_id( 'myaccount' ),
		);

		return array_values( array_filter( $ids, function ( $id ) {
			return $id > 0;
		} ) );
	}

	/**
	 * Clear the cached term list.
	 *
	 * @return void
	 */
	public static function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Core sitemap: exclude noindex terms.
	 *
	 * @param array  $args     Query args.
	 * @param string $taxonomy Taxonomy.
	 * @return array
	 */
	public static function core_exclude_terms( $args, $taxonomy ) {
		if ( ! in_array( $taxonomy, TermMeta::taxonomies(), true ) ) {
			return $args;
		}

		$ids = self::noindex_term_ids();

		if ( empty( $ids ) ) {
			return $args;
		}

		$existing = isset( $args['exclude'] ) ? (array) $args['exclude'] : array();

		$args['exclude'] = array_values( array_unique( array_merge( $existing, $ids ) ) );

		return $args;
	}

	/**
	 * Core sitemap: exclude private commerce pages.
	 *
	 * @param array  $args      Query args.
	 * @param string $post_type Post type.
	 * @return array
	 */
	public static function core_exclude_posts( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}

		$ids = self::private_page_ids();

		if ( empty( $ids ) ) {
			return $args;
		}

		$existing = isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array();

		$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $ids ) ) );

		return $args;
	}

	/**
	 * Yoast: exclude noindex terms.
	 *
	 * @param array $ids Term IDs.
	 * @return array
	 */
	public static function yoast_exclude_terms( $ids ) {
		return array_values( array_unique( array_merge( (array) $ids, self::noindex_term_ids() ) ) );
	}

	/**
	 * Yoast: exclude private commerce pages.
	 *
	 * @param array $ids Post IDs.
	 * @return array
	 */
	public static function yoast_exclude_posts( $ids ) {
		return array_values( array_unique( array_merge( (array) $ids, self::private_page_ids() ) ) );
	}

	/**
	 * Rank Math: exclude noindex terms (comma separated string).
	 *
	 * @param string $ids Current list.
	 * @return string
	 */
	public static function rank_math_exclude_terms( $ids ) {
		return self::merge_csv( $ids, self::noindex_term_ids() );
	}

	/**
	 * Rank Math: exclude private commerce pages.
	 *
	 * @param string $ids Current list.
	 * @return string
	 */
	public static function rank_math_exclude_posts( $ids ) {
		return self::merge_csv( $ids, self::private_page_ids() );
	}

	/**
	 * Merge a comma separated list with an array of IDs.
	 *
	 * @param mixed $csv Existing value.
	 * @param array $add IDs to add.
	 * @return string
	 */
	private static function merge_csv( $csv, $add ) {
		$current = array_filter( array_map( 'absint', explode( ',', (string) $csv ) ) );
		$merged  = array_values( array_unique( array_merge( $current, array_map( 'absint', (array) $add ) ) ) );

		return implode( ',', $merged );
	}
}