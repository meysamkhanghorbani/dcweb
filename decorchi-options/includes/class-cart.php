<?php
/**
 * WooCommerce cart integration: validation, cart item data, server-side price, named fees, order meta, reorder.
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Cart {

	public static function init() {
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate_add' ), 20, 5 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_item_data' ), 20, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'from_session' ), 20, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'calculate_totals' ), 20 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'add_fees' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 20, 2 );
		add_filter( 'woocommerce_quantity_input_args', array( __CLASS__, 'quantity_args' ), 20, 2 );
		add_filter( 'woocommerce_update_cart_validation', array( __CLASS__, 'validate_update' ), 20, 4 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 20, 4 );
		add_filter( 'woocommerce_order_again_cart_item_data', array( __CLASS__, 'order_again' ), 20, 3 );
	}

	/** Raw option input from the product form. */
	private static function posted() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart request.
		return isset( $_POST['dcopt'] ) && is_array( $_POST['dcopt'] ) ? wp_unslash( $_POST['dcopt'] ) : array();
	}

	public static function validate_add( $passed, $product_id, $qty, $variation_id = 0, $variations = array() ) {
		$merged = Decorchi_Options_Config::merged_for_product( $product_id );
		if ( ! Decorchi_Options_Config::has_config( $merged ) ) {
			return $passed;
		}
		list( , $errors ) = Decorchi_Options_Calculator::normalize( $merged, self::posted() );
		$err = Decorchi_Options_Calculator::validate_qty( (int) $qty, $merged['qty'] );
		if ( $err ) {
			$errors[] = $err;
		}
		foreach ( $errors as $e ) {
			wc_add_notice( esc_html( $e ), 'error' );
		}
		return $errors ? false : $passed;
	}

	public static function add_item_data( $data, $product_id, $variation_id ) {
		$merged = Decorchi_Options_Config::merged_for_product( $product_id );
		if ( ! Decorchi_Options_Config::has_config( $merged ) ) {
			return $data;
		}
		list( $selection ) = Decorchi_Options_Calculator::normalize( $merged, self::posted() );
		$data['dcopt_sel'] = $selection;
		// A distinct key keeps different option choices on separate cart lines.
		$data['dcopt_key'] = md5( wp_json_encode( $selection ) );
		return $data;
	}

	public static function from_session( $item, $values ) {
		foreach ( array( 'dcopt_sel', 'dcopt_key' ) as $k ) {
			if ( isset( $values[ $k ] ) ) {
				$item[ $k ] = $values[ $k ];
			}
		}
		return $item;
	}

	/** Base unit price from a fresh product object (so Partners/role prices apply, and we never compound our own change). */
	public static function base_price( $product_id, $variation_id = 0, $units = 1 ) {
		$p = wc_get_product( $variation_id ? $variation_id : $product_id );
		if ( ! $p ) {
			return 0.0;
		}
		return (float) apply_filters( 'dcopt_base_unit_price', (float) $p->get_price(), $p, (int) $units, get_current_user_id() );
	}

	public static function calculate_totals( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() && ! defined( 'REST_REQUEST' ) ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			$merged = Decorchi_Options_Config::merged_for_product( $item['product_id'] );
			if ( ! Decorchi_Options_Config::has_config( $merged ) ) {
				continue;
			}
			$sel   = isset( $item['dcopt_sel'] ) && is_array( $item['dcopt_sel'] ) ? $item['dcopt_sel'] : array();
			$base  = self::base_price( $item['product_id'], $item['variation_id'], $item['quantity'] );
			$calc  = Decorchi_Options_Calculator::calculate( $merged, $base, $item['quantity'], $sel );
			$item['data']->set_price( $calc['unit_price'] );
			$cart->cart_contents[ $key ]['dcopt_calc'] = $calc;
		}
	}

	public static function add_fees( $cart ) {
		$used = array();
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['dcopt_calc']['fees'] ) ) {
				continue;
			}
			foreach ( $item['dcopt_calc']['fees'] as $fee ) {
				$label = $fee['label'] . ' · ' . $item['data']->get_name();
				$n     = isset( $used[ $label ] ) ? $used[ $label ] + 1 : 1;
				$used[ $label ] = $n;
				$cart->add_fee( $n > 1 ? $label . ' #' . $n : $label, $fee['amount'], $fee['taxable'] );
			}
		}
	}

	public static function item_data( $data, $item ) {
		if ( empty( $item['dcopt_sel'] ) && empty( $item['dcopt_calc'] ) ) {
			return $data;
		}
		$merged = Decorchi_Options_Config::merged_for_product( $item['product_id'] );
		foreach ( Decorchi_Options_Calculator::display_lines( $merged, isset( $item['dcopt_sel'] ) ? $item['dcopt_sel'] : array() ) as $line ) {
			$data[] = array( 'name' => $line[0], 'value' => $line[1] );
		}
		if ( ! empty( $item['dcopt_calc']['tier'] ) && ! empty( $merged['qty']['enabled'] ) ) {
			$data[] = array( 'name' => __( 'Price tier', 'decorchi-options' ), 'value' => sprintf( '%s+', number_format_i18n( $item['dcopt_calc']['tier']['min'] ) ) );
		}
		return $data;
	}

	/** Min and step for the quantity input, on product page and in cart. */
	public static function quantity_args( $args, $product ) {
		$merged = Decorchi_Options_Config::merged_for_product( $product->get_id() );
		if ( empty( $merged['qty']['enabled'] ) ) {
			return $args;
		}
		$c = Decorchi_Options_Calculator::constraints( $merged['qty'] );
		$args['min_value'] = $c['min'];
		$args['step']      = 'carton' === $c['mode'] ? $c['step'] : 1;
		if ( isset( $args['input_value'] ) && $args['input_value'] < $c['min'] ) {
			$args['input_value'] = $c['min'];
		}
		return $args;
	}

	public static function validate_update( $passed, $cart_item_key, $values, $qty ) {
		$merged = Decorchi_Options_Config::merged_for_product( $values['product_id'] );
		if ( empty( $merged['qty']['enabled'] ) ) {
			return $passed;
		}
		$err = Decorchi_Options_Calculator::validate_qty( (int) $qty, $merged['qty'] );
		if ( $err ) {
			wc_add_notice( esc_html( $err ), 'error' );
			return false;
		}
		return $passed;
	}

	public static function order_item_meta( $order_item, $cart_item_key, $values, $order ) {
		if ( empty( $values['dcopt_sel'] ) ) {
			return;
		}
		$merged = Decorchi_Options_Config::merged_for_product( $values['product_id'] );
		foreach ( Decorchi_Options_Calculator::display_lines( $merged, $values['dcopt_sel'] ) as $line ) {
			$order_item->add_meta_data( $line[0], $line[1] );
		}
		foreach ( $merged['fields'] as $f ) {
			if ( 'file' === $f['type'] && isset( $values['dcopt_sel'][ $f['key'] ]['url'] ) ) {
				$order_item->add_meta_data( ( $f['label'] ? $f['label'] : $f['label_en'] ) . ' (URL)', esc_url_raw( $values['dcopt_sel'][ $f['key'] ]['url'] ) );
			}
		}
		$order_item->add_meta_data( '_dcopt_data', wp_json_encode( $values['dcopt_sel'], JSON_UNESCAPED_UNICODE ) );
	}

	public static function order_again( $data, $item, $order ) {
		$json = $item->get_meta( '_dcopt_data', true );
		$sel  = is_string( $json ) ? json_decode( $json, true ) : null;
		if ( is_array( $sel ) ) {
			$data['dcopt_sel'] = $sel;
			$data['dcopt_key'] = md5( wp_json_encode( $sel ) );
		}
		return $data;
	}
}
