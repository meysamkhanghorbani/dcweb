<?php
namespace Decorchi\Core\Pricing;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Decorchi pricing engine.
 *
 * Pricing order:
 * 1. Active WooCommerce price.
 * 2. Partner price for the variation or parent product.
 * 3. Default partner discount and matching product rules.
 * 4. Cart discount rules.
 */
class Engine {

	/**
	 * Price calculation cache for the current request.
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * Cart-level cache for the current request.
	 *
	 * Protects against duplicate cart fee calculations when AJAX,
	 * Cart Block and Checkout Block each recalculate the cart.
	 *
	 * @var array
	 */
	private static $cart_cache = array();

	/**
	 * Register WooCommerce hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter(
			'woocommerce_product_get_price',
			array( __CLASS__, 'filter_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_product_variation_get_price',
			array( __CLASS__, 'filter_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_variation_prices_price',
			array( __CLASS__, 'filter_price' ),
			20,
			2
		);

		add_filter(
			'woocommerce_get_variation_prices_hash',
			array( __CLASS__, 'variation_hash' ),
			20,
			1
		);

		add_filter(
			'woocommerce_get_price_html',
			array( __CLASS__, 'price_html' ),
			20,
			2
		);

		add_action(
			'woocommerce_cart_calculate_fees',
			array( __CLASS__, 'cart_fees' ),
			30
		);

		add_action(
			'woocommerce_checkout_create_order_line_item',
			array( __CLASS__, 'order_item_saved' ),
			30,
			4
		);

		add_action(
			'woocommerce_checkout_create_order',
			array( __CLASS__, 'store_order_discount' ),
			20,
			2
		);

		add_action(
			'decorchi_product_card_badges',
			array( __CLASS__, 'badge' )
		);

		add_filter(
			'dcopt_can_view_tiers',
			array( __CLASS__, 'tiers_visible' )
		);

		add_filter(
			'woocommerce_valid_order_statuses_for_order_again',
			array( __CLASS__, 'reorder_statuses' )
		);

		add_action(
			'woocommerce_product_options_pricing',
			array( __CLASS__, 'partner_price_field' )
		);

		add_action(
			'woocommerce_process_product_meta',
			array( __CLASS__, 'save_partner_price' )
		);

		add_action(
			'woocommerce_variation_options_pricing',
			array( __CLASS__, 'variation_partner_price_field' ),
			10,
			3
		);

		add_action(
			'woocommerce_save_product_variation',
			array( __CLASS__, 'save_variation_partner_price' ),
			10,
			2
		);
	}

	/**
	 * Determine whether frontend pricing should be skipped.
	 *
	 * @return bool
	 */
	private static function skip() {
		return is_admin() && ! wp_doing_ajax();
	}

	/**
	 * Clear request-level price calculations.
	 *
	 * @return void
	 */
	public static function clear_memo() {
		self::$memo       = array();
		self::$cart_cache = array();
	}

	/**
	 * Normalize a monetary result.
	 *
	 * @param mixed $price Price value.
	 * @return float
	 */
	private static function normalize_price( $price ) {
		$price = is_numeric( $price ) ? (float) $price : 0.0;

		if ( function_exists( 'is_finite' ) && ! is_finite( $price ) ) {
			$price = 0.0;
		}

		return max(
			0,
			round( $price, wc_get_price_decimals() )
		);
	}

	/**
	 * Sanitize a submitted WooCommerce price.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	private static function sanitize_partner_price( $value ) {
		$value = wc_format_decimal(
			wp_unslash( $value ),
			wc_get_price_decimals()
		);

		if ( '' === $value || ! is_numeric( $value ) || (float) $value <= 0 ) {
			return '';
		}

		return (string) $value;
	}

	/**
	 * Return the partner price configured for a product.
	 *
	 * @param \WC_Product $product Product object.
	 * @return float|null
	 */
	private static function get_partner_price( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}

		$partner_price = $product->get_meta(
			'_dc_partner_price',
			true,
			'edit'
		);

