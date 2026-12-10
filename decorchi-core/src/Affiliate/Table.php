<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Commission ledger table installer.
 *
 * A dedicated table keeps commission rows fast to query and keeps the
 * postmeta table clean, which matters once order volume grows.
 */
class Table {

	const DB_VERSION_OPTION = 'dccore_affiliate_db';
	const DB_VERSION        = 2;

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_install' ) );
	}

	/**
	 * Full table name.
	 *
	 * @return string
	 */
	public static function name() {
		global $wpdb;

		return $wpdb->prefix . 'dc_commissions';
	}

	/**
	 * Create or upgrade the table when needed.
	 *
	 * @return void
	 */
	public static function maybe_install() {
		if ( (int) get_option( self::DB_VERSION_OPTION ) === self::DB_VERSION ) {
			return;
		}

		self::install();
	}

	/**
	 * Create the table.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::name();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			partner_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			term_id bigint(20) unsigned NOT NULL DEFAULT 0,
			period varchar(10) NOT NULL DEFAULT '',
			base_rate decimal(6,2) NOT NULL DEFAULT 0,
			bonus_rate decimal(6,2) NOT NULL DEFAULT 0,
			eligible decimal(18,2) NOT NULL DEFAULT 0,
			amount decimal(18,2) NOT NULL DEFAULT 0,
			status varchar(20) NOT NULL DEFAULT 'pending',
			payout_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			available_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			paid_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY partner_status (partner_id, status),
			KEY partner_period (partner_id, period),
			KEY order_id (order_id),
			KEY available_at (available_at),
			KEY payout_id (payout_id)
		) {$collate};";

		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION, false );
	}
}