<?php
namespace Decorchi\Builder;

defined( 'ABSPATH' ) || exit;

class Plugin {

	public static function boot() {
		Collections::init();
		add_action( 'init', array( __CLASS__, 'register_assets' ) );
		add_action( 'wp_enqueue_scripts', function () { wp_enqueue_style( 'dcb-patterns' ); } );
		add_action( 'elementor/preview/enqueue_styles', function () { wp_enqueue_style( 'dcb-patterns' ); wp_enqueue_style( 'dcb-builder' ); } );
		if ( is_admin() ) {
			Admin\Appearance::init();
		}
		add_action( 'elementor/loaded', array( Elementor\Loader::class, 'init' ) );
	}

	public static function register_assets() {
		wp_register_style( 'dcb-patterns', DCB_URL . 'assets/patterns.css', array(), DCB_VERSION );
		wp_register_style( 'dcb-builder', DCB_URL . 'assets/builder.css', array(), DCB_VERSION );
		wp_register_script( 'dcb-builder', DCB_URL . 'assets/builder.js', array(), DCB_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}
}
