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
foreach ( array( 'dc_discount', 'dc_group', 'dc_company', 'dc_notice' ) as $type ) {
	foreach ( get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dc\_%'" ); // phpcs:ignore WordPress.DB
foreach ( array( 'dccore_settings', 'dccore_version', 'dccore_flush', 'dccore_rules_ver', 'dccore_digest_last' ) as $opt ) {
	delete_option( $opt );
}
remove_role( 'dc_partner' );
remove_role( 'dc_partner_pending' );
