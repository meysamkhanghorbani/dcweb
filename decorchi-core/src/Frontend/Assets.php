<?php
namespace Decorchi\Core\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * Conditional frontend assets for Decorchi Core.
 */
class Assets {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'wp_enqueue_scripts',
			array( __CLASS__, 'enqueue' ),
			30
		);
	}

	/**
	 * Enqueue the shared frontend stylesheet where needed.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! self::needed() ) {
			return;
		}

		wp_enqueue_style(
			'dccore-frontend',
			DCCORE_URL . 'assets/frontend.css',
			array(),
			DCCORE_VERSION
		);
	}

	/**
	 * Determine whether current page uses a Core frontend component.
	 *
	 * @return bool
	 */
	private static function needed() {
		if (
			class_exists( '\Decorchi\Core\SEO\ArchiveRenderer' ) &&
			\Decorchi\Core\SEO\ArchiveRenderer::current_term()
		) {
			return true;
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();

		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$content = (string) $post->post_content;

		foreach (
			array(
				'dc_b2b_benefits',
				'dc_b2b_steps',
				'dc_b2b_terms',
				'decorchi_request',
			) as $shortcode
		) {
			if ( has_shortcode( $content, $shortcode ) ) {
				return true;
			}
		}

		return false;
	}
}