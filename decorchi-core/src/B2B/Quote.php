<?php
namespace Decorchi\Core\B2B;

defined( 'ABSPATH' ) || exit;

/**
 * B2B quote requests.
 *
 * Stores wholesale enquiries as a private post type, renders the public
 * form and notifies the shop owner. Protected by nonce, honeypot,
 * timing check and a per-IP rate limit.
 */
class Quote {

	const POST_TYPE  = 'dc_quote';
	const NONCE      = 'dc_quote_submit';
	const ACTION     = 'dc_quote_submit';
	const RATE_KEY   = 'dccore_quote_rate_';
	const MIN_SECOND = 4;

	/**
	 * Meta keys.
	 *
	 * @return array
	 */
	public static function meta_keys() {
		return array(
			'name'     => '_dc_quote_name',
			'company'  => '_dc_quote_company',
			'phone'    => '_dc_quote_phone',
			'email'    => '_dc_quote_email',
			'products' => '_dc_quote_products',
			'qty'      => '_dc_quote_qty',
			'custom'   => '_dc_quote_custom',
			'message'  => '_dc_quote_message',
			'source'   => '_dc_quote_source',
			'ref'      => '_dc_quote_ref',
			'status'   => '_dc_quote_status',
			'user'     => '_dc_quote_user',
		);
	}

	/**
	 * Workflow statuses.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'new'       => __( 'New', 'decorchi-core' ),
			'contacted' => __( 'Contacted', 'decorchi-core' ),
			'quoted'    => __( 'Quoted', 'decorchi-core' ),
			'won'       => __( 'Won', 'decorchi-core' ),
			'lost'      => __( 'Lost', 'decorchi-core' ),
		);
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );

		add_shortcode( 'dc_quote_form', array( __CLASS__, 'form_shortcode' ) );

		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle_submit' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_submit' ) );

		if ( is_admin() ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_status' ), 10, 2 );

			add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
			add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		}
	}

	/**
	 * Register the quote post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'          => __( 'Quote requests', 'decorchi-core' ),
					'singular_name' => __( 'Quote request', 'decorchi-core' ),
					'menu_name'     => __( 'Quote requests', 'decorchi-core' ),
					'search_items'  => __( 'Search quote requests', 'decorchi-core' ),
					'not_found'     => __( 'No quote requests yet.', 'decorchi-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'show_in_rest'    => false,
				'capability_type' => 'post',
				'capabilities'    => array(
					'create_posts' => 'do_not_allow',
				),
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
				'has_archive'     => false,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Convert Persian and Arabic digits to Latin digits.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	public static function normalize_digits( $value ) {
		$persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$arabic  = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
		$latin   = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );

		$value = str_replace( $persian, $latin, (string) $value );
		$value = str_replace( $arabic, $latin, $value );

		return $value;
	}

	/**
	 * Validate an Iranian mobile number.
	 *
	 * @param string $phone Phone number.
	 * @return string Empty string when invalid.
	 */
	public static function clean_phone( $phone ) {
		$phone = self::normalize_digits( $phone );
		$phone = preg_replace( '/[^0-9]/', '', $phone );

		if ( 0 === strpos( $phone, '0098' ) ) {
			$phone = '0' . substr( $phone, 4 );
		} elseif ( 0 === strpos( $phone, '98' ) && 12 === strlen( $phone ) ) {
			$phone = '0' . substr( $phone, 2 );
		}

		return preg_match( '/^09[0-9]{9}$/', $phone ) ? $phone : '';
	}

