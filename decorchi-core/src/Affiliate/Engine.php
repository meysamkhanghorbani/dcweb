<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Commission engine.
 *
 * Records commissions when an order reaches a qualifying status,
 * releases them after the hold period, cancels them on refund, and
 * applies the monthly tier bonus to every row of a closed period.
 */
class Engine {

	const ORDER_PARTNER_META = '_dc_affiliate_partner';
	const ORDER_FLAG_META    = '_dc_affiliate_recorded';
	const CRON_HOOK          = 'dccore_affiliate_daily';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		Table::init();

		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'on_status_change' ), 20, 4 );
		add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_refund' ), 20, 2 );

		add_action( self::CRON_HOOK, array( __CLASS__, 'run_daily' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ), 20 );
	}

	/**
	 * Make sure the daily job exists.
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	/**
	 * React to order status transitions.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $from     Old status.
	 * @param string $to       New status.
	 * @param object $order    Order object.
	 * @return void
	 */
	public static function on_status_change( $order_id, $from, $to, $order = null ) {
		if ( ! Config::get( 'enabled' ) ) {
			return;
		}

		$qualifying = (array) Config::get( 'statuses', array( 'completed' ) );

		if ( in_array( $to, $qualifying, true ) ) {
			self::record( $order_id );

			return;
		}

		if ( in_array( $to, array( 'cancelled', 'refunded', 'failed' ), true ) ) {
			Ledger::cancel_order( $order_id, $to );
		}
	}

	/**
	 * Cancel commissions when an order is fully refunded.
	 *
	 * @param int $order_id  Order ID.
	 * @param int $refund_id Refund ID.
	 * @return void
	 */
	public static function on_refund( $order_id, $refund_id ) {
		unset( $refund_id );

		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Only cancel when nothing is left to pay for.
		if ( (float) $order->get_remaining_refund_amount() <= 0 ) {
			Ledger::cancel_order( $order_id, 'refunded' );
		}
	}

	/**
	 * The partner credited for an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return int
	 */
	public static function partner_for_order( $order ) {
		$partner_id = absint( $order->get_meta( self::ORDER_PARTNER_META ) );

		/**
		 * Filters the partner credited for an order.
		 *
		 * Attribution (link, code, cookie) sets this meta; this filter
		 * lets other modules override it.
		 *
		 * @param int       $partner_id Partner user ID.
		 * @param \WC_Order $order      Order.
		 */
		return (int) apply_filters( 'dccore_order_partner', $partner_id, $order );
	}

	/**
	 * Record commissions for an order.
	 *
	 * @param int $order_id Order ID.
	 * @return int Number of rows created.
	 */
	public static function record( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return 0;
		}

		if ( $order->get_meta( self::ORDER_FLAG_META ) || Ledger::order_recorded( $order_id ) ) {
			return 0;
		}

		$partner_id = self::partner_for_order( $order );

		if ( ! $partner_id ) {
			return 0;
		}

		if (
			! Config::get( 'allow_self' ) &&
			(int) $order->get_customer_id() === $partner_id
		) {
			$order->add_order_note( __( 'Affiliate commission skipped: the partner bought through their own link.', 'decorchi-core' ) );
			$order->update_meta_data( self::ORDER_FLAG_META, 1 );
			$order->save();

			return 0;
		}

		$period       = Period::key( $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time() );
		$hold_days    = (int) Config::get( 'hold_days' );
		$available_at = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) + ( $hold_days * DAY_IN_SECONDS ) ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
		$use_gross    = ( 'gross' === Config::get( 'base' ) );
		$max_rate     = (float) Config::get( 'max_rate' );
		$decimals     = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 0;

		$created = 0;
		$total   = 0.0;

		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! $item instanceof \WC_Order_Item_Product ) {
				continue;
			}

			$product_id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();

			$eligible = (float) $item->get_total();

			if ( $use_gross ) {
				$eligible += (float) $item->get_total_tax();
			}

			// Subtract anything already refunded for this line.
			$refunded = (float) $order->get_total_refunded_for_item( $item_id );

			if ( $refunded > 0 ) {
				$eligible = max( 0, $eligible - $refunded );
			}

			if ( $eligible <= 0 ) {
				continue;
			}

			list( $base_rate, $term_id ) = Rates::for_product( $product_id );

			/**
			 * Filters the base rate of a single order line.
			 *
			 * @param float     $base_rate  Percentage.
			 * @param int       $product_id Product ID.
			 * @param \WC_Order $order      Order.
			 */
			$base_rate = (float) apply_filters( 'dccore_commission_base_rate', $base_rate, $product_id, $order );

			$base_rate = min( $max_rate, Config::clamp_rate( $base_rate ) );

			if ( $base_rate <= 0 ) {
				continue;
			}

			$amount = round( $eligible * $base_rate / 100, $decimals );

			Ledger::insert(
				array(
					'partner_id'    => $partner_id,
					'order_id'      => $order_id,
					'order_item_id' => $item_id,
					'product_id'    => $product_id,
					'term_id'       => $term_id,
					'period'        => $period,
					'base_rate'     => $base_rate,
					'bonus_rate'    => 0,
					'eligible'      => $eligible,
					'amount'        => $amount,
					'status'        => 'pending',
					'created_at'    => current_time( 'mysql' ),
					'available_at'  => $available_at,
				)
			);

			$created++;
			$total += $amount;
		}

		if ( $created ) {
			$order->update_meta_data( self::ORDER_FLAG_META, 1 );
			$order->update_meta_data( '_dc_affiliate_total', $total );
			$order->update_meta_data( '_dc_affiliate_hold_days', $hold_days );
			$order->add_order_note(
				sprintf(
					/* translators: 1: amount, 2: partner name, 3: days */
					__( 'Affiliate commission %1$s recorded for %2$s. Released after %3$d days.', 'decorchi-core' ),
					wp_strip_all_tags( wc_price( $total ) ),
					get_the_author_meta( 'display_name', $partner_id ),
					$hold_days
				)
			);
			$order->save();

			do_action( 'dccore_commissions_recorded', $order_id, $partner_id, $total );
		}

		return $created;
	}

	/**
	 * Daily maintenance: release held rows and settle closed periods.
	 *
	 * @return void
	 */
	public static function run_daily() {
		self::release_due();
		self::settle_period( Period::previous( Period::key() ) );
	}

	/**
	 * Move pending rows past their hold date to payable.
	 *
	 * @return int Rows released.
	 */
	public static function release_due() {
		global $wpdb;

		$released = $wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . Table::name() . " SET status = 'payable' WHERE status = 'pending' AND available_at <= %s", // phpcs:ignore WordPress.DB.PreparedSQL
				current_time( 'mysql' )
			)
		);

		if ( $released ) {
			do_action( 'dccore_commissions_released', (int) $released );
		}

		return (int) $released;
	}

	/**
	 * Apply the monthly tier bonus to every row of a closed period.
	 *
	 * The bonus is retroactive: once a partner reaches a tier, that
	 * bonus applies to all of their orders in the same month.
	 *
	 * @param string $period Period key.
	 * @return int Partners updated.
	 */
	public static function settle_period( $period ) {
		global $wpdb;

		if ( ! Period::is_closed( $period ) ) {
			return 0;
		}

		$done_key = 'dccore_settled_' . sanitize_key( $period );

		if ( get_option( $done_key ) ) {
			return 0;
		}

		$partners = Ledger::partners_in_period( $period );
		$max_rate = (float) Config::get( 'max_rate' );
		$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 0;
		$updated  = 0;

		foreach ( $partners as $partner_id ) {
			$volume = Ledger::period_volume( $partner_id, $period );
			$bonus  = Config::bonus_for_volume( $volume );

			if ( $bonus <= 0 ) {
				continue;
			}

			$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB
				$wpdb->prepare(
					'SELECT id, eligible, base_rate FROM ' . Table::name() . " WHERE partner_id = %d AND period = %s AND status IN ('pending','payable')", // phpcs:ignore WordPress.DB.PreparedSQL
					$partner_id,
					$period
				)
			);

			foreach ( $rows as $row ) {
				$rate   = min( $max_rate, (float) $row->base_rate + $bonus );
				$amount = round( (float) $row->eligible * $rate / 100, $decimals );

				$wpdb->update( // phpcs:ignore WordPress.DB
					Table::name(),
					array(
						'bonus_rate' => max( 0, $rate - (float) $row->base_rate ),
						'amount'     => $amount,
					),
					array( 'id' => (int) $row->id ),
					array( '%f', '%f' ),
					array( '%d' )
				);
			}

			$updated++;

			do_action( 'dccore_period_settled', $partner_id, $period, $volume, $bonus );
		}

		update_option( $done_key, time(), false );

		return $updated;
	}

	/**
	 * Partner summary used by the panel and the homepage band.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return array
	 */
	public static function summary( $partner_id ) {
		$partner_id = absint( $partner_id );
		$period     = Period::key();
		$volume     = Ledger::period_volume( $partner_id, $period );

		return array(
			'period'        => $period,
			'period_label'  => Period::label( $period ),
			'volume'        => $volume,
			'bonus'         => Config::bonus_for_volume( $volume ),
			'next_tier'     => Config::next_tier( $volume ),
			'pending'       => Ledger::total( $partner_id, 'pending' ),
			'payable'       => Ledger::total( $partner_id, 'payable' ),
			'requested'     => Ledger::total( $partner_id, 'requested' ),
			'paid'          => Ledger::total( $partner_id, 'paid' ),
			'min_payout'    => (float) Config::get( 'min_payout' ),
			'hold_days'     => (int) Config::get( 'hold_days' ),
		);
	}
}