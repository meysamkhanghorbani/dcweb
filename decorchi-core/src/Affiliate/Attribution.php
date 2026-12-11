<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Attribution controller.
 *
 * Reads URL parameters on every page load, sets the cookie, provides a
 * coupon-code entry box on checkout, and writes the partner ID into the
 * order meta at placement so the engine can retrieve it later.
 */
class Attribution {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Read URL params every page load.
		add_action( 'init', array( __CLASS__, 'capture' ), 5 );

		// Add a "referral code" field to checkout.
		add_action(
			'woocommerce_after_order_notes',
			array( __CLASS__, 'checkout_field' )
		);

		// Validate the entered code.
		add_action(
			'woocommerce_checkout_process',
			array( __CLASS__, 'checkout_validate' )
		);

		// Write partner into the order.
		add_action(
			'woocommerce_checkout_create_order',
			array( __CLASS__, 'checkout_attach' ),
			10,
			2
		);

		// Also attach when an order is created programmatically.
		add_action(
			'woocommerce_new_order',
			array( __CLASS__, 'new_order_attach' )
		);

		// Admin override: partner field inside the edit order screen.
		add_action(
			'woocommerce_admin_order_data_after_order_details',
			array( __CLASS__, 'admin_field' )
		);

		add_action(
			'woocommerce_process_shop_order_meta',
			array( __CLASS__, 'admin_save' ),
			10,
			2
		);
	}

	/**
	 * Read referral params from the URL and set the cookie.
	 *
	 * @return void
	 */
	public static function capture() {
		if ( is_admin() ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$long  = isset( $_GET[ Referral::PARAM_LONG ] )
			? sanitize_text_field( wp_unslash( $_GET[ Referral::PARAM_LONG ] ) )
			: '';

		$short = isset( $_GET[ Referral::PARAM_SHORT ] )
			? sanitize_text_field( wp_unslash( $_GET[ Referral::PARAM_SHORT ] ) )
			: '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( '' !== $long ) {
			$partner = Referral::find_by_long( $long );

			if ( $partner && Referral::is_active_partner( $partner ) ) {
				Cookie::set( $partner, 'long' );
			}

			return;
		}

		if ( '' !== $short ) {
			$partner = Referral::find_by_short( $short );

			if ( $partner && Referral::is_active_partner( $partner ) ) {
				Cookie::set( $partner, 'short' );
			}
		}
	}

	/**
	 * Whether the referral code field is shown at checkout.
	 *
	 * @return bool
	 */
	private static function show_code_field() {
		return (bool) get_option( 'dccore_aff_show_code_field', 1 );
	}

	/**
	 * Referral code entry at checkout.
	 *
	 * @return void
	 */
	public static function checkout_field() {
		if ( ! self::show_code_field() ) {
			return;
		}

		if ( Cookie::has_attribution() ) {
			return;
		}

		echo '<div class="dcr-ref-field">';
		echo '<h3>' . esc_html__( 'Referral code (optional)', 'decorchi-core' ) . '</h3>';
		echo '<p class="form-row"><label for="dc_ref_input">' . esc_html__( 'If you have a partner referral code, enter it here:', 'decorchi-core' ) . '</label>';
		echo '<input type="text" id="dc_ref_input" name="dc_ref_input" class="input-text" placeholder="XXXXX" maxlength="20" autocomplete="off" dir="ltr">';
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Validate the entered referral code.
	 *
	 * @return void
	 */
	public static function checkout_validate() {
		$raw = isset( $_POST['dc_ref_input'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? sanitize_text_field( wp_unslash( $_POST['dc_ref_input'] ) )
			: '';

		if ( '' === $raw ) {
			return;
		}

		$partner = Referral::find_by_short( $raw );

		if ( ! $partner || ! Referral::is_active_partner( $partner ) ) {
			$partner = Referral::find_by_long( $raw );
		}

		if ( ! $partner ) {
			wc_add_notice(
				__( 'The referral code you entered is not valid. Leave the field empty if you do not have one.', 'decorchi-core' ),
				'error'
			);
		}
	}

	/**
	 * Attach the partner to the order at checkout.
	 *
	 * @param \WC_Order $order  Order.
	 * @param array     $data   Posted data.
	 * @return void
	 */
	public static function checkout_attach( $order, $data ) {
		unset( $data );

		// 1. Manual code takes priority over cookie.
		$raw = isset( $_POST['dc_ref_input'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? sanitize_text_field( wp_unslash( $_POST['dc_ref_input'] ) )
			: '';

		if ( '' !== $raw ) {
			$partner = Referral::find_by_short( $raw );

			if ( ! $partner || ! Referral::is_active_partner( $partner ) ) {
				$partner = Referral::find_by_long( $raw );
			}

			if ( $partner ) {
				self::write( $order, $partner, 'manual' );

				return;
			}
		}

		// 2. Cookie.
		$partner = Cookie::get();

		if ( $partner && Referral::is_active_partner( $partner ) ) {
			$raw_cookie = Cookie::raw();
			$via        = $raw_cookie && isset( $raw_cookie['via'] ) ? $raw_cookie['via'] : 'cookie';
			self::write( $order, $partner, $via );
		}
	}

	/**
	 * Attach from cookie when an order is created outside checkout.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	public static function new_order_attach( $order_id ) {
		$partner = Cookie::get();

		if ( ! $partner || ! Referral::is_active_partner( $partner ) ) {
			return;
		}

		$order = wc_get_order( $order_id );

		if ( ! $order || $order->get_meta( Engine::ORDER_PARTNER_META ) ) {
			return;
		}

		$raw_cookie = Cookie::raw();
		$via        = $raw_cookie && isset( $raw_cookie['via'] ) ? $raw_cookie['via'] : 'cookie';

		self::write( $order, $partner, $via );
	}

	/**
	 * Write partner attribution into an order.
	 *
	 * @param \WC_Order $order      Order.
	 * @param int       $partner_id Partner user ID.
	 * @param string    $via        Attribution source.
	 * @return void
	 */
	private static function write( $order, $partner_id, $via ) {
		$order->update_meta_data( Engine::ORDER_PARTNER_META, absint( $partner_id ) );
		$order->update_meta_data( '_dc_affiliate_via', sanitize_key( $via ) );
		$order->update_meta_data( '_dc_affiliate_ts', time() );
	}

	/**
	 * Admin override field on the edit order screen.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public static function admin_field( $order ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$partner_id   = absint( $order->get_meta( Engine::ORDER_PARTNER_META ) );
		$partner_name = $partner_id
			? get_the_author_meta( 'display_name', $partner_id )
			: '';

		wp_nonce_field( 'dc_affiliate_admin', 'dc_affiliate_nonce' );

		echo '<p class="form-field">';
		echo '<label for="dc_affiliate_partner">' . esc_html__( 'Affiliate partner', 'decorchi-core' ) . '</label>';
		echo '<input type="text" id="dc_affiliate_partner" name="dc_affiliate_partner" value="' . esc_attr( $partner_id ? $partner_id . ' — ' . $partner_name : '' ) . '" placeholder="' . esc_attr__( 'User ID or leave empty', 'decorchi-core' ) . '">';
		echo '</p>';
	}

	/**
	 * Save admin override.
	 *
	 * @param int   $post_id  Post ID.
	 * @param mixed $post     Post object.
	 * @return void
	 */
	public static function admin_save( $post_id, $post ) {
		unset( $post );

		if (
			! isset( $_POST['dc_affiliate_nonce'] ) ||
			! wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['dc_affiliate_nonce'] ) ),
				'dc_affiliate_admin'
			) ||
			! current_user_can( 'manage_woocommerce' )
		) {
			return;
		}

		$raw = isset( $_POST['dc_affiliate_partner'] )
			? sanitize_text_field( wp_unslash( $_POST['dc_affiliate_partner'] ) )
			: '';

		$order = wc_get_order( $post_id );

		if ( ! $order ) {
			return;
		}

		$uid = absint( $raw );

		if ( 0 === $uid ) {
			$order->delete_meta_data( Engine::ORDER_PARTNER_META );
			$order->delete_meta_data( '_dc_affiliate_via' );
			$order->save();

			return;
		}

		if ( ! Referral::is_active_partner( $uid ) ) {
			return;
		}

		self::write( $order, $uid, 'admin' );
		$order->save();
	}
}