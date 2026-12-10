<?php
/**
 * SEO plugin compatibility and resource hints.
 *
 * - Preconnect to Google Fonts for a faster LCP.
 * - Keep Decorchi's noindex policy consistent when Yoast/Rank Math own robots.
 * - A reserved filter stub to enrich the Yoast schema graph in Sprint 2.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Preconnect to Google Fonts hosts when the Google font source is used.
 */
add_filter(
	'wp_resource_hints',
	function ( $hints, $relation_type ) {
		$source = function_exists( 'decorchi_opt' ) ? decorchi_opt( 'font_source', 'google' ) : 'google';

		if ( 'google' !== $source || 'preconnect' !== $relation_type ) {
			return $hints;
		}

		$hints[] = array( 'href' => 'https://fonts.googleapis.com' );
		$hints[] = array(
			'href'        => 'https://fonts.gstatic.com',
			'crossorigin' => 'anonymous',
		);

		return $hints;
	},
	10,
	2
);

/**
 * Nudge Yoast to noindex internal/parameter pages too.
 */
add_filter(
	'wpseo_robots_array',
	function ( $robots ) {
		$noindex = function_exists( 'decorchi_should_noindex_fallback' )
			? decorchi_should_noindex_fallback()
			: ( function_exists( 'is_account_page' ) && ( is_account_page() || is_cart() || is_checkout() ) );

		if ( $noindex ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}

		return $robots;
	},
	20
);

/**
 * Nudge Rank Math to noindex the same low-value pages.
 */
add_filter(
	'rank_math/frontend/robots',
	function ( $robots ) {
		if ( function_exists( 'decorchi_should_noindex_fallback' ) && decorchi_should_noindex_fallback() ) {
			$robots['index'] = 'noindex';
		}

		return $robots;
	},
	20
);

/**
 * Reserved for Sprint 2: enrich the Yoast schema graph with Decorchi
 * fields (material, lead time, customization) WITHOUT a second block.
 */
add_filter(
	'wpseo_schema_graph',
	function ( $graph ) {
		return $graph;
	},
	20
);