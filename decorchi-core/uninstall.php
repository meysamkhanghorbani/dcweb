<?php
/**
 * Uninstall. Data is only deleted when "Delete all data on uninstall" is enabled in settings.
 *
 * @package DecorchiCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'dccore_settings', array() );
if ( empty( $settings['delete_on_uninstall'] ) ) {
	return;
}

// Custom post types, including affiliate payouts.
foreach ( array( 'dc_discount', 'dc_group', 'dc_company', 'dc_notice', 'dc_payout' ) as $type ) {
	foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
}

global $wpdb;

// User meta.
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dc\_%'" ); // phpcs:ignore WordPress.DB
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE '\_dc\_%'" ); // phpcs:ignore WordPress.DB

// Affiliate commission ledger table.
$table = $wpdb->prefix . 'dc_commissions';
$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB

// Options. Cover both the fixed list and any affiliate/settled options.
foreach ( array( 'dccore_settings', 'dccore_version', 'dccore_flush', 'dccore_rules_ver', 'dccore_digest_last', 'dccore_affiliate', 'dccore_affiliate_db', 'dccore_affiliate_endpoint', 'dccore_compare_endpoint', 'dccore_tax_flush', 'dccore_aff_cookie_days', 'dccore_aff_cookie_wins', 'dccore_aff_show_code_field', 'dccore_social_default_tags' ) as $opt ) {
	delete_option( $opt );
}

// Dynamic "settled period" flags.
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'dccore\_settled\_%'" ); // phpcs:ignore WordPress.DB

remove_role( 'dc_partner' );
remove_role( 'dc_partner_pending' );