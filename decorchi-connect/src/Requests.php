<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Order / quote requests: shortcode form, REST submit, admin list with
 * status and notes. Supports prefill from the Decorchi Sketch Studio
 * (dc_product, dc_engrave, dc_tone).
 */
class Requests {

	const CPT = 'dc_request';

	/**
	 * Maximum engraving text length.
	 */
	const ENGRAVE_MAX = 40;

	public static function types() {
		return array(
			'wholesale' => __( 'Wholesale quote', 'decorchi-connect' ),
			'custom'    => __( 'Custom order (logo)', 'decorchi-connect' ),
			'sample'    => __( 'Sample', 'decorchi-connect' ),
			'support'   => __( 'Support', 'decorchi-connect' ),
			'other'     => __( 'Other', 'decorchi-connect' ),
		);
	}

	public static function statuses() {
		return array(
			'new'       => __( 'New', 'decorchi-connect' ),
			'contacted' => __( 'Contacted', 'decorchi-connect' ),
			'quoted'    => __( 'Quoted', 'decorchi-connect' ),
			'won'       => __( 'Won', 'decorchi-connect' ),
			'lost'      => __( 'Lost', 'decorchi-connect' ),
		);
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_shortcode( 'decorchi_request', array( __CLASS__, 'shortcode' ) );
		add_action(
			'add_meta_boxes_' . self::CPT,
			function () {
				add_meta_box(
					'dcc_req',
					__( 'Request', 'decorchi-connect' ),
					array( __CLASS__, 'box' ),
					null,
					'normal',
					'high'
				);
			}
		);
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_action( 'decorchi_single_actions', array( __CLASS__, 'product_button' ), 20 );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Requests', 'decorchi-connect' ),
					'singular_name' => __( 'Request', 'decorchi-connect' ),
					'edit_item'     => __( 'Edit request', 'decorchi-connect' ),
					'all_items'     => __( 'Requests', 'decorchi-connect' ),
					'menu_name'     => __( 'Requests', 'decorchi-connect' ),
				),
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

