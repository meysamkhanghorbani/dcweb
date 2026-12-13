<?php
/**
 * WooCommerce integration. Hook-based on purpose: no template overrides, so Woo updates
 * and third-party plugins (options, wholesale, filters) keep working.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* ---------- Layout wrappers ---------- */

add_action(
	'init',
	function () {
		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
		remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
		remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
		remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
		remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );
	},
	20
);

add_action(
	'woocommerce_before_main_content',
	function () {
		echo '<main id="primary" class="dc-main dc-woo"><div class="dc-container">';
		do_action( 'decorchi_before_content' );
		decorchi_breadcrumbs();
	},
	5
);
add_action(
	'woocommerce_after_main_content',
	function () {
		do_action( 'decorchi_after_content' );
		echo '</div></main>';
	},
	50
);

/* ---------- Shop / archive ---------- */

add_action(
	'woocommerce_before_shop_loop',
	function () {
		$has = is_active_sidebar( 'shop-filters' ) || has_action( 'decorchi_archive_sidebar' );
		echo '<div class="dc-shop-layout' . ( $has ? ' has-filters' : '' ) . '">';
		if ( $has ) {
			echo '<aside id="dc-filters" class="dc-filters" aria-label="' . esc_attr__( 'Product filters', 'decorchi' ) . '">';
			do_action( 'decorchi_archive_sidebar' );
			dynamic_sidebar( 'shop-filters' );
			echo '</aside>';
		}
		echo '<div class="dc-shop-main">';
	},
	5
);

add_action(
	'woocommerce_before_shop_loop',
	function () {
		$has = is_active_sidebar( 'shop-filters' ) || has_action( 'decorchi_archive_sidebar' );
		echo '<div class="dc-toolbar">';
		if ( $has ) {
			printf( '<button type="button" class="dc-btn dc-btn--ghost dc-filter-toggle" aria-controls="dc-filters" aria-expanded="false">%s</button>', esc_html__( 'Filters', 'decorchi' ) );
		}
		do_action( 'decorchi_archive_toolbar_start' );
		woocommerce_result_count();
		woocommerce_catalog_ordering();
		do_action( 'decorchi_archive_toolbar_end' );
		echo '</div>';
	},
	15
);

add_action(
	'woocommerce_after_shop_loop',
	function () {
		echo '</div></div>';
	},
	100
);

add_filter( 'loop_shop_columns', function () { return (int) apply_filters( 'decorchi_shop_columns', 4 ); } );
add_filter( 'loop_shop_per_page', function () { return (int) apply_filters( 'decorchi_shop_per_page', 24 ); } );
add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		$args['posts_per_page'] = 4;
		$args['columns']        = 4;
		return $args;
	}
);
add_filter(
	'woocommerce_pagination_args',
	function ( $args ) {
		$args['prev_text'] = is_rtl() ? '&rarr;' : '&larr;';
		$args['next_text'] = is_rtl() ? '&larr;' : '&rarr;';
		return $args;
	}
);

/* ---------- Product card ---------- */

/**
 * Badges: sale, fulfilment lane (_decorchi_lane), stock. Plugins add more via decorchi_product_card_badges.
 */
function decorchi_product_badges( $product ) {
	if ( ! $product ) {
		return;
	}
	echo '<span class="dc-badges">';
	if ( ! $product->is_in_stock() ) {
		echo '<span class="dc-badge dc-badge--muted">' . esc_html__( 'Out of stock', 'decorchi' ) . '</span>';
	} elseif ( $product->is_on_sale() ) {
		echo '<span class="dc-badge dc-badge--sale">' . esc_html__( 'Sale', 'decorchi' ) . '</span>';
	}
	$lane = get_post_meta( $product->get_id(), '_decorchi_lane', true );
	if ( 'ready' === $lane ) {
		echo '<span class="dc-badge dc-badge--ready">' . esc_html__( 'Ready to ship', 'decorchi' ) . '</span>';
	} elseif ( 'custom' === $lane ) {
		echo '<span class="dc-badge dc-badge--custom">' . esc_html__( 'Made to order', 'decorchi' ) . '</span>';
	}
	do_action( 'decorchi_product_card_badges', $product );
	echo '</span>';
}

