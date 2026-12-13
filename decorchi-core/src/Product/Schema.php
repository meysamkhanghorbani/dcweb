<?php
namespace Decorchi\Core\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product structured data enrichment.
 *
 * Important:
 * We do NOT print a second Product JSON-LD block. WooCommerce already
 * creates Product structured data, so this class only enriches that
 * existing data through WooCommerce filters.
 */
class Schema {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'woocommerce_structured_data_product', array( __CLASS__, 'enrich_woocommerce_product_schema' ), 20, 2 );
		add_filter( 'wpseo_schema_product', array( __CLASS__, 'enrich_yoast_product_schema' ), 20, 2 );
		add_filter( 'rank_math/snippet/rich_snippet_product_entity', array( __CLASS__, 'enrich_rank_math_product_schema' ), 20, 2 );
	}

	/**
	 * Enrich WooCommerce Product schema.
	 *
	 * @param array       $markup  Existing schema.
	 * @param \WC_Product $product Product object.
	 * @return array
	 */
	public static function enrich_woocommerce_product_schema( $markup, $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return $markup;
		}

		return self::enrich_product_data( $markup, $product );
	}

	/**
	 * Enrich Yoast Product graph node, when Yoast owns schema.
	 *
	 * @param array $data    Product schema data.
	 * @param mixed $context Yoast context.
	 * @return array
	 */
	public static function enrich_yoast_product_schema( $data, $context = null ) {
		unset( $context );

		$product = self::current_product();

		if ( ! $product ) {
			return $data;
		}

		return self::enrich_product_data( $data, $product );
	}

	/**
	 * Enrich Rank Math Product schema node.
	 *
	 * @param array       $entity  Schema entity.
	 * @param \WC_Product $product Product object or mixed value.
	 * @return array
	 */
	public static function enrich_rank_math_product_schema( $entity, $product = null ) {
		if ( ! $product instanceof \WC_Product ) {
			$product = self::current_product();
		}

		if ( ! $product ) {
			return $entity;
		}

		return self::enrich_product_data( $entity, $product );
	}

	/**
	 * Add Decorchi product details to schema array.
	 *
	 * @param array       $data    Schema data.
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private static function enrich_product_data( $data, $product ) {
		$material      = trim( (string) $product->get_meta( Conversion::META_MATERIAL ) );
		$lead_time     = trim( (string) $product->get_meta( Conversion::META_LEAD_TIME ) );
		$customization = trim( (string) $product->get_meta( Conversion::META_CUSTOMIZATION ) );
		$bulk_min      = trim( (string) $product->get_meta( Conversion::META_BULK_MIN ) );
		$packaging     = trim( (string) $product->get_meta( Conversion::META_PACKAGING ) );

		if ( $material ) {
			$data['material'] = wp_strip_all_tags( $material );
		}

		$properties = array();

		if ( $lead_time ) {
			$properties[] = self::property_value( __( 'Preparation time', 'decorchi-core' ), $lead_time );
		}

		if ( $customization ) {
			$properties[] = self::property_value( __( 'Customization', 'decorchi-core' ), $customization );
		}

		if ( $bulk_min ) {
			$properties[] = self::property_value( __( 'Wholesale minimum', 'decorchi-core' ), $bulk_min );
		}

		if ( $packaging ) {
			$properties[] = self::property_value( __( 'Packaging', 'decorchi-core' ), wp_strip_all_tags( $packaging ) );
		}

		if ( ! empty( $properties ) ) {
			if ( empty( $data['additionalProperty'] ) || ! is_array( $data['additionalProperty'] ) ) {
				$data['additionalProperty'] = array();
			}

			$data['additionalProperty'] = array_merge(
				(array) $data['additionalProperty'],
				$properties
			);
		}

		$category_names = self::product_category_names( $product );

		if ( ! empty( $category_names ) && empty( $data['category'] ) ) {
			$data['category'] = implode( '، ', $category_names );
		}

		return $data;
	}

	/**
	 * Build a Schema.org PropertyValue item.
	 *
	 * @param string $name  Property name.
	 * @param string $value Property value.
	 * @return array
	 */
	private static function property_value( $name, $value ) {
		return array(
			'@type' => 'PropertyValue',
			'name'  => wp_strip_all_tags( $name ),
			'value' => wp_strip_all_tags( $value ),
		);
	}

	/**
	 * Current product object.
	 *
	 * @return \WC_Product|null
	 */
	private static function current_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return null;
		}

		global $product;

		if ( $product instanceof \WC_Product ) {
			return $product;
		}

		$id = get_queried_object_id();

		if ( $id && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( $id );

			if ( $product instanceof \WC_Product ) {
				return $product;
			}
		}

		return null;
	}

	/**
	 * Product category names.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	private static function product_category_names( $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return array();
		}

		$names = array();

		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term ) {
				$names[] = $term->name;
			}
		}

		return array_values( array_unique( $names ) );
	}
}