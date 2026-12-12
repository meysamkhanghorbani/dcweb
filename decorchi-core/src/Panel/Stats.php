<?php
namespace Decorchi\Core\Panel;

defined( 'ABSPATH' ) || exit;

/**
 * Per-user order statistics.
 *
 * Cached for 10 minutes and flushed whenever an order changes.
 * Cache key is versioned so older cached arrays are discarded after
 * the stats structure changes.
 */
class Stats {

	const CACHE_PREFIX = 'dccore_stats_v2_';

	/**
	 * Register cache invalidation hooks.
	 *
	 * @return void
	 */
	public static function init() {
		$flush = function ( $order_id ) {
			self::flush_for_order( $order_id );
		};

		add_action( 'woocommerce_order_status_changed', $flush );
		add_action( 'woocommerce_new_order', $flush );
		add_action( 'woocommerce_update_order', $flush );
		add_action( 'woocommerce_order_refunded', $flush );
	}

	/**
	 * Clear the cached stats of an order's customer.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function flush_for_order( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );

		if ( $order && $order->get_customer_id() ) {
			delete_transient(
				self::CACHE_PREFIX . (int) $order->get_customer_id()
			);
		}
	}

	/**
	 * Empty stats structure.
	 *
	 * @return array
	 */
	private static function blank() {
		$months = array();

		for ( $i = 11; $i >= 0; $i-- ) {
			$key = wp_date(
				'Y-m',
				strtotime( "-$i months", time() )
			);

			$months[ $key ] = 0.0;
		}

		return array(
			'orders'      => 0,
			'paid_orders' => 0,
			'total'       => 0.0,
			'avg'         => 0.0,
			'saved'       => 0.0,
			'cart_saved'  => 0.0,
			'last_order'  => 0,
			'months'      => $months,
			'status'      => array(),
			'top'         => array(),
		);
	}

	/**
	 * Statuses counted as real purchases.
	 *
	 * @return array
	 */
	private static function paid_statuses() {
		return (array) apply_filters(
			'dccore_stats_paid_statuses',
			array(
				'processing',
				'completed',
				'on-hold',
				'in-production',
				'packing',
				'ready',
				'preorder',
			)
		);
	}

	/**
	 * Return statistics for one user.
	 *
	 * @param int $uid User ID.
	 * @return array
	 */
	public static function for_user( $uid ) {
		$uid = absint( $uid );
		$key = self::CACHE_PREFIX . $uid;

		if ( ! $uid ) {
			return self::blank();
		}

		$cached = get_transient( $key );

		if ( is_array( $cached ) && isset( $cached['cart_saved'] ) ) {
			return $cached;
		}

		$out   = self::blank();
		$valid = self::paid_statuses();

		$limit = (int) apply_filters( 'dccore_stats_order_limit', 500 );
		$limit = max( 50, min( 2000, $limit ) );

		$orders = wc_get_orders(
			array(
				'customer_id' => $uid,
				'limit'       => $limit,
				'status'      => array_keys( wc_get_order_statuses() ),
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);

		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order ) {
				continue;
			}

			$status = $order->get_status();

			$out['status'][ $status ] = isset( $out['status'][ $status ] )
				? $out['status'][ $status ] + 1
				: 1;

			++$out['orders'];

			if ( ! $out['last_order'] ) {
				$out['last_order'] = $order->get_id();
			}

			if ( ! in_array( $status, $valid, true ) ) {
				continue;
			}

			$total = (float) $order->get_total();

			++$out['paid_orders'];
			$out['total'] += $total;

			$cart_discount = (float) $order->get_meta( '_dc_cart_discount' );

			if ( $cart_discount > 0 ) {
				$out['cart_saved'] += $cart_discount;
			}

			$created = $order->get_date_created();

			if ( $created ) {
				$month_key = $created->date( 'Y-m' );

				if ( isset( $out['months'][ $month_key ] ) ) {
					$out['months'][ $month_key ] += $total;
				}
			}

			foreach ( $order->get_items() as $item ) {
				$out['saved'] += (float) $item->get_meta( '_dc_saved' );

				$pid = (int) $item->get_product_id();

				if ( ! $pid ) {
					continue;
				}

				if ( ! isset( $out['top'][ $pid ] ) ) {
					$out['top'][ $pid ] = array(
						'name' => $item->get_name(),
						'qty'  => 0,
					);
				}

				$out['top'][ $pid ]['qty'] += (int) $item->get_quantity();
			}
		}

