<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Affiliate payout requests.
 *
 * Payout requests are stored as a private CPT, while the commission
 * amounts stay in the dc_commissions ledger table. Creating a payout
 * locks all current payable rows for the partner by moving them to
 * "requested" and setting payout_id. Approving the payout marks those
 * rows as paid. Rejecting releases them back to payable.
 */
class Payouts {

	const CPT = 'dc_payout';

	const META_PARTNER = '_dc_payout_partner';
	const META_AMOUNT  = '_dc_payout_amount';
	const META_STATUS  = '_dc_payout_status';
	const META_NOTE    = '_dc_payout_note';
	const META_BANK    = '_dc_payout_bank';
	const META_ROWS    = '_dc_payout_rows';
	const META_PAID_AT = '_dc_payout_paid_at';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the payout post type.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Affiliate payouts', 'decorchi-core' ),
					'singular_name' => __( 'Affiliate payout', 'decorchi-core' ),
					'menu_name'     => __( 'Payouts', 'decorchi-core' ),
					'edit_item'     => __( 'Edit payout', 'decorchi-core' ),
					'all_items'     => __( 'Payouts', 'decorchi-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => class_exists( '\Decorchi\Core\Plugin' ) ? 'decorchi' : true,
				'menu_icon'       => 'dashicons-money-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'shop_order',
				'map_meta_cap'    => true,
				'capabilities'    => array(
					'create_posts' => 'do_not_allow',
				),
			)
		);
	}

	/**
	 * Valid payout statuses.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'requested' => __( 'Requested', 'decorchi-core' ),
			'paid'      => __( 'Paid', 'decorchi-core' ),
			'rejected'  => __( 'Rejected', 'decorchi-core' ),
		);
	}

	/**
	 * Get all payable ledger rows for a partner.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return array
	 */
	public static function payable_rows( $partner_id ) {
		global $wpdb;

		return (array) $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT * FROM ' . Table::name() . " WHERE partner_id = %d AND status = 'payable' ORDER BY available_at ASC", // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $partner_id )
			)
		);
	}

	/**
	 * Payable total for a partner.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return float
	 */
	public static function payable_total( $partner_id ) {
		return Ledger::total( absint( $partner_id ), 'payable' );
	}

	/**
	 * Whether a partner has an open requested payout.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return int Payout ID or 0.
	 */
	public static function open_request_id( $partner_id ) {
		$posts = get_posts(
			array(
				'post_type'     => self::CPT,
				'post_status'   => 'publish',
				'numberposts'   => 1,
				'fields'        => 'ids',
				'no_found_rows' => true,
				'meta_query'    => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'key'   => self::META_PARTNER,
						'value' => absint( $partner_id ),
					),
					array(
						'key'   => self::META_STATUS,
						'value' => 'requested',
					),
				),
			)
		);

		return $posts ? (int) $posts[0] : 0;
	}

	/**
	 * Create a payout request for all payable rows of a partner.
	 *
	 * @param int    $partner_id Partner user ID.
	 * @param string $bank_note  Bank/card/sheba details or note from partner.
	 * @return int|\WP_Error Payout ID.
	 */
	public static function create_request( $partner_id, $bank_note = '' ) {
		global $wpdb;

		$partner_id = absint( $partner_id );

		if ( ! $partner_id ) {
			return new \WP_Error(
				'dc_payout_partner',
				__( 'Partner is missing.', 'decorchi-core' )
			);
		}

		if ( ! Referral::is_active_partner( $partner_id ) ) {
			return new \WP_Error(
				'dc_payout_not_partner',
				__( 'This user is not an approved partner.', 'decorchi-core' )
			);
		}

		$open = self::open_request_id( $partner_id );

		if ( $open ) {
			return new \WP_Error(
				'dc_payout_open',
				__( 'You already have a payout request under review.', 'decorchi-core' ),
				array( 'payout_id' => $open )
			);
		}

		$rows = self::payable_rows( $partner_id );

		if ( ! $rows ) {
			return new \WP_Error(
				'dc_payout_empty',
				__( 'There is no payable commission yet.', 'decorchi-core' )
			);
		}

		$amount = 0.0;
		$ids    = array();

		foreach ( $rows as $row ) {
			$amount += (float) $row->amount;
			$ids[]   = (int) $row->id;
		}

		$minimum = (float) Config::get( 'min_payout', 0 );

		if ( $amount < $minimum ) {
			return new \WP_Error(
				'dc_payout_minimum',
				sprintf(
					/* translators: 1: current amount, 2: minimum amount */
					__( 'Payable amount %1$s is below the minimum payout %2$s.', 'decorchi-core' ),
					wp_strip_all_tags( wc_price( $amount ) ),
					wp_strip_all_tags( wc_price( $minimum ) )
				)
			);
		}

		$title = sprintf(
			/* translators: 1: partner name, 2: date */
			__( 'Payout request — %1$s — %2$s', 'decorchi-core' ),
			get_the_author_meta( 'display_name', $partner_id ),
			wp_date( 'Y-m-d H:i' )
		);

		$payout_id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $payout_id ) || ! $payout_id ) {
			return is_wp_error( $payout_id )
				? $payout_id
				: new \WP_Error( 'dc_payout_create', __( 'Could not create payout request.', 'decorchi-core' ) );
		}

		$bank_note = mb_substr(
			sanitize_textarea_field( (string) $bank_note ),
			0,
			1000
		);

		update_post_meta( $payout_id, self::META_PARTNER, $partner_id );
		update_post_meta( $payout_id, self::META_AMOUNT, $amount );
		update_post_meta( $payout_id, self::META_STATUS, 'requested' );
		update_post_meta( $payout_id, self::META_BANK, $bank_note );
		update_post_meta( $payout_id, self::META_ROWS, $ids );

		// Lock the selected payable rows into this payout request.
		$placeholders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );

		$params = array_merge(
			array( absint( $payout_id ), absint( $partner_id ) ),
			$ids
		);

		$updated = $wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . Table::name() . " SET status = 'requested', payout_id = %d WHERE partner_id = %d AND status = 'payable' AND id IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL
				$params
			)
		);

		if ( ! $updated ) {
			wp_delete_post( $payout_id, true );

			return new \WP_Error(
				'dc_payout_lock',
				__( 'Could not lock payable commission rows. Please try again.', 'decorchi-core' )
			);
		}

		do_action( 'dccore_payout_requested', $payout_id, $partner_id, $amount );

		return (int) $payout_id;
	}

	/**
	 * Approve and mark a payout as paid.
	 *
	 * @param int    $payout_id Payout ID.
	 * @param string $note      Admin note.
	 * @return bool|\WP_Error
	 */
	public static function approve( $payout_id, $note = '' ) {
		global $wpdb;

		$payout_id = absint( $payout_id );

		if ( self::CPT !== get_post_type( $payout_id ) ) {
			return new \WP_Error(
				'dc_payout_missing',
				__( 'Payout request was not found.', 'decorchi-core' )
			);
		}

		$status = get_post_meta( $payout_id, self::META_STATUS, true );

		if ( 'requested' !== $status ) {
			return new \WP_Error(
				'dc_payout_status',
				__( 'Only requested payouts can be approved.', 'decorchi-core' )
			);
		}

		$now = current_time( 'mysql' );

		$wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . Table::name() . " SET status = 'paid', paid_at = %s WHERE payout_id = %d AND status = 'requested'", // phpcs:ignore WordPress.DB.PreparedSQL
				$now,
				$payout_id
			)
		);

		update_post_meta( $payout_id, self::META_STATUS, 'paid' );
		update_post_meta( $payout_id, self::META_PAID_AT, $now );

		if ( '' !== trim( (string) $note ) ) {
			update_post_meta(
				$payout_id,
				self::META_NOTE,
				mb_substr( sanitize_textarea_field( (string) $note ), 0, 1000 )
			);
		}

		do_action(
			'dccore_payout_paid',
			$payout_id,
			absint( get_post_meta( $payout_id, self::META_PARTNER, true ) ),
			(float) get_post_meta( $payout_id, self::META_AMOUNT, true )
		);

		return true;
	}

	/**
	 * Reject a payout and release its commission rows back to payable.
	 *
	 * @param int    $payout_id Payout ID.
	 * @param string $note      Admin note.
	 * @return bool|\WP_Error
	 */
	public static function reject( $payout_id, $note = '' ) {
		global $wpdb;

		$payout_id = absint( $payout_id );

		if ( self::CPT !== get_post_type( $payout_id ) ) {
			return new \WP_Error(
				'dc_payout_missing',
				__( 'Payout request was not found.', 'decorchi-core' )
			);
		}

		$status = get_post_meta( $payout_id, self::META_STATUS, true );

		if ( 'requested' !== $status ) {
			return new \WP_Error(
				'dc_payout_status',
				__( 'Only requested payouts can be rejected.', 'decorchi-core' )
			);
		}

		$wpdb->query( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'UPDATE ' . Table::name() . " SET status = 'payable', payout_id = 0 WHERE payout_id = %d AND status = 'requested'", // phpcs:ignore WordPress.DB.PreparedSQL
				$payout_id
			)
		);

		update_post_meta( $payout_id, self::META_STATUS, 'rejected' );

		if ( '' !== trim( (string) $note ) ) {
			update_post_meta(
				$payout_id,
				self::META_NOTE,
				mb_substr( sanitize_textarea_field( (string) $note ), 0, 1000 )
			);
		}

		do_action(
			'dccore_payout_rejected',
			$payout_id,
			absint( get_post_meta( $payout_id, self::META_PARTNER, true ) ),
			(float) get_post_meta( $payout_id, self::META_AMOUNT, true )
		);

		return true;
	}

	/**
	 * Payout requests of a partner.
	 *
	 * @param int $partner_id Partner user ID.
	 * @param int $limit      Limit.
	 * @return array
	 */
	public static function partner_payouts( $partner_id, $limit = 20 ) {
		return get_posts(
			array(
				'post_type'     => self::CPT,
				'post_status'   => 'publish',
				'numberposts'   => max( 1, min( 100, (int) $limit ) ),
				'orderby'       => 'date',
				'order'         => 'DESC',
				'no_found_rows' => true,
				'meta_key'      => self::META_PARTNER, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'    => absint( $partner_id ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/**
	 * Compact payout data for display.
	 *
	 * @param int|\WP_Post $payout Payout.
	 * @return array|null
	 */
	public static function context( $payout ) {
		$payout = is_object( $payout ) ? $payout : get_post( absint( $payout ) );

		if ( ! $payout || self::CPT !== $payout->post_type ) {
			return null;
		}

		$partner_id = absint( get_post_meta( $payout->ID, self::META_PARTNER, true ) );
		$status     = get_post_meta( $payout->ID, self::META_STATUS, true );
		$statuses   = self::statuses();

		return array(
			'id'           => (int) $payout->ID,
			'title'        => get_the_title( $payout ),
			'partner_id'   => $partner_id,
			'partner_name' => $partner_id ? get_the_author_meta( 'display_name', $partner_id ) : '',
			'amount'       => (float) get_post_meta( $payout->ID, self::META_AMOUNT, true ),
			'status'       => $status,
			'status_label' => isset( $statuses[ $status ] ) ? $statuses[ $status ] : $status,
			'bank'         => (string) get_post_meta( $payout->ID, self::META_BANK, true ),
			'note'         => (string) get_post_meta( $payout->ID, self::META_NOTE, true ),
			'paid_at'      => (string) get_post_meta( $payout->ID, self::META_PAID_AT, true ),
			'date'         => get_the_date( '', $payout ),
		);
	}
}