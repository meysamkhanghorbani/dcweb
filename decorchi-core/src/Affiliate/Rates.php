<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Base commission rate resolution.
 *
 * Priority: product override, then the product's category (walking up
 * the parents), then the site default. Every value is a percentage.
 */
class Rates {

	const META = '_dc_commission_rate';

	/**
	 * Resolve the base rate for a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array array( rate, term_id )
	 */
	public static function for_product( $product_id ) {
		$product_id = absint( $product_id );

		if ( ! $product_id ) {
			return array( (float) Config::get( 'default_rate' ), 0 );
		}

		// 1. Product level override.
		$own = get_post_meta( $product_id, self::META, true );

		if ( '' !== $own && null !== $own ) {
			return array( Config::clamp_rate( $own ), 0 );
		}

		// Variations inherit from their parent product.
		$parent_id = (int) wp_get_post_parent_id( $product_id );

		if ( $parent_id ) {
			$parent_own = get_post_meta( $parent_id, self::META, true );

			if ( '' !== $parent_own && null !== $parent_own ) {
				return array( Config::clamp_rate( $parent_own ), 0 );
			}

			$product_id = $parent_id;
		}

		// 2. Category level, deepest term first.
		$terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'all' ) );

		if ( ! is_wp_error( $terms ) && $terms ) {
			usort(
				$terms,
				static function ( $a, $b ) {
					return (int) $b->parent <=> (int) $a->parent;
				}
			);

			foreach ( $terms as $term ) {
				$rate = self::term_rate( $term->term_id );

				if ( null !== $rate ) {
					return array( $rate, (int) $term->term_id );
				}
			}
		}

		// 3. Site default.
		return array( (float) Config::get( 'default_rate' ), 0 );
	}

	/**
	 * Rate stored on a category or inherited from its parents.
	 *
	 * @param int $term_id Term ID.
	 * @return float|null
	 */
	public static function term_rate( $term_id ) {
		$term_id = absint( $term_id );
		$guard   = 0;

		while ( $term_id && $guard < 10 ) {
			$value = get_term_meta( $term_id, self::META, true );

			if ( '' !== $value && null !== $value ) {
				return Config::clamp_rate( $value );
			}

			$term = get_term( $term_id, 'product_cat' );

			if ( ! $term || is_wp_error( $term ) ) {
				return null;
			}

			$term_id = (int) $term->parent;
			$guard++;
		}

		return null;
	}
}