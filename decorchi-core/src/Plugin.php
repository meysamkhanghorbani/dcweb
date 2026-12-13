<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Wires every module. Each module registers its own hooks in init(). */
class Plugin {

	/** Run a module's init and turn any fatal error (including parse errors) into an admin notice instead of a white screen. */
	private static function safe( $fn ) {
		try {
			$fn();
		} catch ( \Throwable $e ) {
			$msg = $e->getMessage() . ' @ ' . basename( $e->getFile() ) . ':' . $e->getLine();
			error_log( 'Decorchi Core module error: ' . $msg ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
			add_action( 'admin_notices', function () use ( $msg ) {
				if ( current_user_can( 'manage_options' ) ) {
					echo '<div class="notice notice-error"><p><b>هسته دکورچی:</b> یکی از ماژول‌ها بارگذاری نشد: <code>' . esc_html( $msg ) . '</code></p></div>';
				}
			} );
		}
	}

	public static function boot() {
		Install::roles();
		Settings::init();

		Frontend\Assets::init();

		Domain\Groups::init();
		Domain\Companies::init();
		Domain\Statuses::init();
		self::safe( function () {
			Domain\PartnerFields::init();
		} );
		self::safe( function () {
			Domain\CompanyJoin::init();
		} );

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
		self::safe( function () {
			B2B\Wholesale::init();
		} );
		self::safe( function () {
			Content\Slides::init();
		} );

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
		self::safe( function () {
			Panel\Dashboard::init();
		} );
		Panel\Profile::init();
		Panel\Enhance::init();
		Panel\Requests::init();

		if ( is_admin() ) {
			self::safe( function () {
			self::safe( function () {
				Admin\Nav::init();
			} );
		} );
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