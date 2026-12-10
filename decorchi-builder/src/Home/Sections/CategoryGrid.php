<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Category grid (bento).
 *
 * Source modes:
 * - top_level: top-level product categories
 * - selected:  a chosen list of category IDs
 */
class CategoryGrid {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'    => array(
				'type'    => 'text',
				'default' => 'Shop by category',
				'max'     => 80,
			),
			'title'      => array(
				'type'    => 'text',
				'default' => 'خرید بر اساس دسته',
				'max'     => 120,
			),
			'source'     => array(
				'type'    => 'select',
				'default' => 'top_level',
				'options' => array(
					'top_level' => 'Top level categories',
					'selected'  => 'Selected categories',
				),
			),
			'categories' => array(
				'type' => 'ids',
			),
			'limit'      => array(
				'type'    => 'integer',
				'default' => 8,
				'min'     => 2,
				'max'     => 12,
			),
			'show_all_card' => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
	}

	/**
	 * Resolve the categories to show.
	 *
	 * @param array $data Section data.
	 * @return array Array of WP_Term.
	 */
	private static function terms( $data ) {
		$limit = isset( $data['limit'] ) ? (int) $data['limit'] : 8;
		$limit = max( 2, min( 12, $limit ) );

		if (
			'selected' === ( isset( $data['source'] ) ? $data['source'] : 'top_level' ) &&
			! empty( $data['categories'] )
		) {
			$terms = array();

			foreach ( array_slice( (array) $data['categories'], 0, $limit ) as $term_id ) {
				$term = get_term( (int) $term_id, 'product_cat' );

				if ( $term && ! is_wp_error( $term ) ) {
					$terms[] = $term;
				}
			}

			return $terms;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'parent'     => 0,
				'hide_empty' => true,
				'number'     => $limit,
				'orderby'    => 'menu_order',
			)
		);

		return is_wp_error( $terms ) ? array() : $terms;
	}

	/**
	 * Render the category grid.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$terms = self::terms( $data );

		if ( ! $terms ) {
			return;
		}

		Helpers::art_sprite();

		echo '<div class="dch-wrap">';
		echo Helpers::heading( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper.
			isset( $data['eyebrow'] ) ? $data['eyebrow'] : '',
			isset( $data['title'] ) ? $data['title'] : ''
		);

		echo '<div class="dch-bento">';

		$index = 1;

		foreach ( $terms as $term ) {
			$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
			$en_name  = get_term_meta( $term->term_id, '_dc_en', true );

			echo '<a class="dch-bt b' . (int) $index . '" href="' . esc_url( get_term_link( $term ) ) . '">';
			echo '<div><b>' . esc_html( $term->name ) . '</b>';

			if ( $en_name ) {
				echo '<em>' . esc_html( $en_name ) . '</em>';
			}

			echo '</div>';

			if ( function_exists( 'decorchi_cat_badge' ) ) {
				decorchi_cat_badge( $term->slug );
			}

			if ( $thumb_id ) {
				echo wp_get_attachment_image(
					$thumb_id,
					'medium',
					false,
					array(
						'class'   => 'art',
						'loading' => 'lazy',
						'alt'     => esc_attr( $term->name ),
					)
				);
			} else {
				echo Helpers::sprite_use( 'a-panel-tree' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}

			echo '</a>';

			++$index;
		}

		if ( ! empty( $data['show_all_card'] ) ) {
			echo '<a class="dch-bt b' . (int) $index . ' cta" href="' . esc_url( Helpers::link( 'shop' ) ) . '">';
			echo '<div><b>' . esc_html__( 'همه محصولات', 'decorchi-builder' ) . '</b><em>All products</em></div><i>←</i>';
			echo '</a>';
		}

		echo '</div></div>';
	}
}