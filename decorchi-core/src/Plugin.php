<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Wires every module. Each module registers its own hooks in init(). */
class Plugin {

	public static function boot() {
		Install::roles();
		Settings::init();

		Domain\Groups::init();
		Domain\Companies::init();
		Domain\Statuses::init();
		Taxonomy\Taxonomies::init();

		Affiliate\Engine::init();
		Affiliate\Attribution::init();
		Affiliate\Payouts::init();
		Affiliate\Panel::init();

		Pricing\Rules::init();
		Pricing\Engine::init();

		Notices\Notices::init();
		Notices\Digest::init();

		Registration::init();

		Panel\Account::init();
		Panel\Profile::init();
		Panel\Enhance::init();
		Panel\Compare::init();

		if ( is_admin() ) {
			Affiliate\Admin::init();
			Affiliate\PayoutAdmin::init();
			Admin\SettingsPage::init();
			Admin\Overview::init();
			Admin\Partners::init();
			Social\Composer::init();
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