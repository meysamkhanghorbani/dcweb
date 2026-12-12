<?php
/**
 * Pure pricing logic: selection normalizing/validation and price calculation.
 * The same code runs for the live preview (REST) and the cart, so the browser can never set a price.
 *
 * Formula (per cart line):
 *   unit_base  = tier price (fixed | base - x% | base - amount) for the current quantity
 *   unit_price = unit_base + unit_flat + unit_base * unit_percent%
 *   subtotal   = units * unit_price
 *   fees       = order_flat + carton_flat * cartons + order_percent% * subtotal   (each shown as a named cart fee)
 *   total      = subtotal + fees
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Calculator {

	/** Min units, step (units) and pack size derived from the qty block. */
	public static function constraints( $q ) {
		if ( empty( $q['enabled'] ) ) {
			return array( 'min' => 1, 'step' => 1, 'pack' => 1, 'mode' => 'unit' );
		}
		$pack = max( 1, (int) $q['pack_size'] );
		$min  = 'cartons' === $q['moq_unit'] ? (int) $q['moq'] * $pack : (int) $q['moq'];
		$step = max( 1, (int) $q['step'] );
		if ( 'carton' === $q['sell_mode'] ) {
			$step = $pack * $step;
			$min  = (int) ceil( $min / $step ) * $step;
		}
		return array( 'min' => max( 1, $min ), 'step' => $step, 'pack' => $pack, 'mode' => $q['sell_mode'] );
	}

	/** Returns an error message or empty string. */
	public static function validate_qty( $units, $q ) {
		$c = self::constraints( $q );
		if ( $units < $c['min'] ) {
			/* translators: %d: minimum units */
			return sprintf( __( 'Minimum order is %d units.', 'decorchi-options' ), $c['min'] );
		}
		if ( 'carton' === $c['mode'] && 0 !== $units % $c['step'] ) {
			/* translators: %d: units per step */
			return sprintf( __( 'Quantity must be a multiple of %d units (whole cartons).', 'decorchi-options' ), $c['step'] );
		}
		return '';
	}

	/** Is a field visible given raw/normalized values keyed by field key? */
	public static function visible( $field, $values ) {
		if ( empty( $field['condition'] ) ) {
			return true;
		}
		$c   = $field['condition'];
		$key = isset( $c['key'] ) ? $c['key'] : $c['field'];
		$v   = isset( $values[ $key ] ) ? $values[ $key ] : '';
		if ( is_array( $v ) && isset( $v['token'] ) ) {
			$v = $v['token'];
		}
		$list   = array_map( 'strval', (array) $v );
		$filled = (bool) array_filter( $list, function ( $x ) { return '' !== $x && '0' !== $x; } );
		switch ( $c['op'] ) {
			case 'filled':
				return $filled;
			case 'neq':
				return ! in_array( (string) $c['value'], $list, true );
			default:
				return in_array( (string) $c['value'], $list, true );
		}
	}

	/** Look up an uploaded file token (set by the REST upload endpoint). */
	public static function file_from_token( $token ) {
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( strlen( $token ) < 16 ) {
			return null;
		}
		$info = get_transient( 'dcopt_up_' . $token );
		return is_array( $info ) ? array( 'token' => $token, 'name' => $info['name'], 'url' => $info['url'] ) : null;
	}

	/**
	 * Validate raw input against the merged config.
	 *
	 * @return array [ selection (key => ids|string|file), errors[] ]
	 */
	public static function normalize( $merged, $raw ) {
		$raw       = is_array( $raw ) ? $raw : array();
		$selection = array();
		$errors    = array();
		foreach ( $merged['fields'] as $f ) {
			$key = $f['key'];
			if ( ! self::visible( $f, $raw ) ) {
				continue;
			}
			$label = $f['label'] ? $f['label'] : $f['label_en'];
			$val   = isset( $raw[ $key ] ) ? $raw[ $key ] : '';
			$out   = null;
			switch ( $f['type'] ) {
				case 'select':
				case 'radio':
				case 'swatch':
				case 'buttons':
				case 'image':
				case 'multi':
					$ids   = array_map( 'sanitize_key', (array) $val );
					$valid = wp_list_pluck( $f['choices'], 'id' );
					$ids   = array_values( array_intersect( $ids, $valid ) );
					if ( 'multi' !== $f['type'] ) {
						$ids = array_slice( $ids, 0, 1 );
					}
					$out = $ids ? $ids : null;
					break;
				case 'range':
				case 'number':
					if ( '' !== trim( (string) ( is_array( $val ) ? '' : $val ) ) ) {
						$min = (float) $f['min'];
						$max = (float) $f['max'] > $min ? (float) $f['max'] : $min + 100;
						$stp = (float) $f['step'] > 0 ? (float) $f['step'] : 1;
						$n   = max( $min, min( $max, Decorchi_Options_Config::num( $val ) ) );
						$n   = $min + round( ( $n - $min ) / $stp ) * $stp;
						$out = (string) round( min( $max, $n ), 4 );
					}
					break;
				case 'checkbox':
					$out = ! empty( $val ) && '0' !== $val ? array( '1' ) : null;
					break;
				case 'text':
				case 'textarea':
					$s   = 'text' === $f['type'] ? sanitize_text_field( (string) $val ) : sanitize_textarea_field( (string) $val );
					$out = '' !== trim( $s ) ? mb_substr( $s, 0, 500 ) : null;
					break;
				case 'file':
					if ( '' !== (string) $val ) {
						$file = self::file_from_token( is_array( $val ) ? ( isset( $val['token'] ) ? $val['token'] : '' ) : $val );
						if ( $file ) {
							$out = $file;
						} else {
							/* translators: %s: field label */
							$errors[] = sprintf( __( 'The uploaded file for "%s" is invalid or expired. Please upload it again.', 'decorchi-options' ), $label );
						}
					}
					break;
			}
			if ( null === $out ) {
				if ( $f['required'] ) {
					/* translators: %s: field label */
					$errors[] = sprintf( __( '"%s" is required.', 'decorchi-options' ), $label );
				}
				continue;
			}
			$selection[ $key ] = $out;
		}
		return array( $selection, $errors );
	}

	/** Price items for the selected options, read from the CURRENT config (not from stored prices). */
	public static function price_items( $merged, $selection ) {
		$items = array();
		foreach ( $merged['fields'] as $f ) {
			$key = $f['key'];
			if ( ! isset( $selection[ $key ] ) || ! self::visible( $f, $selection ) ) {
				continue;
			}
			$field_label = $f['fee_label'] ? $f['fee_label'] : ( $f['label'] ? $f['label'] : $f['label_en'] );
			if ( in_array( $f['type'], Decorchi_Options_Config::CHOICE_TYPES, true ) ) {
				foreach ( $f['choices'] as $c ) {
					if ( in_array( $c['id'], (array) $selection[ $key ], true ) && 'none' !== $c['price_type'] && $c['price'] > 0 ) {
						$items[] = array( 'label' => $c['label'] ? $c['label'] : $c['label_en'], 'type' => $c['price_type'], 'price' => $c['price'], 'taxable' => $f['taxable'] );
					}
				}
			} elseif ( 'none' !== $f['price_type'] && $f['price'] > 0 ) {
				$items[] = array( 'label' => $field_label, 'type' => $f['price_type'], 'price' => $f['price'] * ( in_array( $f['type'], array( 'range', 'number' ), true ) ? (float) $selection[ $key ] : 1 ), 'taxable' => $f['taxable'] );
			}
		}
		return $items;
	}

	/** Human readable [label, value] lines for cart, order and emails. */
	public static function display_lines( $merged, $selection ) {
		$lines = array();
		foreach ( $merged['fields'] as $f ) {
			$key = $f['key'];
			if ( ! isset( $selection[ $key ] ) ) {
				continue;
			}
			$label = $f['label'] ? $f['label'] : $f['label_en'];
			$v     = $selection[ $key ];
			if ( in_array( $f['type'], Decorchi_Options_Config::CHOICE_TYPES, true ) ) {
				$names = array();
				foreach ( $f['choices'] as $c ) {
					if ( in_array( $c['id'], (array) $v, true ) ) {
						$names[] = $c['label'] ? $c['label'] : $c['label_en'];
					}
				}
				$text = implode( '، ', $names );
			} elseif ( 'checkbox' === $f['type'] ) {
				$text = __( 'Yes', 'decorchi-options' );
			} elseif ( in_array( $f['type'], array( 'range', 'number' ), true ) ) {
				$text = $v . ( $f['unit'] ? ' ' . $f['unit'] : '' );
			} elseif ( 'file' === $f['type'] ) {
				$text = $v['name'];
			} else {
				$text = (string) $v;
			}
			$lines[] = array( $label, $text );
		}
		return $lines;
	}

	/** Index of the tier that applies for a basis value (-1 = base price). */
	public static function tier_index( $q, $basis_value ) {
		$idx = -1;
		foreach ( $q['tiers'] as $i => $t ) {
			if ( $basis_value >= $t['min'] ) {
				$idx = $i;
			}
		}
		return $idx;
	}

	public static function tier_unit_price( $tier, $base ) {
		if ( ! $tier ) {
			return $base;
		}
		switch ( $tier['type'] ) {
			case 'fixed':
				return (float) $tier['value'];
			case 'amount_off':
				return max( 0, $base - $tier['value'] );
			default:
				return $base * ( 1 - $tier['value'] / 100 );
		}
	}

	/**
	 * Calculate a line.
	 *
	 * @param array $merged    Merged config.
	 * @param float $base      Base unit price (already role/sale adjusted by WooCommerce and other plugins).
	 * @param int   $units     Quantity in units.
	 * @param array $selection Normalized selection.
	 */
	public static function calculate( $merged, $base, $units, $selection ) {
		$dec    = wc_get_price_decimals();
		$q      = $merged['qty'];
		$units  = max( 1, (int) $units );
		$pack   = ! empty( $q['enabled'] ) ? max( 1, (int) $q['pack_size'] ) : 1;
		$cartons_exact = $units / $pack;
		$cartons_full  = (int) floor( $cartons_exact );
		$cartons_pay   = max( 1, (int) ceil( $cartons_exact ) );
		$basis_value   = ( ! empty( $q['enabled'] ) && 'cartons' === $q['basis'] ) ? $cartons_full : $units;

		$tiers = ! empty( $q['enabled'] ) ? $q['tiers'] : array();
		$q2    = array( 'tiers' => $tiers );
		$ti    = self::tier_index( $q2, $basis_value );
		$tier  = $ti >= 0 ? $tiers[ $ti ] : null;
		$unit_base = self::tier_unit_price( $tier, (float) $base );

		$adjust = 0.0;
		$adjust_lines = array();
		$fees   = array();
		$items  = self::price_items( $merged, $selection );
		foreach ( $items as $it ) {
			if ( 'unit_flat' === $it['type'] ) {
				$adjust += $it['price'];
				$adjust_lines[] = array( 'label' => $it['label'], 'per_unit' => $it['price'] );
			} elseif ( 'unit_percent' === $it['type'] ) {
				$amt     = $unit_base * $it['price'] / 100;
				$adjust += $amt;
				$adjust_lines[] = array( 'label' => $it['label'], 'per_unit' => $amt );
			}
		}
		$unit_price = max( 0, $unit_base + $adjust );
		$subtotal   = $units * $unit_price;
		foreach ( $items as $it ) {
			$amt = 0;
			if ( 'order_flat' === $it['type'] ) {
				$amt = $it['price'];
			} elseif ( 'carton_flat' === $it['type'] ) {
				$amt = $it['price'] * $cartons_pay;
			} elseif ( 'order_percent' === $it['type'] ) {
				$amt = $subtotal * $it['price'] / 100;
			}
			if ( $amt > 0 ) {
				$fees[] = array( 'label' => $it['label'], 'amount' => round( $amt, $dec ), 'taxable' => $it['taxable'], 'type' => $it['type'] );
			}
		}
		$fees_total = array_sum( wp_list_pluck( $fees, 'amount' ) );

		$next = null;
		if ( ! empty( $q['enabled'] ) && isset( $tiers[ $ti + 1 ] ) ) {
			$nt   = $tiers[ $ti + 1 ];
			$next = array(
				'min'       => $nt['min'],
				'remaining' => max( 0, $nt['min'] - $basis_value ),
				'basis'     => $q['basis'],
				'unit_price' => self::tier_unit_price( $nt, (float) $base ) + $adjust,
				'from'      => $tier ? $tier['min'] : 1,
			);
		}
		return array(
			'units'      => $units,
			'cartons'    => $cartons_pay,
			'pack'       => $pack,
			'tier_index' => $ti,
			'tier'       => $tier,
			'base'       => (float) $base,
			'unit_base'  => $unit_base,
			'unit_price' => $unit_price,
			'adjust'     => $adjust_lines,
			'subtotal'   => round( $subtotal, $dec ),
			'fees'       => $fees,
			'fees_total' => $fees_total,
			'total'      => round( $subtotal + $fees_total, $dec ),
			'next'       => $next,
		);
	}

	/** Ladder rows for display: [min, max, unit_price, off_percent]. */
	public static function ladder( $merged, $base ) {
		$q = $merged['qty'];
		if ( empty( $q['enabled'] ) || empty( $q['tiers'] ) ) {
			return array();
		}
		$rows  = array();
		$tiers = $q['tiers'];
		$start = $tiers[0]['min'] > 1 ? array( array( 'min' => 1, 'type' => 'none', 'value' => 0 ) ) : array();
		$all   = array_merge( $start, $tiers );
		foreach ( $all as $i => $t ) {
			$price = 'none' === $t['type'] ? (float) $base : self::tier_unit_price( $t, (float) $base );
			$rows[] = array(
				'min'   => $t['min'],
				'max'   => isset( $all[ $i + 1 ] ) ? $all[ $i + 1 ]['min'] - 1 : null,
				'price' => $price,
				'off'   => $base > 0 ? max( 0, round( ( 1 - $price / $base ) * 100 ) ) : 0,
			);
		}
		return $rows;
	}
}
