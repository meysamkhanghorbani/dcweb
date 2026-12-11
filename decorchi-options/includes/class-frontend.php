<?php
/**
 * Product page UI: option fields, quantity/tier box, live summary. Rendered inside the add-to-cart form.
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Frontend {

	private static $rendered = array();

	public static function init() {
		// The Decorchi theme fires this slot inside the form; other themes fall back to the WooCommerce hook.
		add_action( 'decorchi_single_options', array( __CLASS__, 'render' ), 10 );
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render_fallback' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		wp_enqueue_style( 'dcopt-frontend', DCOPT_URL . 'assets/frontend.css', array(), DCOPT_VERSION );
		wp_enqueue_script( 'dcopt-frontend', DCOPT_URL . 'assets/frontend.js', array(), DCOPT_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		wp_localize_script(
			'dcopt-frontend',
			'dcoptCfg',
			array(
				'rest'        => esc_url_raw( rest_url( Decorchi_Options_Rest::NS ) ),
				'restNonce'   => wp_create_nonce( 'wp_rest' ),
				'uploadNonce' => wp_create_nonce( 'dcopt_upload' ),
				'i18n'        => array(
					'uploading' => __( 'Uploading...', 'decorchi-options' ),
					'remove'    => __( 'Remove', 'decorchi-options' ),
					'carton'    => __( 'carton', 'decorchi-options' ),
					'unit'      => __( 'unit', 'decorchi-options' ),
					'more'      => __( 'more to unlock the next price', 'decorchi-options' ),
					'error'     => __( 'Could not update the price. Please try again.', 'decorchi-options' ),
				),
			)
		);
	}

	public static function render_fallback() {
		if ( ! did_action( 'decorchi_single_options' ) ) {
			self::render();
		}
	}

	private static function badge( $type, $price ) {
		if ( 'none' === $type || $price <= 0 ) {
			return '';
		}
		$p = wc_price( $price );
		switch ( $type ) {
			case 'unit_flat':
				return '+' . $p;
			case 'unit_percent':
				return '+' . esc_html( rtrim( rtrim( number_format( $price, 2 ), '0' ), '.' ) ) . '%';
			case 'order_flat':
				return '+' . $p . ' <small>' . esc_html__( 'one-time', 'decorchi-options' ) . '</small>';
			case 'carton_flat':
				return '+' . $p . ' <small>' . esc_html__( 'per carton', 'decorchi-options' ) . '</small>';
			case 'order_percent':
				return '+' . esc_html( rtrim( rtrim( number_format( $price, 2 ), '0' ), '.' ) ) . '% <small>' . esc_html__( 'of order', 'decorchi-options' ) . '</small>';
		}
		return '';
	}

	private static function label( $f ) {
		$out = esc_html( $f['label'] ? $f['label'] : $f['label_en'] );
		if ( $f['label'] && $f['label_en'] ) {
			$out .= ' <small class="dcopt-en">' . esc_html( $f['label_en'] ) . '</small>';
		}
		return $out;
	}

	public static function render() {
		global $product;
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return;
		}
		$pid = $product->get_id();
		if ( isset( self::$rendered[ $pid ] ) ) {
			return;
		}
		$merged = Decorchi_Options_Config::merged_for_product( $pid );
		if ( ! Decorchi_Options_Config::has_config( $merged ) ) {
			return;
		}
		self::$rendered[ $pid ] = true;

		$q    = $merged['qty'];
		$c    = Decorchi_Options_Calculator::constraints( $q );
		$base = Decorchi_Options_Cart::base_price( $pid, 0, 1 );

		$js = array(
			'product' => $pid,
			'qty'     => array(
				'enabled' => ! empty( $q['enabled'] ),
				'mode'    => $c['mode'],
				'pack'    => $c['pack'],
				'min'     => $c['min'],
				'step'    => $c['step'],
				'basis'   => $q['basis'],
			),
			'fields'  => array(),
		);
		foreach ( $merged['fields'] as $f ) {
			$js['fields'][ $f['key'] ] = array( 'type' => $f['type'], 'cond' => $f['condition'] ? array( 'key' => $f['condition']['key'], 'op' => $f['condition']['op'], 'value' => $f['condition']['value'] ) : null );
		}

		echo '<div class="dcopt" data-dcopt="' . esc_attr( wp_json_encode( $js ) ) . '">';
		echo '<input type="hidden" name="dcopt_present" value="1">';

		foreach ( $merged['fields'] as $f ) {
			self::render_field( $f );
		}
		if ( ! empty( $q['enabled'] ) ) {
			self::render_qty( $merged, $c, $base );
		}
		echo '<div class="dcopt-summary" aria-live="polite" hidden>';
		echo '<div class="dcopt-lines"></div>';
		echo '<div class="dcopt-total"><span>' . esc_html__( 'Estimated total', 'decorchi-options' ) . '</span><b class="dcopt-total-val"></b></div>';
		echo '<div class="dcopt-next" hidden><div class="dcopt-bar"><i></i></div><span class="dcopt-next-text"></span></div>';
		echo '<div class="dcopt-errors" role="alert"></div>';
		echo '</div></div>';
	}

	private static function render_field( $f ) {
		$key   = $f['key'];
		$name  = 'dcopt[' . $key . ']';
		$attr  = ' data-field="' . esc_attr( $key ) . '"';
		$req   = $f['required'] ? ' <span class="dcopt-req" aria-hidden="true">*</span>' : '';
		echo '<fieldset class="dcopt-field dcopt-field--' . esc_attr( $f['type'] ) . '"' . $attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '<legend>' . self::label( $f ) . $req . '</legend>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( $f['help'] ) {
			echo '<p class="dcopt-help">' . esc_html( $f['help'] ) . '</p>';
		}
		switch ( $f['type'] ) {
			case 'select':
				echo '<select name="' . esc_attr( $name ) . '"><option value="">' . esc_html__( 'Choose...', 'decorchi-options' ) . '</option>';
				foreach ( $f['choices'] as $c ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $c['id'] ), selected( $c['default'], true, false ), esc_html( ( $c['label'] ? $c['label'] : $c['label_en'] ) . ( 'none' !== $c['price_type'] && $c['price'] > 0 ? ' (+' . wp_strip_all_tags( wc_price( $c['price'] ) ) . ')' : '' ) ) );
				}
				echo '</select>';
				break;
			case 'radio':
			case 'swatch':
			case 'buttons':
			case 'image':
			case 'multi':
				$input = 'multi' === $f['type'] ? 'checkbox' : 'radio';
				$nm    = 'multi' === $f['type'] ? $name . '[]' : $name;
				echo '<div class="dcopt-choices">';
				foreach ( $f['choices'] as $c ) {
					$txt   = $c['label'] ? $c['label'] : $c['label_en'];
					$badge = self::badge( $c['price_type'], $c['price'] );
					$sw    = ( 'swatch' === $f['type'] && $c['color'] ) ? '<i class="dcopt-dot" style="background:' . esc_attr( $c['color'] ) . '"></i>' : '';
					if ( 'image' === $f['type'] && ! empty( $c['image'] ) ) {
						$sw = wp_get_attachment_image( (int) $c['image'], 'thumbnail', false, array( 'class' => 'dcopt-img', 'loading' => 'lazy' ) );
					}
					printf(
						'<label class="dcopt-choice"><input type="%1$s" name="%2$s" value="%3$s"%4$s>%5$s<span>%6$s</span>%7$s</label>',
						esc_attr( $input ),
						esc_attr( $nm ),
						esc_attr( $c['id'] ),
						checked( $c['default'], true, false ),
						$sw, // phpcs:ignore WordPress.Security.EscapeOutput
						esc_html( $txt ),
						$badge ? '<em>' . wp_kses_post( $badge ) . '</em>' : '' // phpcs:ignore WordPress.Security.EscapeOutput
					);
				}
				echo '</div>';
				break;
			case 'checkbox':
				$badge = self::badge( $f['price_type'], $f['price'] );
				printf( '<label class="dcopt-choice"><input type="checkbox" name="%1$s" value="1"><span>%2$s</span>%3$s</label>', esc_attr( $name ), esc_html( $f['help'] ? $f['help'] : __( 'Add', 'decorchi-options' ) ), $badge ? '<em>' . wp_kses_post( $badge ) . '</em>' : '' ); // phpcs:ignore WordPress.Security.EscapeOutput
				break;
			case 'text':
				printf( '<input type="text" name="%s" maxlength="500">', esc_attr( $name ) );
				if ( 'none' !== $f['price_type'] && $f['price'] > 0 ) {
					echo '<em class="dcopt-inline-price">' . wp_kses_post( self::badge( $f['price_type'], $f['price'] ) ) . '</em>';
				}
				break;
			case 'textarea':
				printf( '<textarea name="%s" rows="3" maxlength="500"></textarea>', esc_attr( $name ) );
				break;
			case 'range':
			case 'number':
				$min  = (float) $f['min'];
				$max  = (float) $f['max'] > $min ? (float) $f['max'] : $min + 100;
				$stp  = (float) $f['step'] > 0 ? (float) $f['step'] : 1;
				$dv   = max( $min, min( $max, (float) $f['default_value'] ) );
				if ( 'range' === $f['type'] ) {
					printf( '<div class="dcopt-range"><input type="range" name="%1$s" min="%2$s" max="%3$s" step="%4$s" value="%5$s" data-unit="%6$s"><output>%5$s %6$s</output></div>', esc_attr( $name ), esc_attr( $min ), esc_attr( $max ), esc_attr( $stp ), esc_attr( $dv ), esc_attr( $f['unit'] ) );
				} else {
					printf( '<input type="number" name="%1$s" min="%2$s" max="%3$s" step="%4$s" value="%5$s" inputmode="decimal">', esc_attr( $name ), esc_attr( $min ), esc_attr( $max ), esc_attr( $stp ), esc_attr( $dv ) );
				}
				if ( 'none' !== $f['price_type'] && $f['price'] > 0 ) {
					echo '<em class="dcopt-inline-price">' . wp_kses_post( self::badge( $f['price_type'], $f['price'] ) ) . ' / ' . esc_html( $f['unit'] ? $f['unit'] : '1' ) . '</em>';
				}
				break;
			case 'file':
				printf(
					'<div class="dcopt-drop"><input type="file" accept=".png,.jpg,.jpeg,.webp,.pdf" class="dcopt-file"><input type="hidden" name="%s" value="" class="dcopt-token"><span class="dcopt-drop-text">%s</span><span class="dcopt-file-name"></span></div>',
					esc_attr( $name ),
					esc_html__( 'Drop or choose your file (PNG, JPG, WebP, PDF)', 'decorchi-options' )
				);
				if ( 'none' !== $f['price_type'] && $f['price'] > 0 ) {
					echo '<em class="dcopt-inline-price">' . wp_kses_post( self::badge( $f['price_type'], $f['price'] ) ) . '</em>';
				}
				break;
		}
		echo '</fieldset>';
	}

	private static function render_qty( $merged, $c, $base ) {
		$q      = $merged['qty'];
		$ladder = Decorchi_Options_Calculator::ladder( $merged, $base );
		echo '<fieldset class="dcopt-field dcopt-qty"><legend>' . esc_html__( 'Quantity', 'decorchi-options' ) . ' <small class="dcopt-en">Quantity</small></legend>';
		if ( 'both' === $q['sell_mode'] ) {
			echo '<div class="dcopt-units"><label><input type="radio" name="dcopt_unit" value="unit" checked><span>' . esc_html__( 'Units', 'decorchi-options' ) . '</span></label><label><input type="radio" name="dcopt_unit" value="carton"><span>' . esc_html__( 'Cartons', 'decorchi-options' ) . '</span></label></div>';
		}
		if ( $c['pack'] > 1 ) {
			/* translators: %d: units per carton */
			echo '<p class="dcopt-help">' . esc_html( sprintf( __( 'Each carton contains %d units.', 'decorchi-options' ), $c['pack'] ) ) . '</p>';
		}
		/* translators: %d: minimum units */
		echo '<p class="dcopt-help">' . esc_html( sprintf( __( 'Minimum order: %d units.', 'decorchi-options' ), $c['min'] ) ) . '</p>';
		echo '<div class="dcopt-stepper" hidden><button type="button" data-step="-1" aria-label="-">&minus;</button><input type="number" class="dcopt-cartons" min="1" value="1" inputmode="numeric"><button type="button" data-step="1" aria-label="+">+</button><span class="dcopt-stepper-label">' . esc_html__( 'cartons', 'decorchi-options' ) . '</span></div>';

		if ( $ladder && apply_filters( 'dcopt_can_view_tiers', true, $merged ) ) {
			$unit = 'cartons' === $q['basis'] ? __( 'cartons', 'decorchi-options' ) : __( 'units', 'decorchi-options' );
			echo '<table class="dcopt-ladder"><thead><tr><th>' . esc_html( $unit ) . '</th><th>' . esc_html__( 'Unit price', 'decorchi-options' ) . '</th><th>' . esc_html__( 'Saving', 'decorchi-options' ) . '</th></tr></thead><tbody>';
			foreach ( $ladder as $i => $r ) {
				$range = $r['max'] ? number_format_i18n( $r['min'] ) . ' - ' . number_format_i18n( $r['max'] ) : number_format_i18n( $r['min'] ) . '+';
				$tier_idx = ( $ladder[0]['min'] > 1 || $merged['qty']['tiers'][0]['min'] > 1 ) ? $i - 1 : $i;
				echo '<tr data-tier="' . esc_attr( $tier_idx ) . '"><td>' . esc_html( $range ) . '</td><td>' . wp_kses_post( wc_price( $r['price'] ) ) . '</td><td>' . ( $r['off'] ? esc_html( $r['off'] ) . '%' : '&mdash;' ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</fieldset>';
	}
}
