<?php
namespace Decorchi\Connect;

use Decorchi\Connect\Events\Listeners;

defined( 'ABSPATH' ) || exit;

/** Daily summary message at the configured hour (site time zone). */
class Report {

	public static function init() {
		add_action( 'dcc_daily', array( __CLASS__, 'run' ) );
		add_action( 'dcc_reschedule', array( __CLASS__, 'schedule' ) );
		add_action( 'init', function () {
			$ev = Settings::get( 'events' );
			if ( ! empty( $ev['daily_report']['on'] ) && ! wp_next_scheduled( 'dcc_daily' ) ) {
				self::schedule();
			}
		}, 20 );
	}

	public static function schedule() {
		wp_clear_scheduled_hook( 'dcc_daily' );
		$ev = Settings::get( 'events' );
		if ( empty( $ev['daily_report']['on'] ) ) {
			return;
		}
		$dt = new \DateTime( 'today ' . (int) Settings::get( 'daily_hour' ) . ':00', wp_timezone() );
		if ( $dt->getTimestamp() <= time() ) {
			$dt->modify( '+1 day' );
		}
		wp_schedule_event( $dt->getTimestamp(), 'daily', 'dcc_daily' );
	}

	public static function run() {
		$start  = ( new \DateTime( 'today 00:00', wp_timezone() ) )->getTimestamp();
		$orders = wc_get_orders( array( 'limit' => 500, 'status' => array( 'processing', 'completed', 'on-hold' ), 'date_created' => '>=' . $start ) );
		$rev    = 0.0;
		foreach ( $orders as $o ) {
			$rev += (float) $o->get_total();
		}
		$new_users = get_users( array( 'fields' => 'ID', 'number' => 500, 'date_query' => array( array( 'after' => gmdate( 'Y-m-d H:i:s', $start ), 'inclusive' => true ) ) ) );
		$reqs      = get_posts( array( 'post_type' => Requests::CPT, 'post_status' => 'any', 'numberposts' => 200, 'fields' => 'ids', 'date_query' => array( array( 'after' => gmdate( 'Y-m-d H:i:s', $start ) ) ) ) );
		$pending   = get_users( array( 'role' => 'dc_partner_pending', 'fields' => 'ID', 'number' => 500 ) );
		Listeners::fire(
			'daily_report',
			array(
				'date'             => wp_date( get_option( 'date_format' ) ),
				'orders'           => (string) count( $orders ),
				'revenue'          => Format::money( $rev ),
				'new_customers'    => (string) count( $new_users ),
				'requests'         => (string) count( $reqs ),
				'pending_partners' => (string) count( $pending ),
			)
		);
	}
}