	/**
	 * Render the quote form.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function form_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'   => __( 'Request a wholesale quote', 'decorchi-core' ),
				'product' => '',
			),
			$atts,
			'dc_quote_form'
		);

		$sent   = isset( $_GET['dc_quote'] ) ? sanitize_key( wp_unslash( $_GET['dc_quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$user   = wp_get_current_user();
		$v_name = $user && $user->ID ? $user->display_name : '';
		$v_mail = $user && $user->ID ? $user->user_email : '';

		ob_start();

		echo '<section class="dc-quote" id="dc-quote">';
		echo '<h2 class="dc-quote__title">' . esc_html( $atts['title'] ) . '</h2>';

		if ( 'sent' === $sent ) {
			echo '<p class="dc-quote__ok" role="status">' .
				esc_html__( 'Your request was received. We will contact you shortly.', 'decorchi-core' ) .
				'</p>';
		} elseif ( 'error' === $sent ) {
			echo '<p class="dc-quote__err" role="alert">' .
				esc_html__( 'Please check your name, mobile number and quantity, then try again.', 'decorchi-core' ) .
				'</p>';
		}

		echo '<form class="dc-quote__form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';

		wp_nonce_field( self::NONCE, 'dc_quote_nonce' );

		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="dc_quote_time" value="' . esc_attr( (string) time() ) . '">';
		echo '<input type="hidden" name="dc_quote_source" value="' . esc_url( self::current_url() ) . '">';

		echo '<div class="dc-quote__hp" aria-hidden="true">';
		echo '<label>' . esc_html__( 'Leave this field empty', 'decorchi-core' ) . '</label>';
		echo '<input type="text" name="dc_quote_website" value="" tabindex="-1" autocomplete="off">';
		echo '</div>';

		echo '<div class="dc-quote__grid">';

		self::field( 'text', 'dc_quote_name', __( 'Full name', 'decorchi-core' ), $v_name, true );
		self::field( 'text', 'dc_quote_company', __( 'Business or brand name', 'decorchi-core' ), '', false );
		self::field( 'tel', 'dc_quote_phone', __( 'Mobile number', 'decorchi-core' ), '', true, '09121234567' );
		self::field( 'email', 'dc_quote_email', __( 'Email (optional)', 'decorchi-core' ), $v_mail, false );
		self::field( 'text', 'dc_quote_products', __( 'Products you need', 'decorchi-core' ), $atts['product'], false, __( 'Wall clock, candle holder, gift box', 'decorchi-core' ) );
		self::field( 'number', 'dc_quote_qty', __( 'Approximate quantity', 'decorchi-core' ), '', true, '50' );

		echo '</div>';

		echo '<div class="dc-quote__row">';
		echo '<label for="dc_quote_custom">' . esc_html__( 'Customization needed', 'decorchi-core' ) . '</label>';
		echo '<select id="dc_quote_custom" name="dc_quote_custom">';
		echo '<option value="none">' . esc_html__( 'No customization', 'decorchi-core' ) . '</option>';
		echo '<option value="logo">' . esc_html__( 'Logo engraving', 'decorchi-core' ) . '</option>';
		echo '<option value="text">' . esc_html__( 'Custom text', 'decorchi-core' ) . '</option>';
		echo '<option value="design">' . esc_html__( 'Custom design or size', 'decorchi-core' ) . '</option>';
		echo '</select>';
		echo '</div>';

		echo '<div class="dc-quote__row">';
		echo '<label for="dc_quote_message">' . esc_html__( 'Details', 'decorchi-core' ) . '</label>';
		echo '<textarea id="dc_quote_message" name="dc_quote_message" rows="4" maxlength="1200" placeholder="' .
			esc_attr__( 'Colour, wood type, deadline, packaging, delivery city', 'decorchi-core' ) .
			'"></textarea>';
		echo '</div>';

		echo '<button type="submit" class="dc-quote__submit">' .
			esc_html__( 'Send request', 'decorchi-core' ) .
			'</button>';

		echo '<p class="dc-quote__hint">' .
			esc_html__( 'We answer during working hours. Your number is used only for this request.', 'decorchi-core' ) .
			'</p>';

		echo '</form>';
		echo '</section>';

		return ob_get_clean();
	}

	/**
	 * Print one form field.
	 *
	 * @param string $type        Input type.
	 * @param string $name        Field name.
	 * @param string $label       Label.
	 * @param string $value       Prefilled value.
	 * @param bool   $required    Required flag.
	 * @param string $placeholder Placeholder.
	 * @return void
	 */
	private static function field( $type, $name, $label, $value = '', $required = false, $placeholder = '' ) {
		echo '<div class="dc-quote__row">';
		echo '<label for="' . esc_attr( $name ) . '">' . esc_html( $label );

		if ( $required ) {
			echo ' <span class="dc-quote__req" aria-hidden="true">*</span>';
		}

		echo '</label>';

		printf(
			'<input type="%1$s" id="%2$s" name="%2$s" value="%3$s" placeholder="%4$s" %5$s %6$s>',
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder ),
			$required ? 'required' : '',
			'number' === $type ? 'min="1" step="1" inputmode="numeric"' : ''
		);

