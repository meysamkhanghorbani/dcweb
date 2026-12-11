<?php
namespace Decorchi\Core\Panel;

defined( 'ABSPATH' ) || exit;

/**
 * Partner buying calculator.
 *
 * Endpoint: /my-account/calculator/
 *
 * Partners search for products, build a basket, and see their cost,
 * the retail price, the margin per unit and the total profit of the
 * whole basket before they order. The basket lives in localStorage,
 * so nothing is stored server side until the partner adds it to the
 * cart.
 */
class Compare {

	const ENDPOINT = 'calculator';
	const NONCE    = 'dc_compare';
	const ACTION   = 'dc_compare_cart';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_endpoint' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ), 5 );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_item' ), 21 );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );

		add_action( 'wp_ajax_dc_compare_search', array( __CLASS__, 'ajax_search' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_cart' ) );
	}

	/**
	 * Register the account endpoint.
	 *
	 * @return void
	 */
	public static function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );

		if ( ! get_option( 'dccore_compare_endpoint' ) ) {
			update_option( 'dccore_compare_endpoint', 1, false );
			update_option( 'dccore_flush', 1, false );
		}
	}

	/**
	 * Allow the endpoint as a query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Whether the current user may use the calculator.
	 *
	 * @return bool
	 */
	public static function allowed() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id = get_current_user_id();

		if ( class_exists( '\Decorchi\Core\Affiliate\Referral' ) ) {
			return \Decorchi\Core\Affiliate\Referral::is_active_partner( $user_id );
		}

		$user = wp_get_current_user();

		return in_array( 'dc_partner', (array) $user->roles, true );
	}

	/**
	 * Add the account menu item for partners only.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function menu_item( $items ) {
		if ( ! self::allowed() ) {
			return $items;
		}

		$new = array();

		foreach ( $items as $key => $label ) {
			if ( 'customer-logout' === $key ) {
				continue;
			}

			$new[ $key ] = $label;
		}

		$new[ self::ENDPOINT ] = __( 'Profit calculator', 'decorchi-core' );

		if ( isset( $items['customer-logout'] ) ) {
			$new['customer-logout'] = $items['customer-logout'];
		}

		return $new;
	}

	/**
	 * Retail and partner price for a product.
	 *
	 * Retail price is read from meta so partner pricing filters do not
	 * change it. Partner price goes through the pricing engine.
	 *
	 * @param \WC_Product $product Product.
	 * @return array array( retail, partner )
	 */
	public static function prices( $product ) {
		$id = $product->get_id();

		$retail = (float) get_post_meta( $id, '_regular_price', true );

		if ( $retail <= 0 ) {
			$sale   = (float) get_post_meta( $id, '_price', true );
			$retail = $sale > 0 ? $sale : (float) $product->get_price( 'edit' );
		}

		$partner = (float) $product->get_price();

		if ( $partner <= 0 ) {
			$partner = $retail;
		}

		/**
		 * Filters the pair of prices shown in the partner calculator.
		 *
		 * @param array       $prices  array( retail, partner ).
		 * @param \WC_Product $product Product.
		 */
		return apply_filters(
			'dccore_compare_prices',
			array( $retail, $partner ),
			$product
		);
	}

	/**
	 * AJAX product search.
	 *
	 * @return void
	 */
	public static function ajax_search() {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! self::allowed() ) {
			wp_send_json_error(
				array( 'message' => __( 'Not allowed.', 'decorchi-core' ) ),
				403
			);
		}

		$term = isset( $_POST['term'] )
			? sanitize_text_field( wp_unslash( $_POST['term'] ) )
			: '';

		if ( mb_strlen( $term ) < 2 ) {
			wp_send_json_success( array( 'items' => array() ) );
		}

		$query = new \WP_Query(
			array(
				'post_type'           => array( 'product' ),
				'post_status'         => 'publish',
				'posts_per_page'      => 12,
				's'                   => $term,
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => 'exclude-from-catalog',
						'operator' => 'NOT IN',
					),
				),
			)
		);

		$items = array();

		foreach ( $query->posts as $post ) {
			$product = wc_get_product( $post->ID );

			if ( ! $product || ! $product->is_purchasable() ) {
				continue;
			}

			if ( $product->is_type( 'variable' ) ) {
				continue;
			}

			list( $retail, $partner ) = self::prices( $product );

			if ( $partner <= 0 ) {
				continue;
			}

			$items[] = array(
				'id'      => $product->get_id(),
				'name'    => wp_strip_all_tags( $product->get_name() ),
				'sku'     => $product->get_sku(),
				'image'   => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ),
				'retail'  => round( $retail, 2 ),
				'partner' => round( $partner, 2 ),
				'stock'   => $product->is_in_stock(),
				'url'     => get_permalink( $product->get_id() ),
			);
		}

		wp_reset_postdata();

		wp_send_json_success( array( 'items' => $items ) );
	}

	/**
	 * Load WooCommerce cart in admin-post context.
	 *
	 * admin-post.php is not a normal WooCommerce front-end request, so
	 * WC()->cart may be null unless the cart/session is loaded manually.
	 *
	 * @return bool
	 */
	private static function ensure_cart() {
		if ( ! function_exists( 'WC' ) ) {
			return false;
		}

		if ( function_exists( 'wc_load_cart' ) ) {
			wc_load_cart();
		}

		return WC()->cart ? true : false;
	}

	/**
	 * Push the basket into the WooCommerce cart.
	 *
	 * @return void
	 */
	public static function handle_cart() {
		if (
			! isset( $_POST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::NONCE ) ||
			! self::allowed()
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-core' ) );
		}

		$raw = isset( $_POST['basket'] )
			? sanitize_textarea_field( wp_unslash( $_POST['basket'] ) )
			: '';

		$rows = json_decode( $raw, true );

		if ( ! is_array( $rows ) ) {
			wc_add_notice( __( 'The calculator basket is empty or invalid.', 'decorchi-core' ), 'error' );
			wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
			exit;
		}

		if ( ! self::ensure_cart() ) {
			wc_add_notice( __( 'The cart is not available right now. Please try again.', 'decorchi-core' ), 'error' );
			wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
			exit;
		}

		$added = 0;

		foreach ( array_slice( $rows, 0, 50 ) as $row ) {
			$id  = isset( $row['id'] ) ? absint( $row['id'] ) : 0;
			$qty = isset( $row['qty'] ) ? absint( $row['qty'] ) : 0;

			if ( ! $id || $qty < 1 ) {
				continue;
			}

			$product = wc_get_product( $id );

			if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
				continue;
			}

			if ( $product->is_type( 'variation' ) ) {
				$parent_id = $product->get_parent_id();

				if ( WC()->cart->add_to_cart( $parent_id, min( 999, $qty ), $id ) ) {
					$added++;
				}

				continue;
			}

			if ( WC()->cart->add_to_cart( $id, min( 999, $qty ) ) ) {
				$added++;
			}
		}

		if ( $added ) {
			wc_add_notice(
				sprintf(
					/* translators: %d: number of products */
					_n( '%d product was added to your cart.', '%d products were added to your cart.', $added, 'decorchi-core' ),
					$added
				),
				'success'
			);

			wp_safe_redirect( wc_get_cart_url() );
			exit;
		}

		wc_add_notice( __( 'Nothing could be added to the cart.', 'decorchi-core' ), 'error' );

		wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
		exit;
	}

	/**
	 * Render the calculator.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! self::allowed() ) {
			echo '<p>' . esc_html__( 'The profit calculator is available to approved partners only.', 'decorchi-core' ) . '</p>';

			return;
		}

		wp_enqueue_style(
			'dccore-compare',
			DCCORE_URL . 'assets/compare.css',
			array(),
			DCCORE_VERSION
		);

		wp_enqueue_script(
			'dccore-compare',
			DCCORE_URL . 'assets/compare.js',
			array(),
			DCCORE_VERSION,
			true
		);

		wp_localize_script(
			'dccore-compare',
			'dcCompare',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( self::NONCE ),
				'currency'  => get_woocommerce_currency_symbol(),
				'decimals'  => wc_get_price_decimals(),
				'thousands' => wc_get_price_thousand_separator(),
				'decimal'   => wc_get_price_decimal_separator(),
				'i18n'      => array(
					'empty'     => __( 'No product yet. Search above and add your first item.', 'decorchi-core' ),
					'noResult'  => __( 'No product found.', 'decorchi-core' ),
					'searching' => __( 'Searching…', 'decorchi-core' ),
					'added'     => __( 'Added', 'decorchi-core' ),
					'remove'    => __( 'Remove', 'decorchi-core' ),
					'outStock'  => __( 'Out of stock', 'decorchi-core' ),
					'confirm'   => __( 'Clear the whole basket?', 'decorchi-core' ),
				),
			)
		);

		echo '<div class="dc-cmp">';

		echo '<p class="dc-cmp__intro">' . esc_html__( 'Search for products, set the quantity and see exactly what you pay, what you sell for and what you earn. Nothing is ordered until you add the basket to your cart.', 'decorchi-core' ) . '</p>';

		echo '<div class="dc-cmp__search">';
		echo '<input type="search" id="dc-cmp-input" placeholder="' . esc_attr__( 'Product name or SKU…', 'decorchi-core' ) . '" autocomplete="off">';
		echo '<div class="dc-cmp__results" id="dc-cmp-results" hidden></div>';
		echo '</div>';

		echo '<div class="dc-cmp__table-wrap">';
		echo '<table class="dc-cmp__table"><thead><tr>';
		echo '<th>' . esc_html__( 'Product', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Your price', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Retail price', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Margin', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Qty', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'You pay', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'You earn', 'decorchi-core' ) . '</th>';
		echo '<th></th>';
		echo '</tr></thead><tbody id="dc-cmp-rows"></tbody></table>';
		echo '<p class="dc-cmp__empty" id="dc-cmp-empty">' . esc_html__( 'No product yet. Search above and add your first item.', 'decorchi-core' ) . '</p>';
		echo '</div>';

		echo '<div class="dc-cmp__totals" id="dc-cmp-totals" hidden>';

		$totals = array(
			'cost'   => __( 'Total you pay', 'decorchi-core' ),
			'retail' => __( 'Total retail value', 'decorchi-core' ),
			'profit' => __( 'Your total profit', 'decorchi-core' ),
			'margin' => __( 'Average margin', 'decorchi-core' ),
		);

		foreach ( $totals as $key => $label ) {
			$class = 'profit' === $key ? ' dc-cmp__total--profit' : '';

			echo '<div class="dc-cmp__total' . esc_attr( $class ) . '">';
			echo '<span>' . esc_html( $label ) . '</span>';
			echo '<b data-dc-total="' . esc_attr( $key ) . '">—</b>';
			echo '</div>';
		}

		echo '</div>';

		echo '<div class="dc-cmp__actions" id="dc-cmp-actions" hidden>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="dc-cmp-form">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="basket" id="dc-cmp-basket" value="">';
		wp_nonce_field( self::NONCE );
		echo '<button type="submit" class="dc-cmp__btn">' . esc_html__( 'Add all to cart', 'decorchi-core' ) . '</button>';
		echo '</form>';

		echo '<button type="button" class="dc-cmp__ghost" id="dc-cmp-csv">' . esc_html__( 'Download as CSV', 'decorchi-core' ) . '</button>';
		echo '<button type="button" class="dc-cmp__ghost dc-cmp__ghost--danger" id="dc-cmp-clear">' . esc_html__( 'Clear basket', 'decorchi-core' ) . '</button>';

		echo '</div>';

		echo '<p class="dc-cmp__note">' . esc_html__( 'Prices exclude shipping and tax. Retail price is the price a normal customer pays on the site today.', 'decorchi-core' ) . '</p>';

		echo '</div>';
	}
}