<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Activation tasks and role registration. */
class Install {

	public static function activate() {
		self::roles();

		// Create the affiliate commission table on activation so the
		// first qualifying order never hits a missing table.
		if ( class_exists( '\Decorchi\Core\Affiliate\Table' ) ) {
			Affiliate\Table::install();
		}

		update_option( 'dccore_flush', 1 );
		update_option( 'dccore_version', DCCORE_VERSION );
		Notices\Digest::schedule();
	}

	/** Roles: partner (approved wholesale buyer) and pending partner (waiting for approval). */
	public static function roles() {
		if ( ! get_role( 'dc_partner' ) ) {
			add_role( 'dc_partner', __( 'Partner', 'decorchi-core' ), array( 'read' => true ) );
		}
		if ( ! get_role( 'dc_partner_pending' ) ) {
			add_role( 'dc_partner_pending', __( 'Pending partner', 'decorchi-core' ), array( 'read' => true ) );
		}
	}
}