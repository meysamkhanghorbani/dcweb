<?php
namespace Decorchi\Core\Notices;

use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** Scheduled email digest of new products (opt-in only) and one-click unsubscribe. SMS: see hook dccore_notify_sms. */
class Digest {

	const HOOK = 'dccore_digest';

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
		add_action( 'dccore_reschedule', array( __CLASS__, 'schedule' ) );
		add_action( 'init', array( __CLASS__, 'unsubscribe' ) );
		add_action( 'init', array( __CLASS__, 'ensure_scheduled' ), 20 );
	}

	public static function schedule() {
		wp_clear_scheduled_hook( self::HOOK );
		$mode = Settings::get( 'digest' );
		if ( 'off' !== $mode ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'monthly' === $mode ? 'dccore_monthly' : 'weekly', self::HOOK );
		}
	}

	public static function ensure_scheduled() {
		if ( 'off' !== Settings::get( 'digest' ) && ! wp_next_scheduled( self::HOOK ) ) {
			self::schedule();
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	public static function token( $uid ) {
		return hash_hmac( 'sha256', $uid . '|dc_unsub', wp_salt( 'auth' ) );
	}

	public static function unsubscribe() {
		if ( empty( $_GET['dc_unsub'] ) || empty( $_GET['t'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$uid = absint( $_GET['dc_unsub'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$t   = sanitize_text_field( wp_unslash( $_GET['t'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $uid && hash_equals( self::token( $uid ), $t ) ) {
			update_user_meta( $uid, 'dc_pref_email_new', 0 );
			wp_die( esc_html__( 'You are unsubscribed from new-product emails.', 'decorchi-core' ), '', array( 'response' => 200 ) );
		}
	}

	public static function run() {
		$since = (int) get_option( 'dccore_digest_last', time() - WEEK_IN_SECONDS );
		$posts = get_posts( array( 'post_type' => Notices::CPT, 'post_status' => 'publish', 'numberposts' => 20, 'meta_key' => '_dc_kind', 'meta_value' => 'new_product', 'date_query' => array( array( 'after' => gmdate( 'Y-m-d H:i:s', $since ), 'column' => 'post_date_gmt' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		update_option( 'dccore_digest_last', time(), false );
		if ( ! $posts ) {
			return;
		}
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
		for ( $page = 1; $page <= 5; $page++ ) {
			$users = get_users( array( 'meta_key' => 'dc_pref_email_new', 'meta_value' => '1', 'number' => 200, 'paged' => $page, 'fields' => array( 'ID', 'user_email', 'display_name' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( ! $users ) {
				break;
			}
			foreach ( $users as $u ) {
				$lines = array();
				foreach ( $posts as $p ) {
					$aud = get_post_meta( $p->ID, '_dc_aud', true );
					if ( 'partners' === $aud && ! \Decorchi\Core\Helpers::is_partner( $u->ID ) ) {
						continue;
					}
					$lines[] = '- ' . $p->post_title . "\n  " . get_post_meta( $p->ID, '_dc_url', true );
				}
				if ( ! $lines ) {
					continue;
				}
				$unsub = add_query_arg( array( 'dc_unsub' => $u->ID, 't' => self::token( $u->ID ) ), home_url( '/' ) );
				$body  = sprintf( /* translators: %s: name */ __( "Hello %s,\n\nNew arrivals:\n\n", 'decorchi-core' ), $u->display_name ) . implode( "\n", $lines ) . "\n\n" . __( 'Unsubscribe:', 'decorchi-core' ) . ' ' . $unsub;
				wp_mail( $u->user_email, sprintf( /* translators: %s: site */ __( 'New arrivals at %s', 'decorchi-core' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ), $body, $headers );
				do_action( 'dccore_notify_sms', $u->ID, sprintf( /* translators: %d: count */ _n( '%d new product', '%d new products', count( $lines ), 'decorchi-core' ), count( $lines ) ) );
			}
		}
	}
}

add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['dccore_monthly'] = array( 'interval' => 30 * DAY_IN_SECONDS, 'display' => __( 'Monthly', 'decorchi-core' ) );
		return $s;
	}
);
