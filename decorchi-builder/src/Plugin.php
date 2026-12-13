<?php
namespace Decorchi\Builder;

use Decorchi\Builder\Home\Registry;
use Decorchi\Builder\Home\Renderer;
use Decorchi\Builder\Home\Templates;
use Decorchi\Builder\Home\FrontPage;
use Decorchi\Builder\Home\AdminPage;
use Decorchi\Builder\Home\Bootstrap;
use Decorchi\Builder\Home\Sections\Scene;
use Decorchi\Builder\Content\Workshop;
use Decorchi\Builder\Integrations\ElementorBridge;
use Decorchi\Builder\Integrations\WPBakeryBridge;
use Decorchi\Builder\Header\Presets;
use Decorchi\Builder\Header\Renderer as HeaderRenderer;
use Decorchi\Builder\Header\AdminPage as HeaderAdminPage;

defined( 'ABSPATH' ) || exit;

/**
 * Decorchi Builder bootstrap.
 *
 * Modules:
 * - Home:         section registry, renderer, templates, import/export, front page
 * - Content:      workshop diary post type
 * - Header:       header presets, assignments, renderer, admin editor
 * - Integrations: Elementor and WPBakery adapters fed by the registry
 */
class Plugin {

	/**
	 * Register all plugin modules.
	 *
	 * @return void
	 */
	public static function boot() {
		Collections::init();

		// Homepage system.
		Registry::init();
		Bootstrap::init();
		Renderer::init();
		Templates::init();
		FrontPage::init();
		Scene::init();

		// Content types.
		Workshop::init();

		// Header builder.
		Presets::init();
		HeaderRenderer::init();

		// Page builder adapters.
		WPBakeryBridge::init();

		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 99 );

		add_action(
			'wp_enqueue_scripts',
			static function () {
				wp_enqueue_style( 'dcb-patterns' );
				wp_enqueue_script( 'dcb-sections' );
			}
		);

		add_action(
			'elementor/preview/enqueue_styles',
			static function () {
				foreach ( array( 'dcb-patterns', 'dcb-builder', 'dcb-sections', 'dcb-sketch', 'dcb-partner', 'dcb-content', 'dcb-cta' ) as $handle ) {
					wp_enqueue_style( $handle );
				}
			}
		);

		if ( is_admin() ) {
			Admin\Appearance::init();
			AdminPage::init();
			HeaderAdminPage::init();
		}

		add_action(
			'elementor/loaded',
			static function () {
				Elementor\Loader::init();
				ElementorBridge::init();
			}
		);
	}

	/**
	 * Register public assets. Sections enqueue what they need on render.
	 *
	 * @return void
	 */
	public static function register_assets() {
		$styles = array(
			'dcb-patterns' => array( 'assets/patterns.css', array() ),
			'dcb-builder'  => array( 'assets/builder.css', array() ),
			'dcb-sections' => array( 'assets/sections.css', array() ),
			'dcb-header'   => array( 'assets/header.css', array() ),
			'dcb-sketch'   => array( 'assets/sketch-studio.css', array( 'dcb-sections' ) ),
			'dcb-partner'  => array( 'assets/partner-band.css', array( 'dcb-sections' ) ),
			'dcb-content'  => array( 'assets/content-sections.css', array( 'dcb-sections' ) ),
			'dcb-cta'      => array( 'assets/cta-band.css', array( 'dcb-sections' ) ),
		);

		foreach ( $styles as $handle => $style ) {
			wp_register_style( $handle, DCB_URL . $style[0], $style[1], DCB_VERSION );
		}

		$scripts = array(
			'dcb-builder'  => 'assets/builder.js',
			'dcb-header'   => 'assets/header.js',
			'dcb-sections' => 'assets/sections.js',
			'dcb-sketch'   => 'assets/sketch-studio.js',
		);

		foreach ( $scripts as $handle => $path ) {
			wp_register_script(
				$handle,
				DCB_URL . $path,
				array(),
				DCB_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Flush rewrite rules once after activation or a structural update.
	 *
	 * @return void
	 */
	public static function maybe_flush_rewrites() {
		if ( ! get_option( 'dcb_flush' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		delete_option( 'dcb_flush' );
	}
}