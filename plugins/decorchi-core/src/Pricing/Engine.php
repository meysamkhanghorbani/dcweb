<?php
namespace Decorchi\Core\Pricing;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Pricing engine. Order of operations for a product price:
 *   1. base = active WooCommerce price (sale aware)
 *   2. partners: per-product "partner price" replaces the base, if set
 *   3. partner default discount (%) and matching discount rules (personal, group, company, role, everyone)
 *      combined by the stacking policy: best | stack | priority
 *   4. cart rules become negative cart fees when the cart total reaches the minimum
 * Decorchi Options reads the result as its base price, so options and tiers apply on top.
 */
class Engine {

	private static $memo = array();

	public static function init() {
		add_filter( 'woocommerce_product_get_price', array( __CLASS__, 'filter_price' ), 20, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( __CLASS__, 'filter_price' ), 20, 2 );
		add_filter( 'woocommerce_variation_prices_price', array( __CLASS__, 'filter_price' ), 20, 2 );
		add_filter( 'woocommerce_get_variation_prices_hash', array( __CLASS__, 'variation_hash' ), 20, 1 );
		add_filter( 'woocommerce_get_price_html', array( __CLASS__, 'price_html' ), 20, 2 );
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'cart_fees' ), 30 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_saved' ), 30, 4 );
		add_action( 'decorchi_product_card_badges', array( __CLASS__, 'badge' ) );
		add_filter( 'dcopt_can_view_tiers', array( __CLASS__, 'tiers_visible' ) );
		add_filter( 'woocommerce_valid_order_statuses_for_order_again', array( __CLASS__, 'reorder_statuses' ) );
		add_action( 'woocommerce_product_options_pricing', array( __CLASS__, 'partner_price_field' ) );
		add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_partner_price' ) );
	}

	private static function skip() {
		return is_admin() && ! wp_doing_ajax();
	}

	/** @return array raw, final, labels[], percent */
	public static function compute( $base, $product, $uid ) {
		$pid = $product->is_type( 'variation' ) ? $product->get_parent_id() : $product->get_id();
		$mk  = $product->get_id() . '|' . $uid . '|' . $base;
		if ( isset( self::$memo[ $mk ] ) ) {
			return self::$memo[ $mk ];
		}
		$res = array( 'raw' => $base, 'final' => $base, 'labels' => array(), 'percent' => 0 );
		if ( $base <= 0 ) {
			return $res;
		}
		$partner = $uid && Helpers::is_partner( $uid );
		$price   = $base;
		if ( $partner && Settings::get( 'partner_price_field' ) ) {
			$pp = $product->get_meta( '_dc_partner_price', true );
			if ( '' === $pp || null === $pp ) {
				$pp = get_post_meta( $pid, '_dc_partner_price', true );
			}
			if ( '' !== $pp && (float) $pp > 0 ) {
				$price           = (float) $pp;
				$res['labels'][] = __( 'Partner price', 'decorchi-core' );
			}
		}
		$cands = array();
		$dpd   = (float) Settings::get( 'partner_default_discount' );
		if ( $partner && $dpd > 0 ) {
			$cands[] = array( 'type' => 'percent', 'value' => $dpd, 'label' => __( 'Partner discount', 'decorchi-core' ), 'priority' => 5 );
		}
		foreach ( Rules::for_user( $uid, 'product' ) as $r ) {
			if ( Rules::matches_product( $r, $pid ) ) {
				$cands[] = $r;
			}
		}
		if ( $cands ) {
			usort( $cands, function ( $a, $b ) { return $a['priority'] <=> $b['priority']; } );
			$apply = function ( $p, $c ) {
				if ( 'percent' === $c['type'] ) {
					return $p * ( 1 - $c['value'] / 100 );
				}
				if ( 'amount' === $c['type'] ) {
					return max( 0, $p - $c['value'] );
				}
				return (float) $c['value'];
			};
			$policy = Settings::get( 'stacking' );
			if ( 'stack' === $policy ) {
				foreach ( $cands as $c ) {
					$price           = $apply( $price, $c );
					$res['labels'][] = $c['label'];
				}
			} elseif ( 'priority' === $policy ) {
				$price           = $apply( $price, $cands[0] );
				$res['labels'][] = $cands[0]['label'];
			} else {
				$best = $price;
				$lab  = '';
				foreach ( $cands as $c ) {
					$p = $apply( $price, $c );
					if ( $p < $best ) {
						$best = $p;
						$lab  = $c['label'];
					}
				}
				if ( $lab ) {
					$res['labels'][] = $lab;
				}
				$price = $best;
			}
		}
		$res['final']   = max( 0, round( $price, wc_get_price_decimals() ) );
		$res['percent'] = $base > 0 ? max( 0, round( ( 1 - $res['final'] / $base ) * 100 ) ) : 0;
		self::$memo[ $mk ] = $res;
		return $res;
	}

	public static function filter_price( $price, $product ) {
		if ( self::skip() || '' === $price || ! is_numeric( $price ) ) {
			return $price;
		}
		$r = self::compute( (float) $price, $product, get_current_user_id() );
		return (string) $r['final'];
	}

	public static function variation_hash( $hash ) {
		$uid    = get_current_user_id();
		$ids    = wp_list_pluck( Rules::for_user( $uid, 'product' ), 'id' );
		$hash[] = 'dc' . md5( wp_json_encode( array( $uid, $ids, Helpers::is_partner( $uid ), Settings::get( 'partner_default_discount' ), Settings::get( 'stacking' ), (int) get_option( 'dccore_rules_ver', 1 ) ) ) );
		return $hash;
	}

	public static function price_html( $html, $product ) {
		if ( self::skip() || ! Settings::get( 'show_strike' ) || ! ( $product->is_type( 'simple' ) || $product->is_type( 'variation' ) ) ) {
			return $html;
		}
		$raw   = (float) $product->get_price( 'edit' );
		$final = (float) $product->get_price();
		if ( $raw > 0 && $final < $raw - 0.0001 ) {
			$info = self::compute( $raw, $product, get_current_user_id() );
			$lab  = $info['labels'] ? '<small class="dc-price-label">' . esc_html( implode( ' + ', array_unique( $info['labels'] ) ) ) . '</small>' : '';
			return wc_format_sale_price( wc_price( $raw ), wc_price( $final ) ) . $product->get_price_suffix() . $lab;
		}
		return $html;
	}

	public static function badge( $product ) {
		if ( self::skip() || ! $product || ! ( $product->is_type( 'simple' ) || $product->is_type( 'variation' ) ) ) {
			return;
		}
		$raw = (float) $product->get_price( 'edit' );
		if ( $raw > 0 ) {
			$info = self::compute( $raw, $product, get_current_user_id() );
			if ( $info['percent'] >= 1 && ! $product->is_on_sale() ) {
				echo '<span class="dc-badge dc-badge--sale">-' . esc_html( $info['percent'] ) . '%</span>';
			}
		}
	}

	/** Cart rules: the best matching rule becomes a negative fee. */
	public static function cart_fees( $cart ) {
		if ( self::skip() ) {
			return;
		}
		$sub  = (float) $cart->get_subtotal();
		$best = null;
		$amt  = 0;
		foreach ( Rules::for_user( get_current_user_id(), 'cart' ) as $r ) {
			if ( $sub < $r['min_cart'] || $sub <= 0 ) {
				continue;
			}
			$a = 'percent' === $r['type'] ? $sub * $r['value'] / 100 : $r['value'];
			$a = min( $a, $sub );
			if ( $a > $amt ) {
				$amt  = $a;
				$best = $r;
			}
		}
		if ( $best && $amt > 0 ) {
			$cart->add_fee( $best['label'], -round( $amt, wc_get_price_decimals() ), false );
		}
	}

	/** Remember how much this line saved (used by the statistics page). */
	public static function order_item_saved( $item, $cart_item_key, $values, $order ) {
		$p = wc_get_product( ! empty( $values['variation_id'] ) ? $values['variation_id'] : $values['product_id'] );
		if ( ! $p ) {
			return;
		}
		$raw   = (float) $p->get_price( 'edit' );
		$final = (float) $p->get_price();
		if ( $raw > $final ) {
			$item->add_meta_data( '_dc_saved', round( ( $raw - $final ) * (int) $values['quantity'], wc_get_price_decimals() ) );
		}
	}

	public static function tiers_visible( $can ) {
		return 'partners' === Settings::get( 'tiers_visible_to' ) ? Helpers::is_partner() : $can;
	}

	public static function reorder_statuses( $statuses ) {
		$s = (array) Settings::get( 'reorder_statuses' );
		return $s ? $s : $statuses;
	}

	public static function partner_price_field() {
		if ( ! Settings::get( 'partner_price_field' ) ) {
			return;
		}
		woocommerce_wp_text_input(
			array(
				'id'          => '_dc_partner_price',
				'label'       => __( 'Partner price', 'decorchi-core' ) . ' (' . get_woocommerce_currency_symbol() . ')',
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __( 'Used instead of the regular price for approved partners. Leave empty to use the regular price.', 'decorchi-core' ),
			)
		);
	}

	public static function save_partner_price( $post_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by WooCommerce.
		$v = isset( $_POST['_dc_partner_price'] ) ? wc_format_decimal( wp_unslash( $_POST['_dc_partner_price'] ) ) : '';
		update_post_meta( $post_id, '_dc_partner_price', $v );
	}
}
