<?php
namespace Decorchi\Core\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product conversion fields and frontend block.
 *
 * Adds practical buying information to product pages:
 * material, lead time, customization, wholesale minimum and packaging.
 */
class Conversion {

	const META_MATERIAL      = '_dc_product_material';
	const META_LEAD_TIME     = '_dc_product_lead_time';
	const META_CUSTOMIZATION = '_dc_product_customization';
	const META_BULK_MIN      = '_dc_product_bulk_min';
	const META_PACKAGING     = '_dc_product_packaging';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'admin_fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save_fields' ) );

		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'render_frontend' ), 24 );
	}

	/**
	 * Product admin fields.
	 *
	 * @return void
	 */
	public static function admin_fields() {
		echo '<div class="options_group">';

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_MATERIAL,
				'label'       => __( 'Decorchi material', 'decorchi-core' ),
				'placeholder' => __( 'مثلاً MDF خام، چوب روس، پلای‌وود', 'decorchi-core' ),
				'desc_tip'    => true,
				'description' => __( 'Shown on the product page as a buying detail.', 'decorchi-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_LEAD_TIME,
				'label'       => __( 'Decorchi lead time', 'decorchi-core' ),
				'placeholder' => __( 'مثلاً آماده‌سازی ۲ تا ۴ روز کاری', 'decorchi-core' ),
				'desc_tip'    => true,
				'description' => __( 'Production or preparation time.', 'decorchi-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_CUSTOMIZATION,
				'label'       => __( 'Decorchi customization', 'decorchi-core' ),
				'placeholder' => __( 'مثلاً امکان حکاکی متن و لوگو', 'decorchi-core' ),
				'desc_tip'    => true,
				'description' => __( 'Customization note shown on the product page.', 'decorchi-core' ),
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_BULK_MIN,
				'label'       => __( 'Decorchi wholesale minimum', 'decorchi-core' ),
				'placeholder' => __( 'مثلاً سفارش عمده از ۲۰ عدد', 'decorchi-core' ),
				'desc_tip'    => true,
				'description' => __( 'B2B or wholesale minimum order note.', 'decorchi-core' ),
			)
		);

		woocommerce_wp_textarea_input(
			array(
				'id'          => self::META_PACKAGING,
				'label'       => __( 'Decorchi packaging note', 'decorchi-core' ),
				'placeholder' => __( 'مثلاً امکان بسته‌بندی هدیه یا پک سازمانی وجود دارد.', 'decorchi-core' ),
				'desc_tip'    => true,
				'description' => __( 'Optional longer note shown below the product detail cards.', 'decorchi-core' ),
			)
		);

		echo '</div>';
	}

	/**
	 * Save product fields.
	 *
	 * @param \WC_Product $product Product object.
	 * @return void
	 */
	public static function save_fields( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$fields = array(
			self::META_MATERIAL,
			self::META_LEAD_TIME,
			self::META_CUSTOMIZATION,
			self::META_BULK_MIN,
		);

		foreach ( $fields as $field ) {
			$value = isset( $_POST[ $field ] )
				? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
				: '';

			self::save_meta( $product, $field, $value );
		}

		$packaging = isset( $_POST[ self::META_PACKAGING ] )
			? wp_kses_post( wp_unslash( $_POST[ self::META_PACKAGING ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: '';

		self::save_meta( $product, self::META_PACKAGING, $packaging );
	}

	/**
	 * Save or delete product meta.
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $key     Meta key.
	 * @param string      $value   Value.
	 * @return void
	 */
	private static function save_meta( $product, $key, $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			$product->delete_meta_data( $key );
			return;
		}

		$product->update_meta_data( $key, $value );
	}

	/**
	 * Render frontend conversion block.
	 *
	 * @return void
	 */
	public static function render_frontend() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		global $product;

		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$items = array(
			array(
				'label' => __( 'Material', 'decorchi-core' ),
				'value' => $product->get_meta( self::META_MATERIAL ),
			),
			array(
				'label' => __( 'Preparation', 'decorchi-core' ),
				'value' => $product->get_meta( self::META_LEAD_TIME ),
			),
			array(
				'label' => __( 'Customization', 'decorchi-core' ),
				'value' => $product->get_meta( self::META_CUSTOMIZATION ),
			),
			array(
				'label' => __( 'Wholesale', 'decorchi-core' ),
				'value' => $product->get_meta( self::META_BULK_MIN ),
			),
		);

		$items = array_values(
			array_filter(
				$items,
				function ( $item ) {
					return ! empty( $item['value'] );
				}
			)
		);

		$packaging = $product->get_meta( self::META_PACKAGING );

		if ( empty( $items ) && ! $packaging ) {
			return;
		}

		echo '<section class="dc-product-conversion" aria-label="' . esc_attr__( 'Product details', 'decorchi-core' ) . '">';
		echo '<h2 class="dc-product-conversion__title">' . esc_html__( 'Before you order', 'decorchi-core' ) . '</h2>';

		if ( ! empty( $items ) ) {
			echo '<div class="dc-product-conversion__grid">';

			foreach ( $items as $item ) {
				echo '<div class="dc-product-conversion__item">';
				echo '<span class="dc-product-conversion__label">' . esc_html( $item['label'] ) . '</span>';
				echo '<span class="dc-product-conversion__value">' . esc_html( $item['value'] ) . '</span>';
				echo '</div>';
			}

			echo '</div>';
		}

		if ( $packaging ) {
			echo '<div class="dc-product-conversion__note">';
			echo wp_kses_post( wpautop( $packaging ) );
			echo '</div>';
		}

		echo '</section>';
	}
}