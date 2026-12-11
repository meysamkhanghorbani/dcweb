<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Featured products carousel.
 *
 * Source modes: category, collection (dc_collection), featured, newest,
 * or a hand-picked list of product IDs. Rendering reuses the theme
 * carousel helper so cards and styles stay identical.
 */
class FeaturedProducts {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'    => array(
				'type'    => 'text',
				'default' => '',
				'max'     => 80,
			),
			'title'      => array(
				'type'    => 'text',
				'default' => 'محصولات ویژه',
				'max'     => 120,
			),
			'source'     => array(
				'type'    => 'select',
				'default' => 'featured',
				'options' => array(
					'featured'   => 'Featured products',
					'newest'     => 'Newest products',
					'category'   => 'A category',
					'collection' => 'A collection',
					'selected'   => 'Selected products',
				),
			),
			'category'   => array(
				'type' => 'text',
				'max'  => 80,
			),
			'collection' => array(
				'type' => 'text',
				'max'  => 80,
			),
			'products'   => array(
				'type' => 'ids',
			),
			'limit'      => array(
				'type'    => 'integer',
				'default' => 10,
				'min'     => 3,
				'max'     => 20,
			),
		);
	}

	/**
	 * Build the WP_Query arguments for a section.
	 *
	 * @param array $data Section data.
	 * @return array
	 */
	private static function query_args( $data ) {
		$limit  = isset( $data['limit'] ) ? (int) $data['limit'] : 10;
		$limit  = max( 3, min( 20, $limit ) );
		$source = isset( $data['source'] ) ? $data['source'] : 'featured';

		$args = array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		switch ( $source ) {
			case 'selected':
				$ids = ! empty( $data['products'] )
					? array_map( 'absint', (array) $data['products'] )
					: array();

				if ( ! $ids ) {
					return array();
				}

				$args['post__in'] = $ids;
				$args['orderby']  = 'post__in';
				break;

			case 'newest':
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
				break;

			case 'category':
				$slug = sanitize_title( isset( $data['category'] ) ? $data['category'] : '' );

				if ( ! $slug ) {
					return array();
				}

				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_cat',
						'field'    => 'slug',
						'terms'    => array( $slug ),
					),
				);
				break;

			case 'collection':
				$slug = sanitize_title( isset( $data['collection'] ) ? $data['collection'] : '' );

				if ( ! $slug ) {
					return array();
				}

				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'dc_collection',
						'field'    => 'slug',
						'terms'    => array( $slug ),
					),
				);
				break;

			case 'featured':
			default:
				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => 'featured',
					),
				);
				break;
		}

		return $args;
	}

	/**
	 * Render the carousel.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$args = self::query_args( $data );

		if ( ! $args ) {
			return;
		}

		$title   = isset( $data['title'] ) ? $data['title'] : '';
		$eyebrow = isset( $data['eyebrow'] ) ? $data['eyebrow'] : '';

		/*
		 * Prefer the theme carousel helper so product cards match the rest
		 * of the site exactly. Fall back to a simple grid if it is missing.
		 */
		if ( function_exists( 'decorchi_carousel' ) ) {
			echo '<div class="dch-wrap">';
			decorchi_carousel( $args, $eyebrow, $title );
			echo '</div>';

			return;
		}

		$query = new \WP_Query( $args );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			return;
		}

		echo '<div class="dch-wrap">';
		echo Helpers::heading( $eyebrow, $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<div class="dch-pgrid">';

		while ( $query->have_posts() ) {
			$query->the_post();

			if ( function_exists( 'wc_get_template_part' ) ) {
				wc_get_template_part( 'content', 'product' );
			}
		}

		echo '</div></div>';

		wp_reset_postdata();
	}
}