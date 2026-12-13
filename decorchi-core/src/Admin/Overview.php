<?php
namespace Decorchi\Core\Admin;

use Decorchi\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/** Admin overview: partners, pending requests, discounts, 30-day revenue split by customer type. */
class Overview {

	public static function init() {}

	private static function stats() {
		$cached = get_transient( 'dccore_overview' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$orders = wc_get_orders(
			array(
				'limit'        => 500,
				'status'       => array( 'processing', 'completed', 'in-production', 'packing', 'ready' ),
				'date_created' => '>' . ( time() - 30 * DAY_IN_SECONDS ),
				'orderby'      => 'date',
				'order'        => 'DESC',
			)
		);
		$by = array( 'partner' => 0.0, 'customer' => 0.0, 'guest' => 0.0 );
		$cnt = array( 'partner' => 0, 'customer' => 0, 'guest' => 0 );
		$top = array();
		$comp = array();
		foreach ( $orders as $o ) {
			$uid = $o->get_customer_id();
			$k   = ! $uid ? 'guest' : ( Helpers::is_partner( $uid ) ? 'partner' : 'customer' );
			$by[ $k ] += (float) $o->get_total();
			++$cnt[ $k ];
			$cid = $uid ? Helpers::user_company( $uid ) : 0;
			if ( $cid ) {
				$comp[ $cid ] = ( isset( $comp[ $cid ] ) ? $comp[ $cid ] : 0 ) + (float) $o->get_total();
			}
			if ( 'partner' === $k ) {
				$top[ $uid ] = ( isset( $top[ $uid ] ) ? $top[ $uid ] : 0 ) + (float) $o->get_total();
			}
		}
		arsort( $top );
		arsort( $comp );
		$out = array( 'by' => $by, 'cnt' => $cnt, 'top' => array_slice( $top, 0, 5, true ), 'comp' => array_slice( $comp, 0, 5, true ), 'n' => count( $orders ) );
		set_transient( 'dccore_overview', $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$counts  = count_users();
		$roles   = isset( $counts['avail_roles'] ) ? $counts['avail_roles'] : array();
		$partner = isset( $roles['dc_partner'] ) ? (int) $roles['dc_partner'] : 0;
		$pending = isset( $roles['dc_partner_pending'] ) ? (int) $roles['dc_partner_pending'] : 0;
		$rules   = wp_count_posts( 'dc_discount' );
		$s       = self::stats();

		echo '<div class="wrap dcc-wrap"><h1>' . esc_html__( 'Decorchi overview', 'decorchi-core' ) . '</h1><div class="dcc-cards">';
		$cards = array(
			array( __( 'Partners', 'decorchi-core' ), number_format_i18n( $partner ), admin_url( 'users.php?role=dc_partner' ) ),
			array( __( 'Pending requests', 'decorchi-core' ), number_format_i18n( $pending ), admin_url( 'admin.php?page=decorchi-partners' ) ),
			array( __( 'Active discount rules', 'decorchi-core' ), number_format_i18n( isset( $rules->publish ) ? $rules->publish : 0 ), admin_url( 'edit.php?post_type=dc_discount' ) ),
			array( __( 'Orders (30 days)', 'decorchi-core' ), number_format_i18n( $s['n'] ), admin_url( 'admin.php?page=wc-orders' ) ),
		);
		foreach ( $cards as $c ) {
			printf( '<a class="dcc-card" href="%1$s"><span>%2$s</span><b>%3$s</b></a>', esc_url( $c[2] ), esc_html( $c[0] ), esc_html( $c[1] ) );
		}
		echo '</div><h2>' . esc_html__( 'Revenue, last 30 days', 'decorchi-core' ) . '</h2><table class="widefat striped" style="max-width:640px"><thead><tr><th>' . esc_html__( 'Customer type', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Orders', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Revenue', 'decorchi-core' ) . '</th></tr></thead><tbody>';
		$labels = array( 'partner' => __( 'Partners', 'decorchi-core' ), 'customer' => __( 'Customers', 'decorchi-core' ), 'guest' => __( 'Guests', 'decorchi-core' ) );
		foreach ( $labels as $k => $l ) {
			echo '<tr><td>' . esc_html( $l ) . '</td><td>' . esc_html( number_format_i18n( $s['cnt'][ $k ] ) ) . '</td><td>' . wp_kses_post( wc_price( $s['by'][ $k ] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( $s['top'] ) {
			echo '<h2>' . esc_html__( 'Top partners', 'decorchi-core' ) . '</h2><table class="widefat striped" style="max-width:640px"><tbody>';
			foreach ( $s['top'] as $uid => $total ) {
				$u = get_userdata( $uid );
				echo '<tr><td>' . esc_html( $u ? $u->display_name : '#' . $uid ) . '</td><td>' . wp_kses_post( wc_price( $total ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( ! empty( $s['comp'] ) ) {
			echo '<h2>شرکت‌های پرخرید (۳۰ روز)</h2><table class="widefat striped" style="max-width:640px"><tbody>';
			foreach ( $s['comp'] as $cid => $total ) {
				echo '<tr><td>' . esc_html( get_the_title( $cid ) ) . '</td><td>' . wp_kses_post( wc_price( $total ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '<p class="description">' . esc_html__( 'Figures use up to 500 recent orders and refresh every 10 minutes.', 'decorchi-core' ) . '</p></div>';
	}
}
