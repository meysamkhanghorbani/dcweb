<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Template rendering. Values are escaped, templates (written by admins) are trusted after kses. */
class Format {

	public static function html_mode() {
		$p = Settings::get( 'parse' );
		return 'auto' === $p ? 'bale' !== Settings::get( 'provider' ) : 'html' === $p;
	}

	public static function esc( $v ) {
		return htmlspecialchars( (string) $v, ENT_NOQUOTES, 'UTF-8' );
	}

	public static function render( $tpl, array $ctx ) {
		$out = (string) $tpl;
		foreach ( $ctx as $k => $v ) {
			$out = str_replace( '{' . $k . '}', self::esc( $v ), $out );
		}
		// Remove placeholders that have no value and empty lines left behind.
		$out = preg_replace( '/\{[a-z_]+\}/', '', $out );
		return trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( "/[ \t]+\n/", "\n", $out ) ) );
	}

	public static function digits( $s ) {
		$parts = preg_split( '~(https?://\S+)~u', (string) $s, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $p ) {
			if ( 0 === $i % 2 ) {
				$parts[ $i ] = strtr( $p, array( '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹' ) );
			}
		}
		return implode( '', $parts );
	}

	/** Last step before sending: digits and length. */
	public static function finalize( $text ) {
		if ( Settings::get( 'persian_digits' ) ) {
			$text = self::digits( $text );
		}
		return mb_substr( (string) $text, 0, 3900 );
	}

	public static function money( $amount, $currency = '' ) {
		$args = $currency ? array( 'currency' => $currency ) : array();
		return trim( html_entity_decode( wp_strip_all_tags( wc_price( $amount, $args ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	public static function order( $order ) {
		$items = array();
		foreach ( $order->get_items() as $it ) {
			$meta = array();
			foreach ( $it->get_formatted_meta_data() as $m ) {
				$meta[] = wp_strip_all_tags( $m->display_key ) . ': ' . wp_strip_all_tags( $m->display_value );
			}
			$items[] = '• ' . $it->get_name() . ' × ' . $it->get_quantity() . ( $meta ? ' (' . implode( '، ', $meta ) . ')' : '' );
		}
		$uid  = (int) $order->get_customer_id();
		$type = __( 'Guest', 'decorchi-connect' );
		if ( $uid ) {
			$type = class_exists( '\Decorchi\Core\Helpers' ) && \Decorchi\Core\Helpers::is_partner( $uid ) ? __( 'Partner', 'decorchi-connect' ) : __( 'Customer', 'decorchi-connect' );
		}
		$note = $order->get_customer_note();
		return array(
			'order_number'  => $order->get_order_number(),
			'total'         => self::money( $order->get_total(), $order->get_currency() ),
			'customer'      => trim( $order->get_formatted_billing_full_name() ) ? $order->get_formatted_billing_full_name() : __( 'Guest', 'decorchi-connect' ),
			'customer_type' => $type,
			'phone'         => $order->get_billing_phone(),
			'email'         => $order->get_billing_email(),
			'payment'       => $order->get_payment_method_title(),
			'status'        => wc_get_order_status_name( $order->get_status() ),
			'items'         => implode( "\n", $items ),
			'note'          => $note ? '📌 ' . $note : '',
			'url'           => $order->get_edit_order_url(),
			'view_url'      => $order->get_view_order_url(),
		);
	}
}
