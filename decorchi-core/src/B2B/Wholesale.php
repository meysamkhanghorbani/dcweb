<?php
namespace Decorchi\Core\B2B;

use Decorchi\Core\Domain\Access;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** Wholesale rules that are not prices: minimum order amount and the printable pro-forma invoice. */
class Wholesale {

	public static function init() {
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'min_order' ) );
		add_action( 'woocommerce_proceed_to_checkout', array( __CLASS__, 'proforma_button' ), 12 );
		add_action( 'template_redirect', array( __CLASS__, 'proforma' ) );
	}

	public static function min_order() {
		$min = (float) Settings::get( 'min_order' );

		if ( $min <= 0 || ! WC()->cart || WC()->cart->is_empty() || ! Access::can( 'min_order' ) || current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$sub = (float) WC()->cart->get_subtotal();

		if ( $sub < $min ) {
			wc_add_notice( sprintf( 'حداقل مبلغ سفارش %1$s است. مبلغ سبد شما %2$s؛ برای ادامه %3$s دیگر اضافه کنید.', wp_strip_all_tags( wc_price( $min ) ), wp_strip_all_tags( wc_price( $sub ) ), wp_strip_all_tags( wc_price( $min - $sub ) ) ), 'error' );
		}
	}

	public static function proforma_button() {
		if ( ! Access::can( 'proforma' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$url = wp_nonce_url( add_query_arg( 'dc_proforma', '1', wc_get_cart_url() ), 'dc_proforma' );
		echo '<a class="button dk-btn dc-proforma" target="_blank" rel="noopener" href="' . esc_url( $url ) . '">پیش‌فاکتور (چاپ / PDF)</a>';
	}

	public static function proforma() {
		if ( empty( $_GET['dc_proforma'] ) || ! is_user_logged_in() || ! function_exists( 'WC' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}

		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dc_proforma' ) || ! Access::can( 'proforma' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			wp_die( 'پیش‌فاکتور در دسترس نیست. سبد را بررسی کنید و دوباره تلاش کنید.' );
		}

		$cart = WC()->cart;
		$cart->calculate_totals();
		$uid  = get_current_user_id();
		$u    = wp_get_current_user();
		$m    = function ( $k ) use ( $uid ) { return (string) get_user_meta( $uid, $k, true ); };
		$days = (int) Settings::get( 'proforma_days' );
		$no   = 'PF-' . wp_date( 'ymd' ) . '-' . $uid . '-' . wp_rand( 100, 999 );

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>پیش‌فاکتور ' . esc_html( $no ) . '</title><style>body{font-family:Vazirmatn,Tahoma,sans-serif;margin:0;padding:28px;color:#1E2B2D;background:#fff}h1{font-size:1.3rem;margin:0}table{width:100%;border-collapse:collapse;margin:18px 0;font-size:.88rem}th,td{border:1px solid #cfc7b8;padding:8px 10px;text-align:right}th{background:#efe8da}.hd{display:flex;justify-content:space-between;gap:20px;border-bottom:3px solid #0B5561;padding-bottom:12px}.box{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px;font-size:.85rem}.box div{border:1px solid #cfc7b8;border-radius:8px;padding:10px}.tot{max-width:320px;margin-inline-start:auto}.note{font-size:.8rem;color:#555;margin-top:14px;white-space:pre-line}.no-print{margin-bottom:16px}@media print{.no-print{display:none}body{padding:0}}</style></head><body>';
		echo '<div class="no-print"><button onclick="window.print()">چاپ / ذخیره PDF</button></div>';
		echo '<div class="hd"><div><h1>پیش‌فاکتور</h1><small>شماره: ' . esc_html( $no ) . '</small></div><div style="text-align:left"><b>' . esc_html( get_bloginfo( 'name' ) ) . '</b><br><small>تاریخ: ' . esc_html( wp_date( get_option( 'date_format' ) ) ) . '<br>اعتبار: ' . esc_html( number_format_i18n( $days ) ) . ' روز</small></div></div>';
		echo '<div class="box"><div><b>خریدار</b><br>' . esc_html( $m( 'dc_company_name' ) ? $m( 'dc_company_name' ) : $u->display_name ) . '<br>' . esc_html( $m( 'dc_phone' ) ) . '<br>' . esc_html( trim( $m( 'dc_city' ) . ' ' . $m( 'dc_address' ) ) ) . '</div><div><b>مشخصات ثبتی</b><br>شناسه ملی: ' . esc_html( $m( 'dc_national_id' ) ?: '—' ) . '<br>کد اقتصادی: ' . esc_html( $m( 'dc_econ_code' ) ?: '—' ) . '</div></div>';
		echo '<table><thead><tr><th>#</th><th>کالا</th><th>تعداد</th><th>قیمت واحد</th><th>مبلغ</th></tr></thead><tbody>';
		$i = 1;

		foreach ( $cart->get_cart() as $key => $item ) {
			$p = $item['data'];

			if ( ! $p ) {
				continue;
			}

			$meta = wc_get_formatted_cart_item_data( $item, true );
			echo '<tr><td>' . esc_html( number_format_i18n( $i++ ) ) . '</td><td>' . esc_html( $p->get_name() ) . ( $meta ? '<br><small>' . esc_html( str_replace( "\n", ' | ', trim( $meta ) ) ) . '</small>' : '' ) . '</td><td>' . esc_html( number_format_i18n( $item['quantity'] ) ) . '</td><td>' . wp_kses_post( wc_price( (float) $p->get_price() ) ) . '</td><td>' . wp_kses_post( $cart->get_product_subtotal( $p, $item['quantity'] ) ) . '</td></tr>';
		}

		echo '</tbody></table><table class="tot"><tr><th>جمع کالاها</th><td>' . wp_kses_post( wc_price( $cart->get_subtotal() ) ) . '</td></tr>';

		foreach ( $cart->get_fees() as $fee ) {
			echo '<tr><th>' . esc_html( $fee->name ) . '</th><td>' . wp_kses_post( wc_price( $fee->amount ) ) . '</td></tr>';
		}

		echo '<tr><th>جمع کل (بدون هزینه ارسال)</th><td><b>' . wp_kses_post( wc_price( $cart->get_cart_contents_total() + $cart->get_fee_total() ) ) . '</b></td></tr></table>';
		echo '<p class="note">' . esc_html( (string) Settings::get( 'proforma_note' ) ) . '</p></body></html>';
		exit;
	}
}
