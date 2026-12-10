<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Wires every module. Each module registers its own hooks in init(). */
class Plugin {

	public static function boot() {
		Install::roles();

		Domain\Groups::init();
		Domain\Companies::init();
		Domain\Statuses::init();
		Pricing\Rules::init();
		Pricing\Engine::init();
		Notices\Notices::init();
		Notices\Digest::init();
		Registration::init();
		Panel\Account::init();
		Panel\Profile::init();

		if ( is_admin() ) {
			Admin\SettingsPage::init();
			Admin\Overview::init();
			Admin\Partners::init();
		}

		add_action(
			'init',
			function () {
				if ( get_option( 'dccore_flush' ) ) {
					flush_rewrite_rules( false );
					delete_option( 'dccore_flush' );
				}
			},
			99
		);
	}
}
