<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Wires every module. Each module registers its own hooks in init(). */
class Plugin {

	public static function boot() {
		Install::roles();
		Settings::init();

		Frontend\Assets::init();

		Domain\Groups::init();
		Domain\Companies::init();
		Domain\Statuses::init();

		Taxonomy\Taxonomies::init();

		SEO\TermMeta::init();
		SEO\ArchiveRenderer::init();
		SEO\FaqSchema::init();
		SEO\Crawl::init();
		SEO\Sitemap::init();

		Product\Conversion::init();
		Product\CustomRequest::init();
		Product\Schema::init();
		Product\ImageAlt::init();

		B2B\Landing::init();

		Affiliate\Engine::init();
		Affiliate\Attribution::init();
		Affiliate\Payouts::init();
		Affiliate\Panel::init();

		if ( is_admin() ) {
			Affiliate\Admin::init();
			Affiliate\PayoutAdmin::init();
		}

		Pricing\Rules::init();
		Pricing\Engine::init();

		Notices\Notices::init();
		Notices\Digest::init();

		Registration::init();

		Panel\Account::init();
		Panel\Profile::init();
		Panel\Enhance::init();
		Panel\Requests::init();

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