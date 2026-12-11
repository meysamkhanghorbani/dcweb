<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI for payout requests.
 *
 * The post type is private, but WooCommerce managers can open a payout,
 * see partner details, bank notes, included rows and approve or reject.
 */
class PayoutAdmin {

	const ACTION = 'dc_payout_action';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . Payouts::CPT, array( __CLASS__, 'boxes' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );

		add_filter( 'manage_' . Payouts::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Payouts::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );

		add_filter( 'post_row_actions', array( __CLASS__, 'row_actions' ), 10, 2 );
	}

	/**
	 * Register metaboxes.
	 *
	 * @return void
	 */
	public static function boxes() {
		add_meta_box(
			'dc_payout_details',
			__( 'Payout details', 'decorchi-core' ),
			array( __CLASS__, 'details_box' ),
			Payouts::CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'dc_payout_actions',
			__( 'Payout actions', 'decorchi-core' ),
			array( __CLASS__, 'actions_box' ),
			Payouts::CPT,
			'side',
			'high'
		);
	}

	/**
	 * Details metabox.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public static function details_box( $post ) {
		$ctx = Payouts::context( $post );

		if ( ! $ctx ) {
			return;
		}

		echo '<table class="form-table"><tbody>';

		self::row( __( 'Partner', 'decorchi-core' ), $ctx['partner_name'] . ' #' . $ctx['partner_id'] );
		self::row( __( 'Amount', 'decorchi-core' ), wp_strip_all_tags( wc_price( $ctx['amount'] ) ) );
		self::row( __( 'Status', 'decorchi-core' ), $ctx['status_label'] );
		self::row( __( 'Requested at', 'decorchi-core' ), $ctx['date'] );

		if ( $ctx['paid_at'] ) {
			self::row( __( 'Paid at', 'decorchi-core' ), $ctx['paid_at'] );
		}

		if ( $ctx['bank'] ) {
			self::row( __( 'Bank / payout note', 'decorchi-core' ), nl2br( esc_html( $ctx['bank'] ) ), false );
		}

		if ( $ctx['note'] ) {
			self::row( __( 'Admin note', 'decorchi-core' ), nl2br( esc_html( $ctx['note'] ) ), false );
		}

		echo '</tbody></table>';

		self::ledger_rows( $post->ID );
	}

	/**
	 * Output one detail row.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param bool   $escape Whether to escape.
	 * @return void
	 */
	private static function row( $label, $value, $escape = true ) {
		echo '<tr><th>' . esc_html( $label ) . '</th><td>';

		if ( $escape ) {
			echo esc_html( $value );
		} else {
			echo $value; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</td></tr>';
	}

	/**
	 * Ledger rows included in this payout.
	 *
	 * @param int $payout_id Payout ID.
	 * @return void
	 */
	private static function ledger_rows( $payout_id ) {
		global $wpdb;

		$rows = (array) $wpdb->get_results( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				'SELECT * FROM ' . Table::name() . ' WHERE payout_id = %d ORDER BY created_at DESC', // phpcs:ignore WordPress.DB.PreparedSQL
				absint( $payout_id )
			)
		);

		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No commission rows are attached to this payout.', 'decorchi-core' ) . '</p>';

			return;
		}

		echo '<h3>' . esc_html__( 'Included commissions', 'decorchi-core' ) . '</h3>';
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Order', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Product', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Period', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Eligible', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Rate', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Amount', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'decorchi-core' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$order_link = get_edit_post_link( (int) $row->order_id, 'raw' );
			$order_text = '#' . (int) $row->order_id;
			$rate = (float) $row->base_rate + (float) $row->bonus_rate;

			echo '<tr>';
			echo '<td>';

			if ( $order_link ) {
				echo '<a href="' . esc_url( $order_link ) . '">' . esc_html( $order_text ) . '</a>';
			} else {
				echo esc_html( $order_text );
			}

			echo '</td>';
			echo '<td>' . esc_html( get_the_title( (int) $row->product_id ) ) . '</td>';
			echo '<td>' . esc_html( Period::label( $row->period ) ) . '</td>';
			echo '<td>' . wp_kses_post( wc_price( (float) $row->eligible ) ) . '</td>';
			echo '<td>' . esc_html( number_format_i18n( $rate, 2 ) ) . '%</td>';
			echo '<td>' . wp_kses_post( wc_price( (float) $row->amount ) ) . '</td>';
			echo '<td>' . esc_html( $row->status ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Actions metabox.
	 *
	 * @param \WP_Post $post Post.
	 * @return void
	 */
	public static function actions_box( $post ) {
		$ctx = Payouts::context( $post );

		if ( ! $ctx ) {
			return;
		}

		echo '<p><strong>' . esc_html__( 'Current status:', 'decorchi-core' ) . '</strong> ' . esc_html( $ctx['status_label'] ) . '</p>';

		if ( 'requested' !== $ctx['status'] ) {
			echo '<p>' . esc_html__( 'No action is available for this payout.', 'decorchi-core' ) . '</p>';

			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="payout" value="' . esc_attr( $post->ID ) . '">';
		wp_nonce_field( self::ACTION );

		echo '<p><label for="dc_payout_note"><strong>' . esc_html__( 'Admin note', 'decorchi-core' ) . '</strong></label>';
		echo '<textarea id="dc_payout_note" name="note" rows="4" style="width:100%"></textarea></p>';

		echo '<p>';
		echo '<button class="button button-primary" name="do" value="approve">' . esc_html__( 'Mark as paid', 'decorchi-core' ) . '</button> ';
		echo '<button class="button button-link-delete" name="do" value="reject" onclick="return confirm(\'' . esc_js( __( 'Reject this payout and release commissions back to payable?', 'decorchi-core' ) ) . '\')">' . esc_html__( 'Reject', 'decorchi-core' ) . '</button>';
		echo '</p>';

		echo '</form>';
	}

	/**
	 * Handle approve/reject action.
	 *
	 * @return void
	 */
	public static function handle() {
		if (
			! current_user_can( 'manage_woocommerce' ) ||
			! isset( $_POST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::ACTION )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-core' ) );
		}

		$payout_id = isset( $_POST['payout'] ) ? absint( $_POST['payout'] ) : 0;
		$do        = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$note      = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

		if ( 'approve' === $do ) {
			$result = Payouts::approve( $payout_id, $note );
		} elseif ( 'reject' === $do ) {
			$result = Payouts::reject( $payout_id, $note );
		} else {
			$result = new \WP_Error( 'dc_payout_action', __( 'Unknown payout action.', 'decorchi-core' ) );
		}

		$message = is_wp_error( $result )
			? $result->get_error_message()
			: __( 'Payout updated.', 'decorchi-core' );

		wp_safe_redirect(
			add_query_arg(
				array(
					'post'    => $payout_id,
					'action'  => 'edit',
					'message' => rawurlencode( $message ),
				),
				admin_url( 'post.php' )
			)
		);
		exit;
	}

	/**
	 * List table columns.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		return array(
			'cb'       => $columns['cb'],
			'title'    => __( 'Payout', 'decorchi-core' ),
			'partner'  => __( 'Partner', 'decorchi-core' ),
			'amount'   => __( 'Amount', 'decorchi-core' ),
			'status'   => __( 'Status', 'decorchi-core' ),
			'paid_at'  => __( 'Paid at', 'decorchi-core' ),
			'date'     => $columns['date'],
		);
	}

	/**
	 * List table column content.
	 *
	 * @param string $column Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function column( $column, $post_id ) {
		$ctx = Payouts::context( $post_id );

		if ( ! $ctx ) {
			return;
		}

		if ( 'partner' === $column ) {
			echo esc_html( $ctx['partner_name'] . ' #' . $ctx['partner_id'] );
		} elseif ( 'amount' === $column ) {
			echo wp_kses_post( wc_price( $ctx['amount'] ) );
		} elseif ( 'status' === $column ) {
			echo esc_html( $ctx['status_label'] );
		} elseif ( 'paid_at' === $column ) {
			echo esc_html( $ctx['paid_at'] ? $ctx['paid_at'] : '—' );
		}
	}

	/**
	 * Remove confusing quick actions.
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public static function row_actions( $actions, $post ) {
		if ( Payouts::CPT !== $post->post_type ) {
			return $actions;
		}

		unset( $actions['inline hide-if-no-js'] );

		return $actions;
	}
}