		if (
			( '' === $partner_price || null === $partner_price ) &&
			$product->is_type( 'variation' )
		) {
			$parent_id = $product->get_parent_id();

			if ( $parent_id ) {
				$partner_price = get_post_meta(
					$parent_id,
					'_dc_partner_price',
					true
				);
			}
		}

		if (
			'' === $partner_price ||
			null === $partner_price ||
			! is_numeric( $partner_price ) ||
			(float) $partner_price <= 0
		) {
			return null;
		}

		return (float) $partner_price;
	}

	/**
	 * Apply one discount rule to a price.
	 *
	 * @param float $price Current price.
	 * @param array $rule  Discount rule.
	 * @return float
	 */
	private static function apply_rule( $price, $rule ) {
		$price = max( 0, (float) $price );
		$value = isset( $rule['value'] )
			? max( 0, (float) $rule['value'] )
			: 0;

		switch ( isset( $rule['type'] ) ? $rule['type'] : '' ) {
			case 'percent':
				$value = min( 100, $value );

				return max(
					0,
					$price * ( 1 - $value / 100 )
				);

			case 'amount':
				return max( 0, $price - $value );

			case 'fixed':
				return min( $price, $value );

			default:
				return $price;
		}
	}

	/**
	 * Apply one cart rule to a running subtotal.
	 *
	 * Fixed cart prices are not supported; sanitize normalises them to
	 * "amount off" at rule level.
	 *
	 * @param float $subtotal Running subtotal.
	 * @param array $rule     Cart discount rule.
	 * @return float Discount amount to apply at this step.
	 */
	private static function cart_rule_amount( $subtotal, $rule ) {
		$subtotal = max( 0, (float) $subtotal );
		$value    = isset( $rule['value'] )
			? max( 0, (float) $rule['value'] )
			: 0;

		$type = isset( $rule['type'] ) ? $rule['type'] : '';

		$amount = 'percent' === $type
			? $subtotal * min( 100, $value ) / 100
			: $value;

		return max( 0, min( $amount, $subtotal ) );
	}

	/**
	 * Calculate final product price.
	 *
	 * @param float       $base    Original WooCommerce price.
	 * @param \WC_Product $product Product object.
	 * @param int         $uid     WordPress user ID.
	 * @return array
	 */
	public static function compute( $base, $product, $uid ) {
		$base = is_numeric( $base ) ? (float) $base : 0.0;
		$uid  = absint( $uid );

		$result = array(
			'raw'     => $base,
			'final'   => $base,
			'labels'  => array(),
			'percent' => 0,
		);

		if ( ! $product instanceof \WC_Product || $base <= 0 ) {
			return $result;
		}

		$product_id = $product->get_id();
		$parent_id  = $product->is_type( 'variation' )
			? $product->get_parent_id()
			: $product_id;

		$rules_version = (int) get_option(
			'dccore_rules_ver',
			1
		);

		$partner_meta = $product->get_meta(
			'_dc_partner_price',
			true,
			'edit'
		);

		$parent_partner_meta = '';

		if ( $parent_id && $parent_id !== $product_id ) {
			$parent_partner_meta = get_post_meta(
				$parent_id,
				'_dc_partner_price',
				true
			);
		}

		$memo_key = implode(
			'|',
			array(
				$product_id,
				$parent_id,
				$uid,
				wc_format_decimal(
					$base,
					wc_get_price_decimals()
				),
				$partner_meta,
				$parent_partner_meta,
				$rules_version,
				(string) Settings::get( 'stacking' ),
				(string) Settings::get( 'partner_default_discount' ),
				(string) Settings::get( 'partner_price_field' ),
			)
		);

		if ( isset( self::$memo[ $memo_key ] ) ) {
			return self::$memo[ $memo_key ];
		}

		$is_partner = $uid > 0 && Helpers::is_partner( $uid );
		$price      = $base;

		if (
			$is_partner &&
			Settings::get( 'partner_price_field' )
		) {
			$partner_price = self::get_partner_price( $product );

			if ( null !== $partner_price ) {
				$price              = $partner_price;
				$result['labels'][] = __(
					'Partner price',
					'decorchi-core'
				);
			}
		}

		$candidates = array();

		$default_discount = min(
			100,
			max(
				0,
				(float) Settings::get(
					'partner_default_discount'
				)
			)
		);

		if ( $is_partner && $default_discount > 0 ) {
			$candidates[] = array(
				'type'     => 'percent',
				'value'    => $default_discount,
				'label'    => __(
					'Partner discount',
					'decorchi-core'
				),
				'priority' => 5,
			);
		}

		foreach ( Rules::for_user( $uid, 'product' ) as $rule ) {
			if ( Rules::matches_product( $rule, $parent_id ) ) {
				$candidates[] = $rule;
			}
		}

		if ( $candidates ) {
			$candidates = self::sort_candidates( $candidates );

			$policy = Settings::get( 'stacking' );

			if ( 'stack' === $policy ) {
				foreach ( $candidates as $candidate ) {
					$new_price = self::apply_rule(
						$price,
						$candidate
					);

					if ( $new_price < $price ) {
						$price = $new_price;

						if ( ! empty( $candidate['label'] ) ) {
							$result['labels'][] = $candidate['label'];
						}
					}
				}
			} elseif ( 'priority' === $policy ) {
				$candidate = reset( $candidates );

				$new_price = self::apply_rule(
					$price,
					$candidate
				);

				if ( $new_price < $price ) {
					$price = $new_price;

					if ( ! empty( $candidate['label'] ) ) {
						$result['labels'][] = $candidate['label'];
					}
				}
			} else {
				$best_price = $price;
				$best_label = '';

				foreach ( $candidates as $candidate ) {
					$candidate_price = self::apply_rule(
						$price,
						$candidate
					);

					if ( $candidate_price < $best_price ) {
						$best_price = $candidate_price;
						$best_label = ! empty( $candidate['label'] )
							? $candidate['label']
							: '';
					}
				}

				$price = $best_price;

				if ( $best_label ) {
					$result['labels'][] = $best_label;
				}
			}
		}

		$result['final'] = self::normalize_price( $price );

		$result['percent'] = $base > 0
			? max(
				0,
				min(
					100,
					(int) round(
						( 1 - $result['final'] / $base ) * 100
					)
				)
			)
			: 0;

		$result['labels'] = array_values(
			array_unique(
				array_filter(
					array_map(
						'sanitize_text_field',
						$result['labels']
					)
				)
			)
		);

		self::$memo[ $memo_key ] = $result;

		return $result;
	}

	/**
	 * Sort candidate rules by priority, then id.
	 *
	 * @param array $candidates Rules.
	 * @return array
	 */
	private static function sort_candidates( $candidates ) {
		usort(
			$candidates,
			static function ( $first, $second ) {
				$first_priority = isset( $first['priority'] )
					? (int) $first['priority']
					: 10;

				$second_priority = isset( $second['priority'] )
					? (int) $second['priority']
					: 10;

				if ( $first_priority === $second_priority ) {
					$first_id = isset( $first['id'] )
						? (int) $first['id']
						: 0;

					$second_id = isset( $second['id'] )
						? (int) $second['id']
						: 0;

					return $first_id <=> $second_id;
				}

				return $first_priority <=> $second_priority;
			}
		);

		return $candidates;
	}

	/**
	 * Filter simple and variation prices.
	 *
	 * @param mixed       $price   Product price.
	 * @param \WC_Product $product Product object.
	 * @return mixed
	 */
	public static function filter_price( $price, $product ) {
		if (
			self::skip() ||
			'' === $price ||
			! is_numeric( $price ) ||
			! $product instanceof \WC_Product
		) {
			return $price;
		}

		$result = self::compute(
			(float) $price,
			$product,
			get_current_user_id()
		);

		return (string) $result['final'];
	}

	/**
	 * Add Decorchi pricing data to variation price cache hash.
	 *
	 * @param array $hash Current variation price hash.
	 * @return array
	 */
	public static function variation_hash( $hash ) {
		$user_id = get_current_user_id();
		$rules   = Rules::for_user( $user_id, 'product' );
		$ids     = wp_list_pluck( $rules, 'id' );

		$hash[] = 'dc' . md5(
			wp_json_encode(
				array(
					'user_id'                  => $user_id,
					'rule_ids'                 => array_map(
						'absint',
						$ids
					),
					'is_partner'               => Helpers::is_partner(
						$user_id
					),
					'partner_default_discount' => Settings::get(
						'partner_default_discount'
					),
					'partner_price_field'      => Settings::get(
						'partner_price_field'
					),
					'stacking'                 => Settings::get(
						'stacking'
					),
					'rules_version'            => (int) get_option(
						'dccore_rules_ver',
						1
					),
				)
			)
		);

		return $hash;
	}

	/**
	 * Show original and discounted prices.
	 *
	 * @param string      $html    Current price HTML.
	 * @param \WC_Product $product Product object.
	 * @return string
	 */
	public static function price_html( $html, $product ) {
		if (
			self::skip() ||
			! Settings::get( 'show_strike' ) ||
			! $product instanceof \WC_Product ||
			! (
				$product->is_type( 'simple' ) ||
				$product->is_type( 'variation' )
			)
		) {
			return $html;
		}

		$raw   = (float) $product->get_price( 'edit' );
		$final = (float) $product->get_price();

		if ( $raw > 0 && $final < $raw - 0.0001 ) {
			$info = self::compute(
				$raw,
				$product,
				get_current_user_id()
			);

			$label = '';

			if ( ! empty( $info['labels'] ) ) {
				$label = '<small class="dc-price-label">' .
					esc_html(
						implode(
							' + ',
							$info['labels']
						)
					) .
					'</small>';
			}

			return wc_format_sale_price(
				wc_price( $raw ),
				wc_price( $final )
			) . $product->get_price_suffix() . $label;
		}

		return $html;
	}

	/**
	 * Render discount badge.
	 *
	 * @param \WC_Product $product Product object.
	 * @return void
	 */
	public static function badge( $product ) {
		if (
			self::skip() ||
			! $product instanceof \WC_Product ||
			! (
				$product->is_type( 'simple' ) ||
				$product->is_type( 'variation' )
			)
		) {
			return;
		}

		$raw = (float) $product->get_price( 'edit' );

		if ( $raw <= 0 ) {
			return;
		}

		$info = self::compute(
			$raw,
			$product,
			get_current_user_id()
		);

		if (
			$info['percent'] >= 1 &&
			! $product->is_on_sale()
		) {
			echo '<span class="dc-badge dc-badge--sale">-' .
				esc_html( (string) $info['percent'] ) .
				'%</span>';
		}
	}

	/**
	 * Compute cart discount lines for the current cart.
	 *
	 * Returns an array of normalised entries:
	 *   [ 'label' => string, 'amount' => float, 'rule_id' => int ]
	 *
	 * The policy follows the Settings stacking choice.
	 *
	 * @param \WC_Cart $cart   Cart.
	 * @param int      $uid    User ID.
	 * @param string   $policy Stacking policy.
	 * @return array
	 */
	private static function compute_cart_discounts( $cart, $uid, $policy ) {
		$subtotal = (float) $cart->get_subtotal();

		if ( $subtotal <= 0 ) {
			return array();
		}

		$rules = array();

		foreach ( Rules::for_user( $uid, 'cart' ) as $rule ) {
			$minimum = isset( $rule['min_cart'] )
				? max( 0, (float) $rule['min_cart'] )
				: 0;

			if ( $subtotal < $minimum ) {
				continue;
			}

			$rules[] = $rule;
		}

		if ( ! $rules ) {
			return array();
		}

		$rules = self::sort_candidates( $rules );

		if ( 'stack' === $policy ) {
			$running = $subtotal;
			$lines   = array();

			foreach ( $rules as $rule ) {
				if ( $running <= 0 ) {
					break;
				}

				$amount = self::cart_rule_amount( $running, $rule );

				if ( $amount <= 0 ) {
					continue;
				}

				$lines[] = array(
					'label'   => ! empty( $rule['label'] )
						? $rule['label']
						: __( 'Discount', 'decorchi-core' ),
					'amount'  => $amount,
					'rule_id' => isset( $rule['id'] ) ? (int) $rule['id'] : 0,
				);

				$running -= $amount;
			}

			return $lines;
		}

		if ( 'priority' === $policy ) {
			$rule   = reset( $rules );
			$amount = self::cart_rule_amount( $subtotal, $rule );

			if ( $amount <= 0 ) {
				return array();
			}

			return array(
				array(
					'label'   => ! empty( $rule['label'] )
						? $rule['label']
						: __( 'Discount', 'decorchi-core' ),
					'amount'  => $amount,
					'rule_id' => isset( $rule['id'] ) ? (int) $rule['id'] : 0,
				),
			);
		}

		$best = null;

		foreach ( $rules as $rule ) {
			$amount = self::cart_rule_amount( $subtotal, $rule );

			if ( $amount <= 0 ) {
				continue;
			}

			if ( null === $best || $amount > $best['amount'] ) {
				$best = array(
					'label'   => ! empty( $rule['label'] )
						? $rule['label']
						: __( 'Discount', 'decorchi-core' ),
					'amount'  => $amount,
					'rule_id' => isset( $rule['id'] ) ? (int) $rule['id'] : 0,
				);
			}
		}

		return $best ? array( $best ) : array();
	}

	/**
	 * Build a cache key representing the current cart state.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @param int      $uid  User ID.
	 * @return string
	 */
	private static function cart_signature( $cart, $uid ) {
		$items = array();

		foreach ( $cart->get_cart() as $key => $item ) {
			$items[] = array(
				'k' => $key,
				'p' => isset( $item['product_id'] ) ? (int) $item['product_id'] : 0,
				'v' => isset( $item['variation_id'] ) ? (int) $item['variation_id'] : 0,
				'q' => isset( $item['quantity'] ) ? (int) $item['quantity'] : 0,
				't' => isset( $item['line_subtotal'] ) ? (float) $item['line_subtotal'] : 0,
			);
		}

		return md5(
			wp_json_encode(
				array(
					'uid'      => $uid,
					'subtotal' => (float) $cart->get_subtotal(),
					'items'    => $items,
					'stacking' => Settings::get( 'stacking' ),
					'ver'      => (int) get_option( 'dccore_rules_ver', 1 ),
				)
			)
		);
	}

	/**
	 * Decide whether cart discounts should be taxable and at what rate.
	 *
	 * Rate is weighted by taxable line subtotals.
	 *
	 * @param \WC_Cart $cart Cart.
	 * @return array { bool $taxable, string $tax_class }
	 */
	private static function cart_tax_profile( $cart ) {
		$taxable_total = 0.0;
		$total         = 0.0;
		$classes       = array();

		foreach ( $cart->get_cart() as $item ) {
			$line_subtotal = isset( $item['line_subtotal'] )
				? (float) $item['line_subtotal']
				: 0;

			$total += $line_subtotal;

			$product = isset( $item['data'] ) ? $item['data'] : null;

			if (
				$product instanceof \WC_Product &&
				$product->is_taxable() &&
				$line_subtotal > 0
			) {
				$taxable_total               += $line_subtotal;
				$tax_class                    = $product->get_tax_class();
				$classes[ $tax_class ]        = isset( $classes[ $tax_class ] )
					? $classes[ $tax_class ] + $line_subtotal
					: $line_subtotal;
			}
		}

		if ( $taxable_total <= 0 || ! wc_tax_enabled() ) {
			return array(
				'taxable'   => false,
				'tax_class' => '',
			);
		}

		arsort( $classes );
		$dominant_class = (string) key( $classes );

		return array(
			'taxable'   => $taxable_total >= $total * 0.5,
			'tax_class' => $dominant_class,
		);
	}

	/**
	 * Apply cart rules as negative fees.
	 *
	 * @param \WC_Cart $cart WooCommerce cart.
	 * @return void
	 */
	public static function cart_fees( $cart ) {
		if (
			self::skip() ||
			! $cart instanceof \WC_Cart
		) {
			return;
		}

		$uid       = get_current_user_id();
		$signature = self::cart_signature( $cart, $uid );

		if ( isset( self::$cart_cache[ $signature ] ) ) {
			$lines = self::$cart_cache[ $signature ];
		} else {
			$policy = Settings::get( 'stacking' );
			$lines  = self::compute_cart_discounts(
				$cart,
				$uid,
				$policy
			);

			self::$cart_cache[ $signature ] = $lines;
		}

		if ( ! $lines ) {
			return;
		}

		$tax_profile = self::cart_tax_profile( $cart );
		$total       = 0.0;

		foreach ( $lines as $line ) {
			$amount = self::normalize_price( $line['amount'] );

			if ( $amount <= 0 ) {
				continue;
			}

			$cart->add_fee(
				$line['label'],
				-$amount,
				$tax_profile['taxable'],
				$tax_profile['taxable'] ? $tax_profile['tax_class'] : ''
			);

			$total += $amount;
		}

		if ( $total > 0 ) {
			$cart->cart_contents_total = max(
				0,
				(float) $cart->cart_contents_total
			);
		}
	}

	/**
	 * Save per-line savings for product rule discounts.
	 *
	 * @param \WC_Order_Item_Product $item          Order item.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item values.
	 * @param \WC_Order              $order         Order.
	 * @return void
	 */
	public static function order_item_saved(
		$item,
		$cart_item_key,
		$values,
		$order
	) {
		unset( $cart_item_key, $order );

		$product_id = ! empty( $values['variation_id'] )
			? absint( $values['variation_id'] )
			: absint( $values['product_id'] );

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return;
		}

		$raw      = (float) $product->get_price( 'edit' );
		$final    = (float) $product->get_price();
		$quantity = isset( $values['quantity'] )
			? max( 0, (int) $values['quantity'] )
			: 0;

		if ( $raw > $final && $quantity > 0 ) {
			$item->add_meta_data(
				'_dc_saved',
				self::normalize_price(
					( $raw - $final ) * $quantity
				)
			);
		}
	}

	/**
	 * Record total cart discount on the order for reporting.
	 *
	 * @param \WC_Order $order Order.
	 * @param array     $data  Checkout data.
	 * @return void
	 */
	public static function store_order_discount( $order, $data ) {
		unset( $data );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$total = 0.0;

		foreach ( $order->get_fees() as $fee ) {
			$amount = (float) $fee->get_total();

			if ( $amount < 0 ) {
				$total += abs( $amount );
			}
		}

		if ( $total > 0 ) {
			$order->update_meta_data(
				'_dc_cart_discount',
				self::normalize_price( $total )
			);
		}
	}

	/**
	 * Restrict quantity pricing tiers when configured.
	 *
	 * @param bool $can Current visibility.
	 * @return bool
	 */
	public static function tiers_visible( $can ) {
		if ( ! $can ) {
			return false;
		}

		return \Decorchi\Core\Domain\Access::can( 'tier_table' );
	}

	/**
	 * Return statuses allowed for ordering again.
	 *
	 * @param array $statuses Existing statuses.
	 * @return array
	 */
	public static function reorder_statuses( $statuses ) {
		$selected = (array) Settings::get( 'reorder_statuses' );

		return $selected ? $selected : $statuses;
	}

	/**
	 * Add partner price field to simple/parent product pricing.
	 *
	 * @return void
	 */
	public static function partner_price_field() {
		if ( ! Settings::get( 'partner_price_field' ) ) {
			return;
		}

		woocommerce_wp_text_input(
			array(
				'id'          => '_dc_partner_price',
				'label'       => __(
					'Partner price',
					'decorchi-core'
				) . ' (' . get_woocommerce_currency_symbol() . ')',
				'data_type'   => 'price',
				'desc_tip'    => true,
				'description' => __(
					'Used for approved partners. Variations may override this value.',
					'decorchi-core'
				),
			)
		);
	}

	/**
	 * Save simple or parent product partner price.
	 *
	 * @param int $post_id Product ID.
	 * @return void
	 */
	public static function save_partner_price( $post_id ) {
		$post_id = absint( $post_id );

		if (
			! $post_id ||
			! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value = isset( $_POST['_dc_partner_price'] )
			? self::sanitize_partner_price(
				$_POST['_dc_partner_price']
			)
			: '';

		$product = wc_get_product( $post_id );

		if ( ! $product ) {
			return;
		}

		if ( '' === $value ) {
			$product->delete_meta_data( '_dc_partner_price' );
		} else {
			$product->update_meta_data(
				'_dc_partner_price',
				$value
			);
		}

		$product->save_meta_data();

		self::clear_memo();
		self::clear_product_price_cache( $post_id );
	}

	/**
	 * Render independent partner price field for a variation.
	 *
	 * @param int      $loop           Variation row index.
	 * @param array    $variation_data Variation data.
	 * @param \WP_Post $variation      Variation post.
	 * @return void
	 */
	public static function variation_partner_price_field(
		$loop,
		$variation_data,
		$variation
	) {
		unset( $variation_data );

		if (
			! Settings::get( 'partner_price_field' ) ||
			! $variation instanceof \WP_Post
		) {
			return;
		}

		$variation_product = wc_get_product( $variation->ID );

		$value = $variation_product
			? $variation_product->get_meta(
				'_dc_partner_price',
				true,
				'edit'
			)
			: '';

		woocommerce_wp_text_input(
			array(
				'id'            => '_dc_partner_price_' . absint( $loop ),
				'name'          => '_dc_variation_partner_price[' . absint( $loop ) . ']',
				'value'         => $value,
				'label'         => __(
					'Partner price',
					'decorchi-core'
				) . ' (' . get_woocommerce_currency_symbol() . ')',
				'data_type'     => 'price',
				'desc_tip'      => true,
				'description'   => __(
					'Leave empty to inherit the partner price from the parent product.',
					'decorchi-core'
				),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
	}

	/**
	 * Save independent partner price for a variation.
	 *
	 * @param int $variation_id Variation product ID.
	 * @param int $loop         Variation row index.
	 * @return void
	 */
	public static function save_variation_partner_price(
		$variation_id,
		$loop
	) {
		$variation_id = absint( $variation_id );
		$loop         = absint( $loop );

		if (
			! $variation_id ||
			! current_user_can( 'edit_post', $variation_id )
		) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if (
			! isset( $_POST['_dc_variation_partner_price'] ) ||
			! is_array( $_POST['_dc_variation_partner_price'] ) ||
			! array_key_exists(
				$loop,
				$_POST['_dc_variation_partner_price']
			)
		) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$value = self::sanitize_partner_price(
			$_POST['_dc_variation_partner_price'][ $loop ]
		);

		$variation = wc_get_product( $variation_id );

		if (
			! $variation ||
			! $variation->is_type( 'variation' )
		) {
			return;
		}

		if ( '' === $value ) {
			$variation->delete_meta_data(
				'_dc_partner_price'
			);
		} else {
			$variation->update_meta_data(
				'_dc_partner_price',
				$value
			);
		}

		$variation->save_meta_data();

		self::clear_memo();
		self::clear_product_price_cache( $variation_id );

		$parent_id = $variation->get_parent_id();

		if ( $parent_id ) {
			self::clear_product_price_cache( $parent_id );
		}
	}

	/**
	 * Clear WooCommerce price caches for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return void
	 */
	private static function clear_product_price_cache( $product_id ) {
		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return;
		}

		if ( function_exists( 'wc_delete_product_transients' ) ) {
			wc_delete_product_transients( $product_id );
		}

		clean_post_cache( $product_id );
	}
}