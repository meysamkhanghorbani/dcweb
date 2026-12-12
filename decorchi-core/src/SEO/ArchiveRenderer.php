<?php
namespace Decorchi\Core\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * Renders SEO content on product archive pages.
 *
 * Uses WooCommerce archive hooks, so the theme does not need template
 * overrides. This keeps the shop compatible with WooCommerce updates
 * and SEO plugins.
 */
class ArchiveRenderer {

	/**
	 * Register frontend hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'woocommerce_archive_description', array( __CLASS__, 'render_intro' ), 25 );
		add_action( 'woocommerce_after_shop_loop', array( __CLASS__, 'render_after_loop' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'robots_for_noindex_terms' ), 4 );

		add_filter( 'wpseo_robots_array', array( __CLASS__, 'yoast_robots_for_noindex_terms' ), 30 );
		add_filter( 'rank_math/frontend/robots', array( __CLASS__, 'rank_math_robots_for_noindex_terms' ), 30 );
	}

	/**
	 * Current supported term archive.
	 *
	 * @return \WP_Term|null
	 */
	public static function current_term() {
		if ( ! is_tax() && ! is_product_category() ) {
			return null;
		}

		$term = get_queried_object();

		if ( ! $term instanceof \WP_Term ) {
			return null;
		}

		if ( ! in_array( $term->taxonomy, TermMeta::taxonomies(), true ) ) {
			return null;
		}

		return $term;
	}

	/**
	 * Render intro text above the product grid.
	 *
	 * @return void
	 */
	public static function render_intro() {
		$term = self::current_term();

		if ( ! $term ) {
			return;
		}

		$intro = get_term_meta( $term->term_id, TermMeta::META_INTRO, true );

		if ( ! $intro ) {
			return;
		}

		echo '<section class="dc-archive-seo dc-archive-seo--intro">';
		echo wp_kses_post( wpautop( $intro ) );
		echo '</section>';
	}

	/**
	 * Render body, FAQ, CTA and related links after product grid.
	 *
	 * @return void
	 */
	public static function render_after_loop() {
		$term = self::current_term();

		if ( ! $term ) {
			return;
		}

		$body      = get_term_meta( $term->term_id, TermMeta::META_BODY, true );
		$faq_raw   = get_term_meta( $term->term_id, TermMeta::META_FAQ, true );
		$faq       = TermMeta::parse_faq( $faq_raw );
		$cta_label = get_term_meta( $term->term_id, TermMeta::META_CTA_LABEL, true );
		$cta_url   = get_term_meta( $term->term_id, TermMeta::META_CTA_URL, true );
		$related   = self::related_terms( $term );

		if ( ! $body && empty( $faq ) && ! $cta_label && empty( $related ) ) {
			return;
		}

		echo '<section class="dc-archive-seo dc-archive-seo--after" aria-label="' . esc_attr__( 'Buying guide', 'decorchi-core' ) . '">';

		if ( $body ) {
			echo '<div class="dc-archive-seo__body">';
			echo wp_kses_post( wpautop( $body ) );
			echo '</div>';
		}

		if ( ! empty( $faq ) ) {
			self::render_faq( $faq );
		}

		if ( $cta_label && $cta_url ) {
			echo '<div class="dc-archive-seo__cta">';
			echo '<a class="dc-btn" href="' . esc_url( $cta_url ) . '">' . esc_html( $cta_label ) . '</a>';
			echo '</div>';
		}

		if ( ! empty( $related ) ) {
			self::render_related( $related );
		}

		echo '</section>';
	}

	/**
	 * Render FAQ accordion/details.
	 *
	 * @param array $faq FAQ items.
	 * @return void
	 */
	private static function render_faq( $faq ) {
		echo '<div class="dc-archive-faq">';
		echo '<h2>' . esc_html__( 'Frequently asked questions', 'decorchi-core' ) . '</h2>';

		foreach ( $faq as $item ) {
			echo '<details class="dc-faq-item">';
			echo '<summary>' . esc_html( $item['question'] ) . '</summary>';
			echo '<div class="dc-faq-answer">';
			echo wp_kses_post( wpautop( $item['answer'] ) );
			echo '</div>';
			echo '</details>';
		}

		echo '</div>';
	}

	/**
	 * Return related term objects from stored IDs.
	 *
	 * @param \WP_Term $current Current term.
	 * @return array
	 */
	private static function related_terms( $current ) {
		$raw = get_term_meta( $current->term_id, TermMeta::META_RELATED, true );

		if ( ! $raw ) {
			return array();
		}

		$ids   = array_filter( array_map( 'absint', explode( ',', $raw ) ) );
		$terms = array();

		foreach ( $ids as $id ) {
			if ( (int) $current->term_id === (int) $id ) {
				continue;
			}

			$term = get_term( $id );

			if ( $term instanceof \WP_Term && ! is_wp_error( $term ) ) {
				$link = get_term_link( $term );

				if ( ! is_wp_error( $link ) ) {
					$terms[] = array(
						'name' => $term->name,
						'url'  => $link,
					);
				}
			}
		}

		return $terms;
	}

	/**
	 * Render related term links.
	 *
	 * @param array $terms Related terms.
	 * @return void
	 */
	private static function render_related( $terms ) {
		echo '<nav class="dc-archive-related" aria-label="' . esc_attr__( 'Related collections', 'decorchi-core' ) . '">';
		echo '<h2>' . esc_html__( 'Related collections', 'decorchi-core' ) . '</h2>';
		echo '<ul>';

		foreach ( $terms as $term ) {
			echo '<li><a href="' . esc_url( $term['url'] ) . '">' . esc_html( $term['name'] ) . '</a></li>';
		}

		echo '</ul>';
		echo '</nav>';
	}

	/**
	 * Whether current term archive is manually marked noindex.
	 *
	 * @return bool
	 */
	private static function current_term_noindex() {
		$term = self::current_term();

		if ( ! $term ) {
			return false;
		}

		return 'noindex' === get_term_meta( $term->term_id, TermMeta::META_INDEX, true );
	}

	/**
	 * Fallback robots meta for noindex terms, only when no SEO plugin exists.
	 *
	 * @return void
	 */
	public static function robots_for_noindex_terms() {
		if ( function_exists( 'decorchi_has_seo_plugin' ) && decorchi_has_seo_plugin() ) {
			return;
		}

		if ( self::current_term_noindex() ) {
			echo '<meta name="robots" content="noindex, follow">' . "\n";
		}
	}

	/**
	 * Tell Yoast to noindex manually marked terms.
	 *
	 * @param array $robots Robots array.
	 * @return array
	 */
	public static function yoast_robots_for_noindex_terms( $robots ) {
		if ( self::current_term_noindex() ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
		}

		return $robots;
	}

	/**
	 * Tell Rank Math to noindex manually marked terms.
	 *
	 * @param array $robots Robots array.
	 * @return array
	 */
	public static function rank_math_robots_for_noindex_terms( $robots ) {
		if ( self::current_term_noindex() ) {
			$robots['index'] = 'noindex';
		}

		return $robots;
	}
}