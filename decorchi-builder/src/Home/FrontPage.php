<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Bridges the active homepage template to the theme front page.
 *
 * If the site front page is a specific page built with Elementor or
 * WPBakery, that page wins. Otherwise the active registry template renders.
 */
class FrontPage {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Nothing global needed; the theme calls has_template()/render().
	}

	/**
	 * Whether a built page is assigned as the static front page.
	 *
	 * @return bool
	 */
	public static function front_is_builder_page() {
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			return false;
		}

		$front_id = (int) get_option( 'page_on_front' );

		if ( ! $front_id ) {
			return false;
		}

		if (
			class_exists( '\Elementor\Plugin' ) &&
			'builder' === get_post_meta( $front_id, '_elementor_edit_mode', true )
		) {
			return true;
		}

		if ( 'true' === get_post_meta( $front_id, '_wpb_vc_js_status', true ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Whether the registry homepage should render.
	 *
	 * @return bool
	 */
	public static function has_template() {
		if ( self::front_is_builder_page() ) {
			return false;
		}

		return (bool) Templates::active_id();
	}

	/**
	 * Echo the active homepage template.
	 *
	 * @return void
	 */
	public static function render() {
		$template_id = Templates::active_id();

		if ( ! $template_id ) {
			return;
		}

		$config = Templates::config( $template_id );

		if ( ! is_array( $config ) ) {
			return;
		}

		echo Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$config,
			array(
				'source'      => 'front-page',
				'template_id' => $template_id,
			)
		);
	}
}