		echo '</div>';
	}

	/**
	 * Current URL, used as the quote source.
	 *
	 * @return string
	 */
	private static function current_url() {
		$referer = wp_get_referer();

		if ( $referer ) {
			return $referer;
		}

		return home_url( '/' );
	}

	/**
	 * Handle the form submission.
	 *
	 * @return void
	 */
	public static function handle_submit() {
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );

		if (
			! isset( $_POST['dc_quote_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dc_quote_nonce'] ) ), self::NONCE )
		) {
			self::redirect( $back, 'error' );
		}

		if ( ! empty( $_POST['dc_quote_website'] ) ) {
			self::redirect( $back, 'sent' );
		}

		$started = isset( $_POST['dc_quote_time'] ) ? absint( $_POST['dc_quote_time'] ) : 0;

		if ( $started && ( time() - $started ) < self::MIN_SECOND ) {
			self::redirect( $back, 'error' );
		}

		if ( self::rate_limited() ) {
			self::redirect( $back, 'error' );
		}

		$name     = isset( $_POST['dc_quote_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_quote_name'] ) ) : '';
		$company  = isset( $_POST['dc_quote_company'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_quote_company'] ) ) : '';
		$phone    = isset( $_POST['dc_quote_phone'] ) ? self::clean_phone( wp_unslash( $_POST['dc_quote_phone'] ) ) : '';
		$email    = isset( $_POST['dc_quote_email'] ) ? sanitize_email( wp_unslash( $_POST['dc_quote_email'] ) ) : '';
		$products = isset( $_POST['dc_quote_products'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_quote_products'] ) ) : '';
		$qty      = isset( $_POST['dc_quote_qty'] ) ? absint( self::normalize_digits( wp_unslash( $_POST['dc_quote_qty'] ) ) ) : 0;
		$custom   = isset( $_POST['dc_quote_custom'] ) ? sanitize_key( wp_unslash( $_POST['dc_quote_custom'] ) ) : 'none';
		$message  = isset( $_POST['dc_quote_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dc_quote_message'] ) ) : '';
		$source   = isset( $_POST['dc_quote_source'] ) ? esc_url_raw( wp_unslash( $_POST['dc_quote_source'] ) ) : '';

		if ( '' === $name || '' === $phone || $qty < 1 ) {
			self::redirect( $back, 'error' );
		}

		$message = mb_substr( $message, 0, 1200 );

		$title = sprintf(
			/* translators: 1: customer name, 2: quantity */
			__( '%1$s - %2$d pcs', 'decorchi-core' ),
			$name,
			$qty
		);

		$post_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_title'  => $title,
				'post_status' => 'private',
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			self::redirect( $back, 'error' );
		}

		$keys = self::meta_keys();
		$ref  = isset( $_COOKIE['dc_ref'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['dc_ref'] ) ) : '';

		update_post_meta( $post_id, $keys['name'], $name );
		update_post_meta( $post_id, $keys['company'], $company );
		update_post_meta( $post_id, $keys['phone'], $phone );
		update_post_meta( $post_id, $keys['email'], $email );
		update_post_meta( $post_id, $keys['products'], $products );
		update_post_meta( $post_id, $keys['qty'], $qty );
		update_post_meta( $post_id, $keys['custom'], $custom );
		update_post_meta( $post_id, $keys['message'], $message );
		update_post_meta( $post_id, $keys['source'], $source );
		update_post_meta( $post_id, $keys['status'], 'new' );
		update_post_meta( $post_id, $keys['user'], get_current_user_id() );

		if ( $ref ) {
			update_post_meta( $post_id, $keys['ref'], $ref );
		}

		self::notify( $post_id );

		/**
		 * Fires after a quote request is stored.
		 *
		 * @param int $post_id Quote ID.
		 */
		do_action( 'decorchi_quote_created', $post_id );

		self::redirect( $back, 'sent' );
	}

	/**
	 * Simple per-IP rate limit: 3 requests per hour.
	 *
	 * @return bool
	 */
	private static function rate_limited() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '';

		if ( '' === $ip ) {
			return false;
		}

		$key   = self::RATE_KEY . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= 3 ) {
			return true;
		}

		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return false;
	}

	/**
	 * Email the shop owner.
	 *
	 * @param int $post_id Quote ID.
	 * @return void
	 */
	private static function notify( $post_id ) {
		$keys  = self::meta_keys();
		$to    = apply_filters( 'decorchi_quote_recipient', get_option( 'admin_email' ) );
		$name  = get_post_meta( $post_id, $keys['name'], true );
		$phone = get_post_meta( $post_id, $keys['phone'], true );

		$subject = sprintf(
			/* translators: %s: customer name */
			__( 'New wholesale quote request: %s', 'decorchi-core' ),
			$name
		);

		$lines = array(
			__( 'Name', 'decorchi-core' ) . ': ' . $name,
			__( 'Business', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['company'], true ),
			__( 'Mobile', 'decorchi-core' ) . ': ' . $phone,
			__( 'Email', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['email'], true ),
			__( 'Products', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['products'], true ),
			__( 'Quantity', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['qty'], true ),
			__( 'Customization', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['custom'], true ),
			__( 'Details', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['message'], true ),
			__( 'Page', 'decorchi-core' ) . ': ' . get_post_meta( $post_id, $keys['source'], true ),
			__( 'Open', 'decorchi-core' ) . ': ' . get_edit_post_link( $post_id, '' ),
		);

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	/**
	 * Redirect back with a status flag.
	 *
	 * @param string $url    Target URL.
	 * @param string $status sent|error.
	 * @return void
	 */
	private static function redirect( $url, $status ) {
		$url = add_query_arg( 'dc_quote', $status, remove_query_arg( 'dc_quote', $url ) );

		wp_safe_redirect( $url . '#dc-quote' );
		exit;
	}

	/**
	 * Quote details meta box.
	 *
	 * @return void
	 */
	public static function meta_box() {
		add_meta_box(
			'dc_quote_details',
			__( 'Quote details', 'decorchi-core' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Render the meta box.
	 *
	 * @param \WP_Post $post Post object.
	 * @return void
	 */
	public static function render_meta_box( $post ) {
		$keys   = self::meta_keys();
		$status = get_post_meta( $post->ID, $keys['status'], true );
		$status = $status ? $status : 'new';
		$phone  = get_post_meta( $post->ID, $keys['phone'], true );

		wp_nonce_field( 'dc_quote_status', 'dc_quote_status_nonce' );

		$rows = array(
			__( 'Name', 'decorchi-core' )          => get_post_meta( $post->ID, $keys['name'], true ),
			__( 'Business', 'decorchi-core' )      => get_post_meta( $post->ID, $keys['company'], true ),
			__( 'Mobile', 'decorchi-core' )        => $phone,
			__( 'Email', 'decorchi-core' )         => get_post_meta( $post->ID, $keys['email'], true ),
			__( 'Products', 'decorchi-core' )      => get_post_meta( $post->ID, $keys['products'], true ),
			__( 'Quantity', 'decorchi-core' )      => get_post_meta( $post->ID, $keys['qty'], true ),
			__( 'Customization', 'decorchi-core' ) => get_post_meta( $post->ID, $keys['custom'], true ),
			__( 'Details', 'decorchi-core' )       => get_post_meta( $post->ID, $keys['message'], true ),
			__( 'Source page', 'decorchi-core' )   