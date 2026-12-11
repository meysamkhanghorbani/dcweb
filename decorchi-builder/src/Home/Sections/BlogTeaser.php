<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Blog teaser.
 *
 * Shows recent posts from the blog: one lead article plus a short list.
 * Useful for décor guides, materials and gift advice.
 */
class BlogTeaser {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'    => array(
				'type'    => 'text',
				'default' => 'Journal',
				'max'     => 80,
			),
			'title'      => array(
				'type'    => 'text',
				'default' => 'راهنمای دکور و متریال',
				'max'     => 120,
			),
			'category'   => array(
				'type' => 'text',
				'max'  => 80,
			),
			'limit'      => array(
				'type'    => 'integer',
				'default' => 4,
				'min'     => 2,
				'max'     => 6,
			),
			'link_label' => array(
				'type'    => 'text',
				'default' => 'همه مطالب',
				'max'     => 50,
			),
		);
	}

	/**
	 * Build the posts query.
	 *
	 * @param array $data Section data.
	 * @return \WP_Query
	 */
	private static function query( $data ) {
		$limit = isset( $data['limit'] ) ? (int) $data['limit'] : 4;
		$limit = max( 2, min( 6, $limit ) );

		$args = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);

		$category = isset( $data['category'] ) ? sanitize_title( $data['category'] ) : '';

		if ( $category ) {
			$args['category_name'] = $category;
		}

		return new \WP_Query( $args );
	}

	/**
	 * Render the teaser.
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

		$blog_url = get_permalink( (int) get_option( 'page_for_posts' ) );

		if ( ! $blog_url ) {
			$blog_url = home_url( '/' );
		}

		echo '<div class="dch-wrap dcb-journal">';

		echo '<div class="dcb-feed__head">';
		echo '<div>';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dch-h">' . esc_html( isset( $data['title'] ) ? $data['title'] : '' ) . '</h2>';
		echo '</div>';

		if ( ! empty( $data['link_label'] ) ) {
			echo '<a class="dcb-feed__all" href="' . esc_url( $blog_url ) . '">' .
				esc_html( $data['link_label'] ) . '<i aria-hidden="true">←</i></a>';
		}

		echo '</div>';

		echo '<div class="dcb-journal__grid">';

		$index = 0;

		while ( $query->have_posts() ) {
			$query->the_post();

			$post_id = get_the_ID();
			$lead    = ( 0 === $index );

			echo '<a class="dcb-journal__item' . ( $lead ? ' is-lead' : '' ) . '" href="' . esc_url( get_permalink() ) . '">';

			if ( has_post_thumbnail( $post_id ) ) {
				echo '<span class="dcb-journal__media">';
				echo get_the_post_thumbnail(
					$post_id,
					$lead ? 'large' : 'medium',
					array(
						'loading'  => 'lazy',
						'decoding' => 'async',
						'alt'      => esc_attr( get_the_title() ),
					)
				);
				echo '</span>';
			}

			echo '<span class="dcb-journal__body">';

			$terms = get_the_category( $post_id );

			if ( $terms && ! is_wp_error( $terms ) ) {
				$term = array_shift( $terms );
				echo '<span class="dcb-journal__cat">' . esc_html( $term->name ) . '</span>';
			}

			echo '<b>' . esc_html( get_the_title() ) . '</b>';

			if ( $lead ) {
				$excerpt = get_the_excerpt();

				if ( $excerpt ) {
					echo '<em>' . esc_html( wp_trim_words( $excerpt, 22 ) ) . '</em>';
				}
			}

			echo '<time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' .
				esc_html( get_the_date() ) . '</time>';

			echo '</span></a>';

			++$index;
		}

		echo '</div></div>';

		wp_reset_postdata();
	}
}