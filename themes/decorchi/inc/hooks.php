<?php
/**
 * Extension points ("slots"). Plugins attach here instead of overriding templates.
 *
 * Layout:  decorchi_before_header, decorchi_topbar, decorchi_header_actions, decorchi_after_header,
 *          decorchi_before_content, decorchi_after_content, decorchi_before_footer, decorchi_footer_extra, decorchi_after_footer
 * Shop:    decorchi_archive_sidebar, decorchi_archive_toolbar_start, decorchi_archive_toolbar_end,
 *          decorchi_product_card_badges( $product ), decorchi_product_card_actions
 * Single:  decorchi_single_options, decorchi_single_wholesale, decorchi_single_actions, decorchi_single_after_summary
 * Cart:    decorchi_cart_summary_top
 * Account: decorchi_account_dashboard
 * Filters: decorchi_shop_columns, decorchi_shop_per_page
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

function decorchi_cart_count() {
	if ( function_exists( 'WC' ) && WC()->cart ) {
		return (int) WC()->cart->get_cart_contents_count();
	}
	return 0;
}

/**
 * Default header actions (account, cart). Priority 10 so plugins can add before or after.
 */
function decorchi_header_actions_default() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}
	$count = decorchi_cart_count();
	printf(
		'<a class="dc-action" href="%1$s" aria-label="%2$s">%3$s</a>',
		esc_url( wc_get_page_permalink( 'myaccount' ) ),
		esc_attr( is_user_logged_in() ? __( 'My account', 'decorchi' ) : __( 'Sign in', 'decorchi' ) ),
		decorchi_icon( 'user' ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
	printf(
		'<a class="dc-action dc-cart" href="%1$s" aria-label="%2$s">%3$s<span class="dc-cart-count">%4$s</span></a>',
		esc_url( wc_get_cart_url() ),
		esc_attr__( 'Cart', 'decorchi' ),
		decorchi_icon( 'cart' ), // phpcs:ignore WordPress.Security.EscapeOutput
		$count ? esc_html( $count ) : ''
	);
}
add_action( 'decorchi_header_actions', 'decorchi_header_actions_default', 10 );

/**
 * Default single-product actions: WhatsApp / Telegram order buttons.
 */
add_action(
	'decorchi_single_actions',
	function () {
		if ( ! decorchi_opt( 'show_contact_buttons', 1 ) ) {
			return;
		}
		global $product;
		$title = $product ? $product->get_name() : '';
		$url   = $product ? get_permalink( $product->get_id() ) : '';
		/* translators: %s: product name */
		decorchi_contact_buttons( sprintf( __( 'Hello, I would like to order: %s', 'decorchi' ), $title ) . ( $url ? ' ' . $url : '' ) );
	},
	10
);

/** Faster Google Fonts when that font source is selected. */
add_action(
	'wp_head',
	function () {
		if ( 'google' === decorchi_opt( 'font_source', 'google' ) ) {
			echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n" . '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
		}
	},
	1
);