add_action(
	'woocommerce_before_shop_loop_item_title',
	function () {
		global $product;
		decorchi_product_badges( $product );
	},
	9
);
add_action(
	'woocommerce_after_shop_loop_item',
	function () {
		do_action( 'decorchi_product_card_actions' );
	},
	20
);

/* ---------- Single product ---------- */

add_action( 'woocommerce_single_product_summary', function () { global $product; decorchi_product_badges( $product ); }, 4 );
/* Option and wholesale slots live INSIDE the add-to-cart form, so plugin inputs are submitted with it. */
add_action( 'woocommerce_before_add_to_cart_button', function () { do_action( 'decorchi_single_options' ); }, 5 );
add_action( 'woocommerce_before_add_to_cart_button', function () { do_action( 'decorchi_single_wholesale' ); }, 10 );

add_action( 'woocommerce_single_product_summary', function () { echo '<div class="dc-single-actions">'; do_action( 'decorchi_single_actions' ); echo '</div>'; }, 35 );
add_action( 'woocommerce_after_single_product_summary', function () { do_action( 'decorchi_single_after_summary' ); }, 5 );

/* ---------- Cart ---------- */

add_action( 'woocommerce_before_cart_totals', function () { do_action( 'decorchi_cart_summary_top' ); } );

add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		$count = decorchi_cart_count();
		$fragments['span.dc-cart-count'] = '<span class="dc-cart-count">' . ( $count ? esc_html( $count ) : '' ) . '</span>';
		return $fragments;
	}
);

/* ---------- Account ---------- */

add_action(
	'woocommerce_account_dashboard',
	function () {
		$links = array(
			'orders'       => __( 'My orders', 'decorchi' ),
			'edit-address' => __( 'Addresses', 'decorchi' ),
			'edit-account' => __( 'Account details', 'decorchi' ),
		);
		echo '<div class="dc-quick-actions">';
		foreach ( $links as $endpoint => $label ) {
			printf( '<a class="dc-quick" href="%s">%s</a>', esc_url( wc_get_account_endpoint_url( $endpoint ) ), esc_html( $label ) );
		}
		$last = function_exists( 'wc_get_customer_last_order' ) ? wc_get_customer_last_order( get_current_user_id() ) : false;
		if ( $last ) {
			printf( '<a class="dc-quick dc-quick--primary" href="%s">%s</a>', esc_url( $last->get_view_order_url() ), esc_html__( 'Last order and reorder', 'decorchi' ) );
		}
		printf( '<a class="dc-quick" href="%s">%s</a>', esc_url( wc_get_page_permalink( 'shop' ) ), esc_html__( 'Continue shopping', 'decorchi' ) );
		echo '</div>';
	},
	5
);
add_action( 'woocommerce_account_dashboard', function () { echo '<div class="dc-account-modules">'; do_action( 'decorchi_account_dashboard' ); echo '</div>'; }, 20 );

/* ---------- Fulfilment lane field (admin) ---------- */

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		woocommerce_wp_select(
			array(
				'id'      => '_decorchi_lane',
				'label'   => __( 'Fulfilment lane', 'decorchi' ),
				'options' => array(
					''       => __( 'Not set', 'decorchi' ),
					'ready'  => __( 'Ready to ship', 'decorchi' ),
					'custom' => __( 'Made to order', 'decorchi' ),
				),
			)
		);
	}
);
add_action(
	'woocommerce_process_product_meta',
	function ( $post_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce.
		$value = isset( $_POST['_decorchi_lane'] ) ? sanitize_key( wp_unslash( $_POST['_decorchi_lane'] ) ) : '';
		update_post_meta( $post_id, '_decorchi_lane', in_array( $value, array( 'ready', 'custom' ), true ) ? $value : '' );
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			$classes[] = 'dc-woo-page';
		}
		return $classes;
	}
);
