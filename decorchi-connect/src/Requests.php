<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Order / quote requests: shortcode form, REST submit, admin list with status and notes. */
class Requests {

	const CPT = 'dc_request';

	public static function types() {
		return array( 'wholesale' => __( 'Wholesale quote', 'decorchi-connect' ), 'custom' => __( 'Custom order (logo)', 'decorchi-connect' ), 'sample' => __( 'Sample', 'decorchi-connect' ), 'support' => __( 'Support', 'decorchi-connect' ), 'other' => __( 'Other', 'decorchi-connect' ) );
	}

	public static function statuses() {
		return array( 'new' => __( 'New', 'decorchi-connect' ), 'contacted' => __( 'Contacted', 'decorchi-connect' ), 'quoted' => __( 'Quoted', 'decorchi-connect' ), 'won' => __( 'Won', 'decorchi-connect' ), 'lost' => __( 'Lost', 'decorchi-connect' ) );
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'decorchi_request', array( __CLASS__, 'shortcode' ) );
		add_action( 'add_meta_boxes_' . self::CPT, function () { add_meta_box( 'dcc_req', __( 'Request', 'decorchi-connect' ), array( __CLASS__, 'box' ), null, 'normal', 'high' ); } );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'decorchi_single_actions', array( __CLASS__, 'product_button' ), 20 );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array( 'name' => __( 'Requests', 'decorchi-connect' ), 'singular_name' => __( 'Request', 'decorchi-connect' ), 'edit_item' => __( 'Edit request', 'decorchi-connect' ), 'all_items' => __( 'Requests', 'decorchi-connect' ), 'menu_name' => __( 'Requests', 'decorchi-connect' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => class_exists( '\Decorchi\Core\Plugin' ) ? 'decorchi' : true,
				'menu_icon'       => 'dashicons-email-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}

	public static function product_button() {
		$page = (int) Settings::get( 'request_page' );
		global $product;
		if ( $page && $product ) {
			printf( '<a class="dc-btn dc-btn--ghost" href="%s">%s</a>', esc_url( add_query_arg( 'product', $product->get_id(), get_permalink( $page ) ) ), esc_html__( 'Request a quote', 'decorchi-connect' ) );
		}
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'type' => 'wholesale' ), $atts, 'decorchi_request' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pid  = isset( $_GET['product'] ) ? absint( $_GET['product'] ) : 0;
		$p    = $pid ? wc_get_product( $pid ) : false;
		wp_enqueue_script( 'dcc-request', DCC_URL . 'assets/request.js', array(), DCC_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_enqueue_style( 'dcc-request', DCC_URL . 'assets/request.css', array(), DCC_VERSION );
		ob_start();
		echo '<form class="dcr-form" data-endpoint="' . esc_url( rest_url( 'decorchi-connect/v1/request' ) ) . '" novalidate>';
		echo '<input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'dcc_request' ) ) . '"><input type="hidden" name="product" value="' . esc_attr( $p ? $p->get_id() : 0 ) . '">';
		echo '<div class="dcr-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';
		if ( $p ) {
			echo '<p class="dcr-product">' . esc_html__( 'Product:', 'decorchi-connect' ) . ' <b>' . esc_html( $p->get_name() ) . '</b></p>';
		}
		echo '<p><label for="dcr-type">' . esc_html__( 'Request type', 'decorchi-connect' ) . '</label><select id="dcr-type" name="type">';
		foreach ( self::types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $atts['type'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></p>';
		printf( '<p><label for="dcr-name">%s *</label><input id="dcr-name" name="name" type="text" required maxlength="80" autocomplete="name"></p>', esc_html__( 'Name or company', 'decorchi-connect' ) );
		printf( '<p><label for="dcr-phone">%s *</label><input id="dcr-phone" name="phone" type="tel" dir="ltr" required maxlength="20" autocomplete="tel"></p>', esc_html__( 'Mobile number', 'decorchi-connect' ) );
		printf( '<p><label for="dcr-email">%s</label><input id="dcr-email" name="email" type="email" dir="ltr" maxlength="100" autocomplete="email"></p>', esc_html__( 'Email (optional)', 'decorchi-connect' ) );
		printf( '<p><label for="dcr-qty">%s</label><input id="dcr-qty" name="quantity" type="text" maxlength="60"></p>', esc_html__( 'Quantity or budget', 'decorchi-connect' ) );
		printf( '<p><label for="dcr-msg">%s *</label><textarea id="dcr-msg" name="message" rows="4" required maxlength="1500"></textarea></p>', esc_html__( 'Details (sizes, colors, logo, deadline)', 'decorchi-connect' ) );
		echo '<p><button class="button alt" type="submit">' . esc_html__( 'Send request', 'decorchi-connect' ) . '</button></p><div class="dcr-msg" role="status" aria-live="polite"></div></form>';
		return ob_get_clean();
	}

	private static function rate_limited() {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'x';
		$key = 'dcc_rq_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			return true;
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );
		return false;
	}

	public static function submit( \WP_REST_Request $req ) {
		$p = $req->get_json_params();
		$p = is_array( $p ) ? $p : array();
		$g = function ( $k ) use ( $p ) { return isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) ? (string) $p[ $k ] : ''; };
		if ( '' !== $g( 'website' ) ) {
			return rest_ensure_response( array( 'ok' => true, 'message' => __( 'Thank you.', 'decorchi-connect' ) ) );
		}
		if ( ! wp_verify_nonce( $g( 'nonce' ), 'dcc_request' ) ) {
			return new \WP_Error( 'dcc_nonce', __( 'The page expired. Reload it and send again.', 'decorchi-connect' ), array( 'status' => 403 ) );
		}
		if ( self::rate_limited() ) {
			return new \WP_Error( 'dcc_rate', __( 'Too many requests. Please try again in a few minutes.', 'decorchi-connect' ), array( 'status' => 429 ) );
		}
		$name  = mb_substr( sanitize_text_field( $g( 'name' ) ), 0, 80 );
		$phone = preg_replace( '/[^0-9+]/', '', strtr( $g( 'phone' ), array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9' ) ) );
		$msg   = mb_substr( sanitize_textarea_field( $g( 'message' ) ), 0, 1500 );
		if ( '' === $name || strlen( $phone ) < 10 || strlen( $phone ) > 15 || mb_strlen( $msg ) < 5 ) {
			return new \WP_Error( 'dcc_invalid', __( 'Please fill in name, a valid mobile number and the details.', 'decorchi-connect' ), array( 'status' => 400 ) );
		}
		$type = in_array( $g( 'type' ), array_keys( self::types() ), true ) ? $g( 'type' ) : 'other';
		$id   = wp_insert_post( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'post_title' => $name . ' — ' . $phone ) );
		if ( is_wp_error( $id ) || ! $id ) {
			return new \WP_Error( 'dcc_fail', __( 'Could not save your request. Please try again.', 'decorchi-connect' ), array( 'status' => 500 ) );
		}
		update_post_meta( $id, '_dcc_name', $name );
		update_post_meta( $id, '_dcc_phone', $phone );
		update_post_meta( $id, '_dcc_email', sanitize_email( $g( 'email' ) ) );
		update_post_meta( $id, '_dcc_type', $type );
		update_post_meta( $id, '_dcc_product', absint( $g( 'product' ) ) );
		update_post_meta( $id, '_dcc_qty', mb_substr( sanitize_text_field( $g( 'quantity' ) ), 0, 60 ) );
		update_post_meta( $id, '_dcc_msg', $msg );
		update_post_meta( $id, '_dcc_status', 'new' );
		if ( is_user_logged_in() ) {
			update_post_meta( $id, '_dcc_user', get_current_user_id() );
		}
		if ( Settings::get( 'request_email' ) ) {
			wp_mail( get_option( 'admin_email' ), __( 'New request', 'decorchi-connect' ) . ': ' . $name, $name . "\n" . $phone . "\n\n" . $msg . "\n\n" . get_edit_post_link( $id, 'raw' ) );
		}
		do_action( 'dcc_request_created', $id );
		return rest_ensure_response( array( 'ok' => true, 'message' => __( 'Your request was received. We will contact you soon.', 'decorchi-connect' ) ) );
	}

	public static function context( $id ) {
		$types = self::types();
		$pid   = (int) get_post_meta( $id, '_dcc_product', true );
		$t     = get_post_meta( $id, '_dcc_type', true );
		return array(
			'name'     => get_post_meta( $id, '_dcc_name', true ),
			'phone'    => get_post_meta( $id, '_dcc_phone', true ),
			'email'    => get_post_meta( $id, '_dcc_email', true ),
			'type'     => isset( $types[ $t ] ) ? $types[ $t ] : $t,
			'product'  => $pid ? get_the_title( $pid ) : '-',
			'quantity' => get_post_meta( $id, '_dcc_qty', true ),
			'message'  => get_post_meta( $id, '_dcc_msg', true ),
			'url'      => get_edit_post_link( $id, 'raw' ),
		);
	}

	public static function box( $post ) {
		wp_nonce_field( 'dcc_req', 'dcc_req_nonce' );
		$c  = self::context( $post->ID );
		$st = get_post_meta( $post->ID, '_dcc_status', true );
		echo '<table class="form-table"><tbody>';
		foreach ( array( __( 'Name', 'decorchi-connect' ) => $c['name'], __( 'Phone', 'decorchi-connect' ) => $c['phone'], __( 'Email', 'decorchi-connect' ) => $c['email'], __( 'Type', 'decorchi-connect' ) => $c['type'], __( 'Product', 'decorchi-connect' ) => $c['product'], __( 'Quantity', 'decorchi-connect' ) => $c['quantity'], __( 'Details', 'decorchi-connect' ) => $c['message'] ) as $l => $v ) {
			echo '<tr><th>' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}
		echo '<tr><th>' . esc_html__( 'Status', 'decorchi-connect' ) . '</th><td><select name="dcc_status">';
		foreach ( self::statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr><tr><th>' . esc_html__( 'Internal note', 'decorchi-connect' ) . '</th><td><textarea name="dcc_note" rows="3" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_dcc_note', true ) ) . '</textarea></td></tr></tbody></table>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dcc_req_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcc_req_nonce'] ) ), 'dcc_req' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$st = isset( $_POST['dcc_status'] ) ? sanitize_key( wp_unslash( $_POST['dcc_status'] ) ) : 'new';
		update_post_meta( $post_id, '_dcc_status', isset( self::statuses()[ $st ] ) ? $st : 'new' );
		update_post_meta( $post_id, '_dcc_note', isset( $_POST['dcc_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dcc_note'] ) ) : '' );
	}

	public static function columns( $c ) {
		return array( 'cb' => $c['cb'], 'title' => __( 'Request', 'decorchi-connect' ), 'dcc_type' => __( 'Type', 'decorchi-connect' ), 'dcc_product' => __( 'Product', 'decorchi-connect' ), 'dcc_status' => __( 'Status', 'decorchi-connect' ), 'date' => $c['date'] );
	}

	public static function column( $col, $id ) {
		$c = self::context( $id );
		if ( 'dcc_type' === $col ) {
			echo esc_html( $c['type'] );
		} elseif ( 'dcc_product' === $col ) {
			echo esc_html( $c['product'] );
		} elseif ( 'dcc_status' === $col ) {
			$s = self::statuses();
			$v = get_post_meta( $id, '_dcc_status', true );
			echo esc_html( isset( $s[ $v ] ) ? $s[ $v ] : $v );
		}
	}
}