		$out['saved'] += $out['cart_saved'];

		$out['avg'] = $out['paid_orders']
			? $out['total'] / $out['paid_orders']
			: 0.0;

		uasort(
			$out['top'],
			static function ( $a, $b ) {
				return $b['qty'] <=> $a['qty'];
			}
		);

		$out['top'] = array_slice( $out['top'], 0, 5, true );

		set_transient( $key, $out, 10 * MINUTE_IN_SECONDS );

		return $out;
	}

	/**
	 * Sum statistics of several users (company view).
	 *
	 * @param array $uids User IDs.
	 * @return array
	 */
	public static function aggregate( array $uids ) {
		$uids = array_values(
			array_unique(
				array_filter(
					array_map( 'absint', $uids )
				)
			)
		);

		if ( ! $uids ) {
			return self::blank();
		}

		$agg = self::blank();

		foreach ( $uids as $uid ) {
			$s = self::for_user( $uid );

			foreach (
				array(
					'orders',
					'paid_orders',
					'total',
					'saved',
					'cart_saved',
				) as $k
			) {
				$agg[ $k ] += isset( $s[ $k ] ) ? $s[ $k ] : 0;
			}

			foreach ( $s['months'] as $m => $v ) {
				if ( isset( $agg['months'][ $m ] ) ) {
					$agg['months'][ $m ] += $v;
				}
			}

			foreach ( $s['status'] as $k => $v ) {
				$agg['status'][ $k ] = isset( $agg['status'][ $k ] )
					? $agg['status'][ $k ] + $v
					: $v;
			}

			foreach ( $s['top'] as $pid => $t ) {
				if ( isset( $agg['top'][ $pid ] ) ) {
					$agg['top'][ $pid ]['qty'] += $t['qty'];
				} else {
					$agg['top'][ $pid ] = $t;
				}
			}
		}

		$agg['avg'] = $agg['paid_orders']
			? $agg['total'] / $agg['paid_orders']
			: 0.0;

		uasort(
			$agg['top'],
			static function ( $a, $b ) {
				return $b['qty'] <=> $a['qty'];
			}
		);

		$agg['top'] = array_slice( $agg['top'], 0, 5, true );

		return $agg;
	}

	/**
	 * Inline SVG bar chart of monthly spend.
	 *
	 * @param array $months Month key => amount.
	 * @return string
	 */
	public static function chart( array $months ) {
		if ( ! $months ) {
			return '';
		}

		$values = array_map( 'floatval', array_values( $months ) );
		$max    = max( 1, max( $values ) );

		$width  = 600;
		$height = 170;
		$bar    = $width / max( 1, count( $months ) );

		$svg = '<svg class="dcp-chart" viewBox="0 0 ' . $width . ' ' . ( $height + 24 ) .
			'" preserveAspectRatio="none" role="img" aria-label="' .
			esc_attr__( 'Monthly spend, last 12 months', 'decorchi-core' ) . '">';

		$i = 0;

		foreach ( $months as $month => $value ) {
			$value     = (float) $value;
			$bar_height = (int) round( $value / $max * $height );
			$x          = (int) round( $i * $bar + $bar * 0.15 );

			$svg .= '<rect x="' . $x .
				'" y="' . ( $height - $bar_height ) .
				'" width="' . (int) round( $bar * 0.7 ) .
				'" height="' . max( 2, $bar_height ) .
				'" rx="4" class="' . ( $value > 0 ? 'on' : 'off' ) . '"><title>' .
				esc_html( wp_strip_all_tags( wc_price( $value ) ) ) .
				'</title></rect>';

			$svg .= '<text x="' . (int) round( $i * $bar + $bar / 2 ) .
				'" y="' . ( $height + 16 ) . '" text-anchor="middle">' .
				esc_html( wp_date( 'M', strtotime( $month . '-15' ) ) ) .
				'</text>';

			++$i;
		}

		return $svg . '</svg>';
	}
}