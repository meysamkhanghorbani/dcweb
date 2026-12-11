<?php
namespace Decorchi\Core\Panel;

defined( 'ABSPATH' ) || exit;

/**
 * Customer and partner request history.
 *
 * Shows Decorchi Connect requests ([decorchi_request]) in My Account.
 * Meta keys below mirror Decorchi Connect exactly:
 *   _dcc_user, _dcc_status, _dcc_type, _dcc_product (product ID),
 *   _dcc_qty, _dcc_msg, _dcc_engrave, _dcc_tone.
 * A user only ever sees requests whose _dcc_user equals their own ID.
 */
class Requests {

	const ENDPOINT  = 'dc-requests';
	const CPT       = 'dc_request';
	const META_USER = '_dcc_user';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 25 );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( __CLASS__, 'title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );
	}

	/**
	 * Register the endpoint query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Whether the request feature is available.
	 *
	 * @return bool
	 */
	private static function available() {
		return post_type_exists( self::CPT ) && class_exists( '\Decorchi\Connect\Requests' );
	}

	/**
	 * Add the account menu item.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function menu( $items ) {
		if ( ! is_user_logged_in() || ! self::available() ) {
			return $items;
		}

		$out      = array();
		$inserted = false;

		foreach ( $items as $key => $label ) {
			$out[ $key ] = $label;

			if ( in_array( $key, array( 'dc-orders', 'orders' ), true ) && ! $inserted ) {
				$out[ self::ENDPOINT ] = __( 'My requests', 'decorchi-core' );
				$inserted              = true;
			}
		}

		if ( ! $inserted ) {
			$logout = isset( $out['customer-logout'] ) ? $out['customer-logout'] : null;

			if ( null !== $logout ) {
				unset( $out['customer-logout'] );
			}

			$out[ self::ENDPOINT ] = __( 'My requests', 'decorchi-core' );

			if ( null !== $logout ) {
				$out['customer-logout'] = $logout;
			}
		}

		return $out;
	}

	/**
	 * Endpoint title.
	 *
	 * @param string $title Title.
	 * @return string
	 */
	public static function title( $title ) {
		unset( $title );

		return __( 'My requests', 'decorchi-core' );
	}

	/**
	 * Render the current user's requests.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		if ( ! self::available() ) {
			echo '<div class="woocommerce-info">' .
				esc_html__( 'The request service is not available right now.', 'decorchi-core' ) .
				'</div>';

			return;
		}

		$user_id = get_current_user_id();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['request-page'] ) ? max( 1, absint( wp_unslash( $_GET['request-page'] ) ) ) : 1;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$query = new \WP_Query(
			array(
				'post_type'           => self::CPT,
				'post_status'         => 'publish',
				'posts_per_page'      => 10,
				'paged'               => $page,
				'orderby'             => 'date',
				'order'               => 'DESC',
				'no_found_rows'       => false,
				'ignore_sticky_posts' => true,
				'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => self::META_USER,
						'value'   => $user_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		echo '<div class="dcp-requests">';

		if ( ! $query->have_posts() ) {
			self::render_empty();
			echo '</div>';

			return;
		}

		echo '<div class="dcp-request-list">';

		while ( $query->have_posts() ) {
			$query->the_post();
			self::render_card( get_the_ID() );
		}

		echo '</div>';

		self::pagination( $query, $page );

		echo '</div>';

		wp_reset_postdata();
	}

	/**
	 * Render the empty state.
	 *
	 * @return void
	 */
	private static function render_empty() {
		echo '<div class="dcp-t dcp-request-empty">';
		echo '<h3>' . esc_html__( 'No requests yet', 'decorchi-core' ) . '</h3>';
		echo '<p>' .
			esc_html__( 'Wholesale and custom requests you send while signed in will appear here with their status.', 'decorchi-core' ) .
			'</p>';

		$url = self::request_page_url();

		if ( $url ) {
			echo '<a class="button alt" href="' . esc_url( $url ) . '">' .
				esc_html__( 'Send a request', 'decorchi-core' ) .
				'</a>';
		}

		echo '</div>';
	}

	/**
	 * Render one request card.
	 *
	 * @param int $request_id Request post ID.
	 * @return void
	 */
	private static function render_card( $request_id ) {
		$status  = sanitize_key( (string) get_post_meta( $request_id, '_dcc_status', true ) );
		$status  = '' !== $status ? $status : 'new';
		$type    = sanitize_key( (string) get_post_meta( $request_id, '_dcc_type', true ) );
		$qty     = (string) get_post_meta( $request_id, '_dcc_qty', true );
		$message = (string) get_post_meta( $request_id, '_dcc_msg', true );
		$engrave = (string) get_post_meta( $request_id, '_dcc_engrave', true );

		$product_id = (int) get_post_meta( $request_id, '_dcc_product', true );
		$product    = $product_id ? get_the_title( $product_id ) : '';

		echo '<article class="dcp-t dcp-request">';

		echo '<header class="dcp-request__head">';
		echo '<div>';
		echo '<span class="dcp-request__id">#' . esc_html( number_format_i18n( $request_id ) ) . '</span>';
		echo '<h3>' . esc_html( self::type_label( $type ) ) . '</h3>';
		echo '</div>';
		echo self::status_badge( $status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in method.
		echo '</header>';

		echo '<dl class="dcp-request__meta">';
		self::meta_row( __( 'Product', 'decorchi-core' ), $product );
		self::meta_row( __( 'Quantity or budget', 'decorchi-core' ), $qty );
		self::meta_row( __( 'Engraving', 'decorchi-core' ), $engrave );
		self::meta_row( __( 'Submitted', 'decorchi-core' ), get_the_date( '', $request_id ) );
		echo '</dl>';

		if ( '' !== trim( $message ) ) {
			echo '<div class="dcp-request__message">' . nl2br( esc_html( $message ) ) . '</div>';
		}

		echo '</article>';
	}

	/**
	 * Output one metadata row when the value is not empty.
	 *
	 * @param string $label Label.
	 * @param mixed  $value Value.
	 * @return void
	 */
	private static function meta_row( $label, $value ) {
		if ( '' === trim( (string) $value ) ) {
			return;
		}

		echo '<div>';
		echo '<dt>' . esc_html( $label ) . '</dt>';
		echo '<dd>' . esc_html( $value ) . '</dd>';
		echo '</div>';
	}

	/**
	 * Request type label, mirroring Decorchi Connect types.
	 *
	 * @param string $type Type key.
	 * @return string
	 */
	private static function type_label( $type ) {
		if ( class_exists( '\Decorchi\Connect\Requests' ) ) {
			$types = \Decorchi\Connect\Requests::types();

			if ( isset( $types[ $type ] ) ) {
				return (string) $types[ $type ];
			}
		}

		$fallback = array(
			'wholesale' => __( 'Wholesale quote', 'decorchi-core' ),
			'custom'    => __( 'Custom order', 'decorchi-core' ),
			'sample'    => __( 'Sample', 'decorchi-core' ),
			'support'   => __( 'Support', 'decorchi-core' ),
			'other'     => __( 'Request', 'decorchi-core' ),
		);

		return isset( $fallback[ $type ] ) ? $fallback[ $type ] : __( 'Request', 'decorchi-core' );
	}

	/**
	 * Status badge markup.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	private static function status_badge( $status ) {
		$labels = array(
			'new'       => __( 'Received', 'decorchi-core' ),
			'contacted' => __( 'Contacted', 'decorchi-core' ),
			'quoted'    => __( 'Quote prepared', 'decorchi-core' ),
			'won'       => __( 'Approved', 'decorchi-core' ),
			'lost'      => __( 'Closed', 'decorchi-core' ),
		);

		$label = isset( $labels[ $status ] ) ? $labels[ $status ] : $labels['new'];

		return '<span class="dcp-request-status dcp-request-status--' . esc_attr( $status ) . '">' .
			esc_html( $label ) .
			'</span>';
	}

	/**
	 * Request landing-page URL from Decorchi Connect settings.
	 *
	 * @return string
	 */
	private static function request_page_url() {
		if ( class_exists( '\Decorchi\Connect\Settings' ) && method_exists( '\Decorchi\Connect\Settings', 'get' ) ) {
			$page_id = absint( \Decorchi\Connect\Settings::get( 'request_page' ) );

			if ( $page_id ) {
				$url = get_permalink( $page_id );

				return $url ? $url : '';
			}
		}

		return '';
	}

	/**
	 * Pagination controls.
	 *
	 * @param \WP_Query $query Query.
	 * @param int       $page  Current page.
	 * @return void
	 */
	private static function pagination( $query, $page ) {
		if ( $query->max_num_pages < 2 ) {
			return;
		}

		$base = wc_get_account_endpoint_url( self::ENDPOINT );

		echo '<nav class="dcp-request-pagination" aria-label="' . esc_attr__( 'Request pages', 'decorchi-core' ) . '">';

		if ( $page > 1 ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( 'request-page', $page - 1, $base ) ) . '">' .
				esc_html__( 'Previous', 'decorchi-core' ) . '</a>';
		} else {
			echo '<span></span>';
		}

		echo '<span>' .
			esc_html(
				sprintf(
					/* translators: 1: current page, 2: total pages */
					__( 'Page %1$s of %2$s', 'decorchi-core' ),
					number_format_i18n( $page ),
					number_format_i18n( $query->max_num_pages )
				)
			) .
			'</span>';

		if ( $page < $query->max_num_pages ) {
			echo '<a class="button" href="' . esc_url( add_query_arg( 'request-page', $page + 1, $base ) ) . '">' .
				esc_html__( 'Next', 'decorchi-core' ) . '</a>';
		} else {
			echo '<span></span>';
		}

		echo '</nav>';
	}
}