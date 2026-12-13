<?php
namespace Decorchi\Core\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * FAQ schema for visible archive FAQs.
 *
 * Important rule: schema is printed only when the same FAQ is visible
 * on the page. This avoids hidden/false structured data.
 */
class FaqSchema {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'print_schema' ), 30 );
	}

	/**
	 * Print FAQPage JSON-LD for current archive, only as fallback.
	 *
	 * If Yoast/Rank Math/AIOSEO is active, we skip this to avoid
	 * duplicate graph output. A Yoast graph enrichment can be added later
	 * if we need it.
	 *
	 * @return void
	 */
	public static function print_schema() {
		if ( function_exists( 'decorchi_has_seo_plugin' ) && decorchi_has_seo_plugin() ) {
			return;
		}

		$term = ArchiveRenderer::current_term();

		if ( ! $term ) {
			return;
		}

		$faq_raw = get_term_meta( $term->term_id, TermMeta::META_FAQ, true );
		$faq     = TermMeta::parse_faq( $faq_raw );

		if ( empty( $faq ) ) {
			return;
		}

		$entities = array();

		foreach ( $faq as $item ) {
			$entities[] = array(
				'@type'          => 'Question',
				'name'           => wp_strip_all_tags( $item['question'] ),
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( $item['answer'] ),
				),
			);
		}

		if ( empty( $entities ) ) {
			return;
		}

		$data = array(
			'@context'   => 'https://schema.org',
			'@type'      => 'FAQPage',
			'mainEntity' => $entities,
		);

		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}