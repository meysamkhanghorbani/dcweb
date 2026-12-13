<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Boots modules. */
class Plugin {

	public static function boot() {
		Queue::init();
		Events\Listeners::init();
		Linking::init();
		Requests::init();
		Report::init();
		if ( is_admin() ) {
			Admin\Page::init();
		}
		add_action( 'init', function () {
			if ( get_option( 'dcc_flush' ) ) {
				flush_rewrite_rules( false );
				delete_option( 'dcc_flush' );
			}
		}, 99 );
	}
}