		if ( $page && $product instanceof \WC_Product ) {
			printf(
				'<a class="dc-btn dc-btn--ghost" href="%s">%s</a>',
				esc_url(
					add_query_arg(
						'product',
						$product->get_id(),
						get_permalink( $page )
					)
				),
				esc_html__( 'Request a quote', 'decorchi-connect' )
			);
		}
	}

	/**
	 * Accept only existing, published WooCommerce products.
	 *
	 * @param mixed $product_id Raw product ID.
	 * @return int
	 */
	private static function valid_product_id( $product_id ) {
		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return 0;
		}

		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : false;

		if ( ! $product instanceof \WC_Product ) {
			return 0;
		}

		if ( 'publish' !== get_post_status( $product_id ) ) {
			return 0;
		}

		return $product_id;
	}

	/**
	 * Sanitize engraving text from the sketch studio or the form.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function clean_engrave( $value ) {
		$value = is_scalar( $value ) ? (string) $value : '';

		return mb_substr(
			trim( sanitize_text_field( wp_unslash( $value ) ) ),
			0,
			self::ENGRAVE_MAX
		);
	}

	/**
	 * Sanitize a hex tone color. Returns '' when invalid.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function clean_tone( $value ) {
		$value = is_scalar( $value ) ? trim( (string) wp_unslash( $value ) ) : '';
		$color = sanitize_hex_color( $value );

		return $color ? $color : '';
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'type' => 'wholesale',
			),
			$atts,
			'decorchi_request'
		);

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$raw_pid = 0;

		if ( isset( $_GET['product'] ) ) {
			$raw_pid = wp_unslash( $_GET['product'] );
		} elseif ( isset( $_GET['dc_product'] ) ) {
			$raw_pid = wp_unslash( $_GET['dc_product'] );
		}

		$dc_engrave = isset( $_GET['dc_engrave'] ) ? self::clean_engrave( $_GET['dc_engrave'] ) : '';
		$dc_tone    = isset( $_GET['dc_tone'] ) ? self::clean_tone( $_GET['dc_tone'] ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$pid = self::valid_product_id( $raw_pid );
		$p   = $pid ? wc_get_product( $pid ) : false;

		$type_selected = $atts['type'];

		if ( '' !== $dc_engrave || '' !== $dc_tone ) {
			$type_selected = 'custom';
		}

		$dc_prefill = '';

		if ( '' !== $dc_engrave ) {
			$dc_prefill .= __( 'متن حکاکی: ', 'decorchi-connect' ) . $dc_engrave . "\n";
		}

		if ( '' !== $dc_tone ) {
			$dc_prefill .= __( 'رنگ انتخابی: ', 'decorchi-connect' ) . $dc_tone . "\n";
		}

		wp_enqueue_script(
			'dcc-request',
			DCC_URL . 'assets/request.js',
			array(),
			DCC_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_enqueue_style(
			'dcc-request',
			DCC_URL . 'assets/request.css',
			array(),
			DCC_VERSION
		);

		ob_start();

		echo '<form class="dcr-form" data-endpoint="' . esc_url( rest_url( 'decorchi-connect/v1/request' ) ) . '" novalidate>';
		echo '<input type="hidden" name="nonce" value="' . esc_attr( wp_create_nonce( 'dcc_request' ) ) . '">';
		echo '<input type="hidden" name="product" value="' . esc_attr( $p ? $p->get_id() : 0 ) . '">';
		echo '<input type="hidden" name="engrave" value="' . esc_attr( $dc_engrave ) . '">';
		echo '<input type="hidden" name="tone" value="' . esc_attr( $dc_tone ) . '">';
		echo '<div class="dcr-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>';

		if ( $p ) {
			echo '<p class="dcr-product">' . esc_html__( 'Product:', 'decorchi-connect' ) . ' <b>' . esc_html( $p->get_name() ) . '</b></p>';
		}

		if ( '' !== $dc_engrave || '' !== $dc_tone ) {
			echo '<p class="dcr-design">';

			if ( '' !== $dc_engrave ) {
				echo esc_html__( 'متن حکاکی:', 'decorchi-connect' ) . ' <b>' . esc_html( $dc_engrave ) . '</b> ';
			}

			if ( '' !== $dc_tone ) {
				echo '<span class="dcr-tone" style="display:inline-block;width:14px;height:14px;border-radius:50%;vertical-align:middle;border:1px solid rgba(0,0,0,.2);background:' . esc_attr( $dc_tone ) . '"></span>';
			}

			echo '</p>';
		}

		echo '<p><label for="dcr-type">' . esc_html__( 'Request type', 'decorchi-connect' ) . '</label><select id="dcr-type" name="type">';

		foreach ( self::types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $type_selected, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}

		echo '</select></p>';

		printf(
			'<p><label for="dcr-name">%s *</label><input id="dcr-name" name="name" type="text" required maxlength="80" autocomplete="name"></p>',
			esc_html__( 'Name or company', 'decorchi-connect' )
		);

		printf(
			'<p><label for="dcr-phone">%s *</label><input id="dcr-phone" name="phone" type="tel" dir="ltr" required maxlength="20" autocomplete="tel"></p>',
			esc_html__( 'Mobile number', 'decorchi-connect' )
		);

		printf(
			'<p><label for="dcr-email">%s</label><input id="dcr-email" name="email" type="email" dir="ltr" maxlength="100" autocomplete="email"></p>',
			esc_html__( 'Email (optional)', 'decorchi-connect' )
		);

		printf(
			'<p><label for="dcr-qty">%s</label><input id="dcr-qty" name="quantity" type="text" maxlength="60"></p>',
			esc_html__( 'Quantity or budget', 'decorchi-connect' )
		);

		printf(
			'<p><label for="dcr-msg">%1$s *</label><textarea id="dcr-msg" name="message" rows="4" required maxlength="1500">%2$s</textarea></p>',
			esc_html__( 'Details (sizes, colors, logo, deadline)', 'decorchi-connect' ),
			esc_textarea( $dc_prefill )
		);

		echo '<p><button class="button alt" type="submit">' . esc_html__( 'Send request', 'decorchi-connect' ) . '</button></p>';
		echo '<div class="dcr-msg" role="status" aria-live="polite"></div>';
		echo '</form>';

		return ob_get_clean();
	}

	private static function client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
	}

	private static function normalize_digits( $value ) {
		return strtr(
			(string) $value,
			array(
				'۰' => '0',
				'۱' => '1',
				'۲' => '2',
				'۳' => '3',
				'۴' => '4',
				'۵' => '5',
				'۶' => '6',
				'۷' => '7',
				'۸' => '8',
				'۹' => '9',
				'٠' => '0',
				'١' => '1',
				'٢' => '2',
				'٣' => '3',
				'٤' => '4',
				'٥' => '5',
				'٦' => '6',
				'٧' => '7',
				'٨' => '8',
				'٩' => '9',
			)
		);
	}

	private static function rate_limited( $scope, $limit = 5, $window = 600 ) {
		$scope = sanitize_key( (string) $scope );

		$agent = isset( $_SERVER['HTTP_USER_AGENT'] )
			? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 180 )
			: '';

		$user_part = is_user_logged_in()
			? 'u' . get_current_user_id()
			: 'g';

		$key = 'dcc_rq_' . md5(
			$scope . '|' . self::client_ip() . '|' . $user_part . '|' . $agent
		);

		$count = (int) get_transient( $key );

		if ( $count >= $limit ) {
			return true;
		}

		set_transient( $key, $count + 1, $window );

		return false;
	}

	private static function phone_rate_limited( $phone ) {
		$key   = 'dcc_rq_phone_' . md5( $phone );
		$count = (int) get_transient( $key );

		if ( $count >= 3 ) {
			return true;
		}

		set_transient( $key, $count + 1, 15 * MINUTE_IN_SECONDS );

		return false;
	}

	public static function submit( \WP_REST_Request $req ) {
		$p = $req->get_json_params();

		if ( ! is_array( $p ) ) {
			$p = $req->get_body_params();
		}

		$p = is_array( $p ) ? $p : array();

		$g = function ( $k ) use ( $p ) {
			return isset( $p[ $k ] ) && is_scalar( $p[ $k ] ) ? (string) $p[ $k ] : '';
		};

		if ( '' !== $g( 'website' ) ) {
			return rest_ensure_response(
				array(
					'ok'      => true,
					'message' => __( 'Thank you.', 'decorchi-connect' ),
				)
			);
		}

		if ( ! wp_verify_nonce( $g( 'nonce' ), 'dcc_request' ) ) {
			return new \WP_Error(
				'dcc_nonce',
				__( 'The page expired. Reload it and send again.', 'decorchi-connect' ),
				array( 'status' => 403 )
			);
		}

		if ( self::rate_limited( 'form', 5, 10 * MINUTE_IN_SECONDS ) ) {
			return new \WP_Error(
				'dcc_rate',
				__( 'Too many requests. Please try again in a few minutes.', 'decorchi-connect' ),
				array( 'status' => 429 )
			);
		}

		$name = mb_substr(
			sanitize_text_field( $g( 'name' ) ),
			0,
			80
		);

		$phone = preg_replace(
			'/[^0-9+]/',
			'',
			self::normalize_digits( $g( 'phone' ) )
		);

		$msg = mb_substr(
			sanitize_textarea_field( $g( 'message' ) ),
			0,
			1500
		);

		$email_raw = trim( $g( 'email' ) );
		$email     = '' === $email_raw ? '' : sanitize_email( $email_raw );

		if (
			'' === $name ||
			strlen( $phone ) < 10 ||
			strlen( $phone ) > 15 ||
			mb_strlen( $msg ) < 5
		) {
			return new \WP_Error(
				'dcc_invalid',
				__( 'Please fill in name, a valid mobile number and the details.', 'decorchi-connect' ),
				array( 'status' => 400 )
			);
		}

		if ( '' !== $email_raw && ! is_email( $email ) ) {
			return new \WP_Error(
				'dcc_email',
				__( 'Please enter a valid email address.', 'decorchi-connect' ),
				array( 'status' => 400 )
			);
		}

		if ( self::phone_rate_limited( $phone ) ) {
			return new \WP_Error(
				'dcc_phone_rate',
				__( 'Too many requests for this mobile number. Please try again later.', 'decorchi-connect' ),
				array( 'status' => 429 )
			);
		}

		$submitted_product = absint( $g( 'product' ) );
		$product_id        = self::valid_product_id( $submitted_product );

		if ( $submitted_product && ! $product_id ) {
			return new \WP_Error(
				'dcc_product',
				__( 'The selected product is not available.', 'decorchi-connect' ),
				array( 'status' => 400 )
			);
		}

		$engrave = self::clean_engrave( $g( 'engrave' ) );
		$tone    = self::clean_tone( $g( 'tone' ) );

		$type = in_array( $g( 'type' ), array_keys( self::types() ), true )
			? $g( 'type' )
			: 'other';

		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $name . ' — ' . $phone,
			),
			true
		);

		if ( is_wp_error( $id ) || ! $id ) {
			return new \WP_Error(
				'dcc_fail',
				__( 'Could not save your request. Please try again.', 'decorchi-connect' ),
				array( 'status' => 500 )
			);
		}

		update_post_meta( $id, '_dcc_name', $name );
		update_post_meta( $id, '_dcc_phone', $phone );
		update_post_meta( $id, '_dcc_email', $email );
		update_post_meta( $id, '_dcc_type', $type );
		update_post_meta( $id, '_dcc_product', $product_id );
		update_post_meta( $id, '_dcc_qty', mb_substr( sanitize_text_field( $g( 'quantity' ) ), 0, 60 ) );
		update_post_meta( $id, '_dcc_msg', $msg );
		update_post_meta( $id, '_dcc_status', 'new' );
		update_post_meta( $id, '_dcc_ip_hash', wp_hash( self::client_ip() ) );

		if ( '' !== $engrave ) {
			update_post_meta( $id, '_dcc_engrave', $engrave );
		}

		if ( '' !== $tone ) {
			update_post_meta( $id, '_dcc_tone', $tone );
		}

		if ( is_user_logged_in() ) {
			update_post_meta( $id, '_dcc_user', get_current_user_id() );
		}

		if ( Settings::get( 'request_email' ) ) {
			$body = $name . "\n" . $phone . "\n";

			if ( $product_id ) {
				$body .= __( 'Product', 'decorchi-connect' ) . ': ' . get_the_title( $product_id ) . "\n";
			}

			if ( '' !== $engrave ) {
				$body .= __( 'Engraving', 'decorchi-connect' ) . ': ' . $engrave . "\n";
			}

			if ( '' !== $tone ) {
				$body .= __( 'Tone', 'decorchi-connect' ) . ': ' . $tone . "\n";
			}

			$body .= "\n" . $msg . "\n\n" . get_edit_post_link( $id, 'raw' );

			wp_mail(
				get_option( 'admin_email' ),
				__( 'New request', 'decorchi-connect' ) . ': ' . $name,
				$body
			);
		}

		do_action( 'dcc_request_created', $id );

		return rest_ensure_response(
			array(
				'ok'      => true,
				'message' => __( 'Your request was received. We will contact you soon.', 'decorchi-connect' ),
			)
		);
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
			'engrave'  => (string) get_post_meta( $id, '_dcc_engrave', true ),
			'tone'     => (string) get_post_meta( $id, '_dcc_tone', true ),
			'message'  => get_post_meta( $id, '_dcc_msg', true ),
			'url'      => get_edit_post_link( $id, 'raw' ),
		);
	}

	public static function box( $post ) {
		wp_nonce_field( 'dcc_req', 'dcc_req_nonce' );

		$c  = self::context( $post->ID );
		$st = get_post_meta( $post->ID, '_dcc_status', true );

		echo '<table class="form-table"><tbody>';

		foreach (
			array(
				__( 'Name', 'decorchi-connect' )     => $c['name'],
				__( 'Phone', 'decorchi-connect' )    => $c['phone'],
				__( 'Email', 'decorchi-connect' )    => $c['email'],
				__( 'Type', 'decorchi-connect' )     => $c['type'],
				__( 'Product', 'decorchi-connect' )  => $c['product'],
				__( 'Quantity', 'decorchi-connect' ) => $c['quantity'],
			) as $l => $v
		) {
			echo '<tr><th>' . esc_html( $l ) . '</th><td>' . nl2br( esc_html( $v ) ) . '</td></tr>';
		}

		if ( '' !== $c['engrave'] ) {
			echo '<tr><th>' . esc_html__( 'Engraving', 'decorchi-connect' ) . '</th><td><b>' . esc_html( $c['engrave'] ) . '</b></td></tr>';
		}

		if ( '' !== $c['tone'] ) {
			$tone = sanitize_hex_color( $c['tone'] );

			if ( $tone ) {
				echo '<tr><th>' . esc_html__( 'Tone', 'decorchi-connect' ) . '</th><td><span style="display:inline-block;width:18px;height:18px;border-radius:50%;vertical-align:middle;border:1px solid #ccc;background:' . esc_attr( $tone ) . '"></span> <code>' . esc_html( $tone ) . '</code></td></tr>';
			}
		}

		echo '<tr><th>' . esc_html__( 'Details', 'decorchi-connect' ) . '</th><td>' . nl2br( esc_html( $c['message'] ) ) . '</td></tr>';

		echo '<tr><th>' . esc_html__( 'Status', 'decorchi-connect' ) . '</th><td><select name="dcc_status">';

		foreach ( self::statuses() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $st, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}

		echo '</select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Internal note', 'decorchi-connect' ) . '</th><td><textarea name="dcc_note" rows="3" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_dcc_note', true ) ) . '</textarea></td></tr>';
		echo '</tbody></table>';
	}

	public static function save( $post_id ) {
		if (
			! isset( $_POST['dcc_req_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcc_req_nonce'] ) ), 'dcc_req' ) ||
			( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
			! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$st = isset( $_POST['dcc_status'] )
			? sanitize_key( wp_unslash( $_POST['dcc_status'] ) )
			: 'new';

		update_post_meta(
			$post_id,
			'_dcc_status',
			isset( self::statuses()[ $st ] ) ? $st : 'new'
		);

		update_post_meta(
			$post_id,
			'_dcc_note',
			isset( $_POST['dcc_note'] )
				? sanitize_textarea_field( wp_unslash( $_POST['dcc_note'] ) )
				: ''
		);
	}

	public static function columns( $c ) {
		return array(
			'cb'          => $c['cb'],
			'title'       => __( 'Request', 'decorchi-connect' ),
			'dcc_type'    => __( 'Type', 'decorchi-connect' ),
			'dcc_product' => __( 'Product', 'decorchi-connect' ),
			'dcc_status'  => __( 'Status', 'decorchi-connect' ),
			'date'        => $c['date'],
		);
	}

	public static function column( $col, $id ) {
		$c = self::context( $id );

		if ( 'dcc_type' === $col ) {
			echo esc_html( $c['type'] );
		} elseif ( 'dcc_product' === $col ) {
			echo esc_html( $c['product'] );

			if ( '' !== $c['engrave'] ) {
				echo '<br><small>' . esc_html__( 'Engraving', 'decorchi-connect' ) . ': ' . esc_html( $c['engrave'] ) . '</small>';
			}
		} elseif ( 'dcc_status' === $col ) {
			$s = self::statuses();
			$v = get_post_meta( $id, '_dcc_status', true );

			echo esc_html( isset( $s[ $v ] ) ? $s[ $v ] : $v );
		}
	}
}