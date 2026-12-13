<?php
namespace Decorchi\Core\Panel;

use Decorchi\Core\Affiliate\Period;

defined( 'ABSPATH' ) || exit;

/**
 * Per-user order statistics.
 *
 * Cached for 10 minutes and flushed whenever an order changes.
 * Cache key is versioned so older cached arrays are discarded after
 * the stats structure changes.
 */
class Stats {

	const CACHE_PREFIX = 'dccore_stats_v3_';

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
		$keys   = array();
		$key    = Period::key();

		for ( $i = 0; $i < 12; $i++ ) {
			array_unshift( $keys, $key );
			$key = Period::previous( $key );
		}

		foreach ( $keys as $k ) {
			$months[ $k ] = 0.0;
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
			'cats'        => array(),
			'open_orders' => 0,
			'unpaid'      => 0,
			'dates'       => array(),
			'items'       => 0,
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

			if ( in_array( $status, array( 'processing', 'in-production', 'packing', 'ready', 'preorder', 'on-hold' ), true ) ) {
				++$out['open_orders'];
			}

			if ( in_array( $status, array( 'pending', 'failed' ), true ) ) {
				++$out['unpaid'];
			}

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
				$month_key = Period::key( $created->getTimestamp() );
				$out['dates'][] = $created->getTimestamp();

				if ( isset( $out['months'][ $month_key ] ) ) {
					$out['months'][ $month_key ] += $total;
				}
			}

			foreach ( $order->get_items() as $item ) {
				$out['saved'] += (float) $item->get_meta( '_dc_saved' );

				$pid = (int) $item->get_product_id();
				$out['items'] += (int) $item->get_quantity();

				if ( $pid ) {
					$terms = get_the_terms( $pid, 'product_cat' );

					if ( $terms && ! is_wp_error( $terms ) ) {
						$t = reset( $terms );
						$out['cats'][ (int) $t->term_id ] = array(
							'name'  => $t->name,
							'total' => ( isset( $out['cats'][ (int) $t->term_id ] ) ? $out['cats'][ (int) $t->term_id ]['total'] : 0 ) + (float) $item->get_total(),
						);
					}
				}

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

			$agg['open_orders'] += isset( $s['open_orders'] ) ? $s['open_orders'] : 0;
			$agg['unpaid']      += isset( $s['unpaid'] ) ? $s['unpaid'] : 0;
			$agg['items']       += isset( $s['items'] ) ? $s['items'] : 0;
			$agg['dates']        = array_merge( $agg['dates'], isset( $s['dates'] ) ? $s['dates'] : array() );

			foreach ( isset( $s['cats'] ) ? $s['cats'] : array() as $cid => $c ) {
				if ( isset( $agg['cats'][ $cid ] ) ) {
					$agg['cats'][ $cid ]['total'] += $c['total'];
				} else {
					$agg['cats'][ $cid ] = $c;
				}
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
				esc_html( strtok( Period::label( $month ), ' ' ) ) .
				'</text>';

			++$i;
		}

		return $svg . '</svg>';
	}

	/**
	 * Derived numbers for the dashboard and the statistics page.
	 *
	 * @param array $s Result of for_user() or aggregate().
	 * @return array this, prev, delta (percent or null), year, gap_days, cats (sorted, with share)
	 */
	public static function derived( array $s ) {
		$vals = array_values( $s['months'] );
		$n    = count( $vals );
		$this = $n ? (float) $vals[ $n - 1 ] : 0.0;
		$prev = $n > 1 ? (float) $vals[ $n - 2 ] : 0.0;
		$out  = array(
			'this'  => $this,
			'prev'  => $prev,
			'delta' => $prev > 0 ? round( ( $this - $prev ) / $prev * 100 ) : null,
			'year'  => array_sum( $vals ),
		);

		$dates = isset( $s['dates'] ) ? $s['dates'] : array();
		sort( $dates );
		$gaps = array();

		for ( $i = 1; $i < count( $dates ); $i++ ) {
			$gaps[] = ( $dates[ $i ] - $dates[ $i - 1 ] ) / DAY_IN_SECONDS;
		}

		$out['gap_days'] = $gaps ? (int) round( array_sum( $gaps ) / count( $gaps ) ) : 0;

		$cats  = isset( $s['cats'] ) ? $s['cats'] : array();
		$total = 0.0;

		foreach ( $cats as $c ) {
			$total += $c['total'];
		}

		uasort( $cats, static function ( $a, $b ) { return $b['total'] <=> $a['total']; } );

		foreach ( $cats as $k => $c ) {
			$cats[ $k ]['share'] = $total > 0 ? round( $c['total'] / $total * 100 ) : 0;
		}

		$out['cats'] = array_slice( $cats, 0, 6, true );

		return $out;
	}

	/** Donut chart of category shares (inline SVG). */
	public static function donut( array $cats ) {
		if ( ! $cats ) {
			return '';
		}

		$colors = array( '#0B5561', '#5FD4B8', '#C79A6B', '#7A9E9F', '#B3261E', '#8C979B' );
		$r      = 15.9155;
		$off    = 25;
		$svg    = '<svg class="dcp-donut" viewBox="0 0 42 42" role="img" aria-label="' . esc_attr__( 'Purchases by category', 'decorchi-core' ) . '"><circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="#0000001a" stroke-width="5"/>';
		$i      = 0;

		foreach ( $cats as $c ) {
			$p    = max( 0, min( 100, (float) $c['share'] ) );
			$svg .= '<circle cx="21" cy="21" r="' . $r . '" fill="none" stroke="' . $colors[ $i % count( $colors ) ] . '" stroke-width="5" stroke-dasharray="' . $p . ' ' . ( 100 - $p ) . '" stroke-dashoffset="' . $off . '"><title>' . esc_html( $c['name'] . ' ' . $p . '%' ) . '</title></circle>';
			$off -= $p;
			++$i;
		}

		return $svg . '</svg>';
	}
}
