<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Chooses between an active page-builder front page and a registry homepage.
 *
 * @package DecorchiBuilder
 */
class FrontPage {

	/**
	 * The theme calls this class directly; no global hooks are required.
	 */
	public static function init() {}

	/**
	 * Whether the assigned static front page belongs to an active page builder.
	 *
	 * Stored editing flags can remain after a builder is deactivated.
	 *
	 * @return bool
	 */
	public static function front_is_builder_page() {
		if ( 'page' !== get_option( 'show_on_front' ) ) {
			return false;
		}

		$front_id = (int) get_option( 'page_on_front' );

		if ( $front_id < 1 ) {
			return false;
		}

		if (
			class_exists( '\Elementor\Plugin' ) &&
			'builder' === get_post_meta( $front_id, '_elementor_edit_mode', true )
		) {
			return true;
		}

		$wpbakery_active = defined( 'WPB_VC_VERSION' ) || class_exists( '\Vc_Manager' );

		return $wpbakery_active &&
			'true' === get_post_meta( $front_id, '_wpb_vc_js_status', true );
	}

	/**
	 * Whether a registry homepage is selected and not superseded.
	 *
	 * @return bool
	 */
	public static function has_template() {
		return ! self::front_is_builder_page() && (bool) Templates::active_id();
	}

	/**
	 * Render the selected registry homepage.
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

		// Renderer owns the escaping of each registered section.
		echo Renderer::render(
			$config,
			array(
				'source'      => 'front-page',
				'template_id' => $template_id,
			)
		);
	}
}