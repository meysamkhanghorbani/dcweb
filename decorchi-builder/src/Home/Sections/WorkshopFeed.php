<?php
namespace Decorchi\Builder\Home\Sections;

use Decorchi\Builder\Content\Workshop;

defined( 'ABSPATH' ) || exit;

/**
 * Workshop diary feed.
 *
 * An image-first strip of recent workshop notes: production steps,
 * behind the scenes and order preparation. Falls back silently when
 * there are no entries yet.
 */
class WorkshopFeed {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'   => array(
				'type'    => 'text',
				'default' => 'Inside the workshop',
				'max'     => 80,
			),
			'title'     => array(
				'type'    => 'text',
				'default' => 'روزمرگی کارگاه',
				'max'     => 120,
			),
			'lead'      => array(
				'type'    => 'textarea',
				'default' => 'از برش و سنباده تا بسته‌بندی؛ هر سفارش از همین‌جا شروع می‌شود.',
				'max'     => 260,
			),
			'stage'     => array(
				'type' => 'text',
				'max'  => 80,
			),
			'limit'     => array(
				'type'    => 'integer',
				'default' => 6,
				'min'     => 3,
				'max'     => 12,
			),
			'layout'    => array(
				'type'    => 'select',
				'default' => 'rail',
				'options' => array(
					'rail' => 'Horizontal rail',
					'grid' => 'Grid',
				),
			),
			'link_label' => array(
				'type'    => 'text',
				'default' => 'همه یادداشت‌های کارگاه',
				'max'     => 50,
			),
		);
	}

	/**
	 * Build the query for workshop notes.
	 *
	 * @param array $data Section data.
	 * @return \WP_Query
	 */
	private static function query( $data ) {
		$limit = isset( $data['limit'] ) ? (int) $data['limit'] : 6;
		$limit = max( 3, min( 12, $limit ) );

		$args = array(
			'post_type'           => Workshop::CPT,
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$stage = isset( $data['stage'] ) ? sanitize_title( $data['stage'] ) : '';

		if ( $stage ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => Workshop::TAX,
					'field'    => 'slug',
					'terms'    => array( $stage ),
				),
			);
		}

		return new \WP_Query( $args );
	}

	/**
	 * Render the feed.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$query = self::query( $data );

		if ( ! $query->have_posts() ) {
			wp_reset_postdata();
			return;
		}

		$layout = ( isset( $data['layout'] ) && 'grid' === $data['layout'] ) ? 'grid' : 'rail';

		echo '<div class="dch-wrap dcb-feed dcb-feed--' . esc_attr( $layout ) . '">';

		echo '<div class="dcb-feed__head">';
		echo '<div>';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dch-h">' . esc_html( isset( $data['title'] ) ? $data['title'] : '' ) . '</h2>';

		if ( ! empty( $data['lead'] ) ) {
			echo '<p class="dcb-feed__lead">' . esc_html( $data['lead'] ) . '</p>';
		}

		echo '</div>';

		$archive = get_post_type_archive_link( Workshop::CPT );

		if ( $archive && ! empty( $data['link_label'] ) ) {
			echo '<a class="dcb-feed__all" href="' . esc_url( $archive ) . '">' .
				esc_html( $data['link_label'] ) . '<i aria-hidden="true">←</i></a>';
		}

		echo '</div>';

		echo '<div class="dcb-feed__track">';

		while ( $query->have_posts() ) {
			$query->the_post();

			$post_id = get_the_ID();
			$stages  = get_the_terms( $post_id, Workshop::TAX );

			echo '<a class="dcb-feed__item" href="' . esc_url( get_permalink() ) . '">';
			echo '<span class="dcb-feed__media">';

			if ( has_post_thumbnail( $post_id ) ) {
				echo get_the_post_thumbnail(
					$post_id,
					'medium_large',
					array(
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => esc_attr( get_the_title() ),
					)
				);
			}

			if ( $stages && ! is_wp_error( $stages ) ) {
				$stage = array_shift( $stages );
				echo '<span class="dcb-feed__tag">' . esc_html( $stage->name ) . '</span>';
			}

			echo '</span>';

			echo '<span class="dcb-feed__body">';
			echo '<time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' .
				esc_html( get_the_date() ) . '</time>';
			echo '<b>' . esc_html( get_the_title() ) . '</b>';

			$excerpt = get_the_excerpt();

			if ( $excerpt ) {
				echo '<em>' . esc_html( wp_trim_words( $excerpt, 14 ) ) . '</em>';
			}

			echo '</span>';
			echo '</a>';
		}

		echo '</div></div>';

		wp_reset_postdata();
	}
}