<?php
/**
 * Uninstall: keeps requests and settings unless "delete data" is enabled.
 *
 * @package DecorchiConnect
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
$s = get_option( 'dcc_settings', array() );
if ( empty( $s['delete_on_uninstall'] ) ) {
	return;
}
foreach ( get_posts( array( 'post_type' => 'dc_request', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) {
	wp_delete_post( $id, true );
}
global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dcc\_%'" ); // phpcs:ignore WordPress.DB
foreach ( array( 'dcc_settings', 'dcc_log', 'dcc_flush', 'dcc_bot_username' ) as $o ) {
	delete_option( $o );
}
