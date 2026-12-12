<?php
namespace Decorchi\Core\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * Boots the cross-cutting product taxonomies.
 *
 * Layer 1 (product type) stays on the native product_cat taxonomy.
 * Layer 4 (attributes) stays on WooCommerce global attributes.
 * This class only adds layer 2 (purpose) and layer 3 (occasion).
 */
class Taxonomies {

	/**
	 * Register all custom product taxonomies.
	 *
	 * @return void
	 */
	public static function init() {
		Purpose::init();
		Occasion::init();

		// Flag a rewrite flush when taxonomies change.
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 100 );
	}

	/**
	 * Flush rewrite rules once after these taxonomies are first added.
	 *
	 * @return void
	 */
	public static function maybe_flush() {
		if ( get_option( 'dccore_tax_flush' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'dccore_tax_flush', 1, false );
	}
}