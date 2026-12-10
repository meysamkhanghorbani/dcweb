<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Commission ledger access layer.
 *
 * Statuses:
 * pending   - recorded, still inside the hold period
 * payable   - released, can be requested for payout
 * requested - locked inside an open payout request
 * paid      - settled
 * cancelled - order refunded or cancelled
 */
class Ledger {

	/**
	 * Allowed statuses.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array( 'pending', 'payable', 'requested', 'paid', 'cancelled' );
	}

	/**
	 * Insert a commission row.
	 *
	 * @param array $row Row data.
	 * @return int Inserted ID.
	 */
	public static function insert( array $row ) {
		global $wpdb;

		$defaults = array(
			'partner_id'    => 0,
			'order_id'      => 0,
			'order_item_id' => 0,
			'product_id'    => 0,
			'term_id'       => 0,
			'period'        => Period::key(),
			'base_rate'     => 0,
			'bonus_rate'    => 0,
			'eligible'      => 0,
			'amount'        => 0,
			'status'        => 'pending',
			'payout_id'     => 0,
			'created_at'    => current_time( 'mysql' ),
			'available_at'  => current_time( 'mysql' ),
			'paid_at'       => null,
		);

		$row = wp_parse_args( $row, $defaults );

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			Table::name(),
			$row,
			array( '%d', '%d', '%d', '%d', '%d', '%s', '%f', '%f', '%f', '%f', '%s', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Whether an order already has commission rows.
	 *
	 * @param int $order_id Order ID.
	 * @return bool
	 */
	public static function order_recorded( $order_id ) {
		global $wpdb;

		$table = Table::name();

		return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"SELECT COUNT(id) FROM {$table} WHERE order_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $order_id )
			)
		);
	}

	/**
	 * Rows of one order.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public static function by_order( $order_id ) {
		global $wpdb;

		$table = Table::name();

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE order_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $order_id )
			)
		);
	}

	/**
	 * Cancel every row of an order.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $reason   Optional reason for the log.
	 * @return int Rows affected.
	 */
	public static function cancel_order( $order_id, $reason = '' ) {
		global $wpdb;

		$affected = $wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . Table::name() . " SET status = 'cancelled' WHERE order_id = %d AND status IN ('pending','payable')", // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $order_id )
			)
		);

		if ( $affected ) {
			do_action( 'dccore_commissions_cancelled', absint( $order_id ), $reason );
		}

		return (int) $affected;
	}

	/**
	 * Sum of a partner's commissions in a status.
	 *
	 * @param int          $partner_id Partner user ID.
	 * @param string|array $status     Status or statuses.
	 * @return float
	 */
	public static function total( $partner_id, $status ) {
		global $wpdb;

		$statuses = array_values(
			array_intersect( (array) $status, self::statuses() )
		);

		if ( ! $statuses ) {
			return 0.0;
		}

		$placeholders = implode( ', ', array_fill( 0, count( $statuses ), '%s' ) );

		$sql = $wpdb->prepare(
			'SELECT COALESCE(SUM(amount),0) FROM ' . Table::name() . " WHERE partner_id = %d AND status IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL
			array_merge( array( absint( $partner_id ) ), $statuses )
		);

		return (float) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Eligible sales volume of a partner inside a period.
	 *
	 * @param int    $partner_id Partner user ID.
	 * @param string $period     Period key.
	 * @return float
	 */
	public static function period_volume( $partner_id, $period ) {
		global $wpdb;

		return (float) $wpdb->get_var( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT COALESCE(SUM(eligible),0) FROM ' . Table::name() . " WHERE partner_id = %d AND period = %s AND status <> 'cancelled'", // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $partner_id ),
				(string) $period
			)
		);
	}

	/**
	 * Partner IDs that have rows inside a period.
	 *
	 * @param string $period Period key.
	 * @return array
	 */
	public static function partners_in_period( $period ) {
		global $wpdb;

		return array_map(
			'intval',
			(array) $wpdb->get_col( // phpcs:ignore WordPress.DB
				$wpdb->prepare(
					'SELECT DISTINCT partner_id FROM ' . Table::name() . " WHERE period = %s AND status IN ('pending','payable')", // phpcs:ignore WordPress.DB.PreparedSQL
					(string) $period
				)
			)
		);
	}

	/**
	 * Recent rows of a partner.
	 *
	 * @param int   $partner_id Partner user ID.
	 * @param array $args       Optional filters: status, period, limit, offset.
	 * @return array
	 */
	public static function rows( $partner_id, array $args = array() ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status' => '',
				'period' => '',
				'limit'  => 20,
				'offset' => 0,
			)
		);

		$where  = array( 'partner_id = %d' );
		$params = array( absint( $partner_id ) );

		if ( $args['status'] && in_array( $args['status'], self::statuses(), true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}

		if ( $args['period'] ) {
			$where[]  = 'period = %s';
			$params[] = (string) $args['period'];
		}

		$params[] = max( 1, min( 100, (int) $args['limit'] ) );
		$params[] = max( 0, (int) $args['offset'] );

		$sql = 'SELECT * FROM ' . Table::name()
			. ' WHERE ' . implode( ' AND ', $where )
			. ' ORDER BY created_at DESC LIMIT %d OFFSET %d';

		return (array) $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB
	}
}