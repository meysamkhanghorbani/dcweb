<?php
namespace Decorchi\Core\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Product image alt helper.
 *
 * Fills empty alt text for product featured image and gallery images
 * when a product is saved. Existing alt text is never overwritten.
 */
class ImageAlt {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'maybe_fill_product_image_alt' ), 30 );
	}

	/**
	 * Fill empty alt text for product images.
	 *
	 * @param \WC_Product $product Product object.
	 * @return void
	 */
	public static function maybe_fill_product_image_alt( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		$ids = array();

		$image_id = (int) $product->get_image_id();

		if ( $image_id ) {
			$ids[] = $image_id;
		}

		$gallery_ids = $product->get_gallery_image_ids();

		if ( is_array( $gallery_ids ) ) {
			foreach ( $gallery_ids as $gallery_id ) {
				$gallery_id = (int) $gallery_id;

				if ( $gallery_id ) {
					$ids[] = $gallery_id;
				}
			}
		}

		$ids = array_values( array_unique( array_filter( $ids ) ) );

		if ( empty( $ids ) ) {
			return;
		}

		$base_alt = self::build_alt_text( $product );

		if ( ! $base_alt ) {
			return;
		}

		$count = 1;

		foreach ( $ids as $attachment_id ) {
			$current = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );

			if ( '' !== trim( (string) $current ) ) {
				continue;
			}

			$alt = $base_alt;

			if ( count( $ids ) > 1 ) {
				$alt .= ' - تصویر ' . $count;
			}

			update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );

			$count++;
		}
	}

	/**
	 * Build Persian-friendly product alt text.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function build_alt_text( $product ) {
		$name = trim( wp_strip_all_tags( $product->get_name() ) );

		if ( '' === $name ) {
			return '';
		}

		$parts = array( $name );

		$category = self::primary_category_name( $product );

		if ( $category ) {
			$parts[] = $category;
		}

		$material = trim( (string) $product->get_meta( Conversion::META_MATERIAL ) );

		if ( $material ) {
			$parts[] = wp_strip_all_tags( $material );
		}

		$parts[] = 'دکورچی';

		$parts = array_values(
			array_filter(
				array_map(
					function ( $part ) {
						return trim( preg_replace( '/\s+/', ' ', (string) $part ) );
					},
					$parts
				)
			)
		);

		return implode( ' | ', array_unique( $parts ) );
	}

	/**
	 * First product category name.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function primary_category_name( $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );

		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			return '';
		}

		foreach ( $terms as $term ) {
			if ( $term instanceof \WP_Term && $term->name ) {
				return $term->name;
			}
		}

		return '';
	}
}