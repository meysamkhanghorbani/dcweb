<?php
namespace Decorchi\Core\Panel;

defined( 'ABSPATH' ) || exit;

/** Per-user order statistics (cached 10 minutes, flushed when an order changes). */
class Stats {

	public static function init() {
		$flush = function ( $order_id ) {
			$o = wc_get_order( $order_id );
			if ( $o && $o->get_customer_id() ) {
				delete_transient( 'dccore_stats_' . $o->get_customer_id() );
			}
		};
		add_action( 'woocommerce_order_status_changed', $flush );
		add_action( 'woocommerce_new_order', $flush );
	}

	public static function for_user( $uid ) {
		$key    = 'dccore_stats_' . (int) $uid;
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$valid  = array( 'processing', 'completed', 'on-hold', 'in-production', 'packing', 'ready', 'preorder' );
		$months = array();
		for ( $i = 11; $i >= 0; $i-- ) {
			$months[ wp_date( 'Y-m', strtotime( "-$i months", current_time( 'timestamp' ) ) ) ] = 0.0; // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		}
		$out = array( 'orders' => 0, 'paid_orders' => 0, 'total' => 0.0, 'avg' => 0.0, 'saved' => 0.0, 'months' => $months, 'status' => array(), 'top' => array() );
		$orders = wc_get_orders( array( 'customer_id' => (int) $uid, 'limit' => 500, 'status' => array_keys( wc_get_order_statuses() ), 'orderby' => 'date', 'order' => 'DESC' ) );
		foreach ( $orders as $o ) {
			$st = $o->get_status();
			$out['status'][ $st ] = ( isset( $out['status'][ $st ] ) ? $out['status'][ $st ] : 0 ) + 1;
			++$out['orders'];
			if ( ! in_array( $st, $valid, true ) ) {
				continue;
			}
			$t = (float) $o->get_total();
			++$out['paid_orders'];
			$out['total'] += $t;
			$d = $o->get_date_created();
			if ( $d ) {
				$mk = $d->date( 'Y-m' );
				if ( isset( $out['months'][ $mk ] ) ) {
					$out['months'][ $mk ] += $t;
				}
			}
			foreach ( $o->get_items() as $item ) {
				$out['saved'] += (float) $item->get_meta( '_dc_saved' );
				$pid = $item->get_product_id();
				if ( ! isset( $out['top'][ $pid ] ) ) {
					$out['top'][ $pid ] = array( 'name' => $item->get_name(), 'qty' => 0 );
				}
				$out['top'][ $pid ]['qty'] += (int) $item->get_quantity();
			}
		}
		$out['avg'] = $out['paid_orders'] ? $out['total'] / $out['paid_orders'] : 0;
		uasort( $out['top'], function ( $a, $b ) { return $b['qty'] <=> $a['qty']; } );
		$out['top'] = array_slice( $out['top'], 0, 5, true );
		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/** Sum stats of several users (company view). */
	public static function aggregate( array $uids ) {
		$agg = null;
		foreach ( $uids as $uid ) {
			$s = self::for_user( $uid );
			if ( null === $agg ) {
				$agg = $s;
				continue;
			}
			foreach ( array( 'orders', 'paid_orders', 'total', 'saved' ) as $k ) {
				$agg[ $k ] += $s[ $k ];
			}
			foreach ( $s['months'] as $m => $v ) {
				$agg['months'][ $m ] += $v;
			}
			foreach ( $s['status'] as $k => $v ) {
				$agg['status'][ $k ] = ( isset( $agg['status'][ $k ] ) ? $agg['status'][ $k ] : 0 ) + $v;
			}
			foreach ( $s['top'] as $pid => $t ) {
				if ( isset( $agg['top'][ $pid ] ) ) {
					$agg['top'][ $pid ]['qty'] += $t['qty'];
				} else {
					$agg['top'][ $pid ] = $t;
				}
			}
		}
		if ( null === $agg ) {
			return self::for_user( 0 );
		}
		$agg['avg'] = $agg['paid_orders'] ? $agg['total'] / $agg['paid_orders'] : 0;
		uasort( $agg['top'], function ( $a, $b ) { return $b['qty'] <=> $a['qty']; } );
		$agg['top'] = array_slice( $agg['top'], 0, 5, true );
		return $agg;
	}

	/** Inline SVG bar chart of the monthly spend. */
	public static function chart( array $months ) {
		$max = max( 1, max( $months ) );
		$w   = 600;
		$h   = 170;
		$bw  = $w / count( $months );
		$svg = '<svg class="dcp-chart" viewBox="0 0 ' . $w . ' ' . ( $h + 24 ) . '" role="img" aria-label="' . esc_attr__( 'Monthly spend, last 12 months', 'decorchi-core' ) . '">';
		$i   = 0;
		foreach ( $months as $m => $v ) {
			$bh  = round( $v / $max * $h );
			$x   = round( $i * $bw + $bw * 0.15 );
			$svg .= '<rect x="' . $x . '" y="' . ( $h - $bh ) . '" width="' . round( $bw * 0.7 ) . '" height="' . max( 2, $bh ) . '" rx="4" class="' . ( $v > 0 ? 'on' : 'off' ) . '"><title>' . esc_html( wp_strip_all_tags( wc_price( $v ) ) ) . '</title></rect>';
			$svg .= '<text x="' . round( $i * $bw + $bw / 2 ) . '" y="' . ( $h + 16 ) . '" text-anchor="middle">' . esc_html( wp_date( 'M', strtotime( $m . '-15' ) ) ) . '</text>';
			++$i;
		}
		return $svg . '</svg>';
	}
}
