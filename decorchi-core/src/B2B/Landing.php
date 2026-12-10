<?php
namespace Decorchi\Core\B2B;

defined( 'ABSPATH' ) || exit;

/**
 * Wholesale landing-page sections.
 *
 * The actual enquiry form remains owned by Decorchi Connect through
 * [decorchi_request]. This class only provides reusable landing content
 * and fallback Service schema.
 */
class Landing {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'dc_b2b_benefits', array( __CLASS__, 'benefits' ) );
		add_shortcode( 'dc_b2b_steps', array( __CLASS__, 'steps' ) );
		add_shortcode( 'dc_b2b_terms', array( __CLASS__, 'terms' ) );

		add_action( 'wp_head', array( __CLASS__, 'schema' ), 32 );
	}

	/**
	 * Whether the current page is a Decorchi B2B landing page.
	 *
	 * @return bool
	 */
	public static function is_landing() {
		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();

		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		$content = (string) $post->post_content;

		foreach (
			array(
				'dc_b2b_benefits',
				'dc_b2b_steps',
				'dc_b2b_terms',
				'decorchi_request',
			) as $shortcode
		) {
			if ( has_shortcode( $content, $shortcode ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Render wholesale benefits.
	 *
	 * @return string
	 */
	public static function benefits() {
		$items = array(
			array(
				'title' => __( 'Direct workshop pricing', 'decorchi-core' ),
				'text'  => __( 'Production takes place in the Decorchi workshop in Malard, without a wholesale intermediary.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Logo and text engraving', 'decorchi-core' ),
				'text'  => __( 'A logo, name or custom message can be prepared for suitable products and packaging.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Consistent batch production', 'decorchi-core' ),
				'text'  => __( 'Laser and CNC cutting help keep dimensions and details consistent across each production batch.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Test orders before scaling', 'decorchi-core' ),
				'text'  => __( 'Eligible designs can begin with a smaller test batch before a larger repeat order.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Custom production', 'decorchi-core' ),
				'text'  => __( 'Send the dimensions, artwork or initial idea so production feasibility can be reviewed.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Dedicated partner pricing', 'decorchi-core' ),
				'text'  => __( 'Approved partners can receive account-specific prices and quantity discounts.', 'decorchi-core' ),
			),
		);

		$items = apply_filters( 'decorchi_b2b_benefits', $items );

		ob_start();

		echo '<section class="dc-b2b dc-b2b--benefits" aria-labelledby="dc-b2b-benefits-title">';
		echo '<h2 id="dc-b2b-benefits-title" class="dc-b2b__title">' .
			esc_html__( 'Why businesses work with Decorchi', 'decorchi-core' ) .
			'</h2>';
		echo '<div class="dc-b2b__grid">';

		foreach ( $items as $item ) {
			if ( empty( $item['title'] ) || empty( $item['text'] ) ) {
				continue;
			}

			echo '<article class="dc-b2b__card">';
			echo '<span class="dc-b2b__mark" aria-hidden="true"></span>';
			echo '<h3>' . esc_html( $item['title'] ) . '</h3>';
			echo '<p>' . esc_html( $item['text'] ) . '</p>';
			echo '</article>';
		}

		echo '</div>';
		echo '</section>';

		return ob_get_clean();
	}

	/**
	 * Render the enquiry process.
	 *
	 * @return string
	 */
	public static function steps() {
		$steps = array(
			array(
				'title' => __( 'Send the request', 'decorchi-core' ),
				'text'  => __( 'Specify the product, approximate quantity, dimensions and customization required.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Production review', 'decorchi-core' ),
				'text'  => __( 'The workshop reviews material, cutting requirements, finishing and delivery time.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Quote and sample', 'decorchi-core' ),
				'text'  => __( 'You receive the commercial terms and, where needed, a sample or design confirmation.', 'decorchi-core' ),
			),
			array(
				'title' => __( 'Production and delivery', 'decorchi-core' ),
				'text'  => __( 'After approval, the batch enters production, quality control, packaging and shipping.', 'decorchi-core' ),
			),
		);

		$steps = apply_filters( 'decorchi_b2b_steps', $steps );

		ob_start();

		echo '<section class="dc-b2b dc-b2b--steps" aria-labelledby="dc-b2b-steps-title">';
		echo '<h2 id="dc-b2b-steps-title" class="dc-b2b__title">' .
			esc_html__( 'From request to delivery', 'decorchi-core' ) .
			'</h2>';
		echo '<ol class="dc-b2b__steps">';

		foreach ( $steps as $index => $step ) {
			if ( empty( $step['title'] ) || empty( $step['text'] ) ) {
				continue;
			}

			echo '<li class="dc-b2b__step">';
			echo '<span class="dc-b2b__num" aria-hidden="true">' .
				esc_html( number_format_i18n( $index + 1 ) ) .
				'</span>';
			echo '<h3>' . esc_html( $step['title'] ) . '</h3>';
			echo '<p>' . esc_html( $step['text'] ) . '</p>';
			echo '</li>';
		}

		echo '</ol>';
		echo '</section>';

		return ob_get_clean();
	}

	/**
	 * Render commercial terms.
	 *
	 * All values are configurable in the shortcode because real terms
	 * differ by product and must not be presented as universal promises.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function terms( $atts ) {
		$atts = shortcode_atts(
			array(
				'minimum' => __( 'Determined by product and design', 'decorchi-core' ),
				'lead'    => __( 'Confirmed after reviewing quantity and finishing', 'decorchi-core' ),
				'custom'  => __( 'Logo, text, colour, dimensions and packaging where feasible', 'decorchi-core' ),
				'sample'  => __( 'Available for eligible custom projects', 'decorchi-core' ),
				'ship'    => __( 'Delivery terms are confirmed in the quotation', 'decorchi-core' ),
			),
			$atts,
			'dc_b2b_terms'
		);

		$rows = array(
			__( 'Minimum quantity', 'decorchi-core' ) => $atts['minimum'],
			__( 'Preparation time', 'decorchi-core' ) => $atts['lead'],
			__( 'Customization', 'decorchi-core' )    => $atts['custom'],
			__( 'Sample', 'decorchi-core' )           => $atts['sample'],
			__( 'Delivery', 'decorchi-core' )         => $atts['ship'],
		);

		ob_start();

		echo '<section class="dc-b2b dc-b2b--terms" aria-labelledby="dc-b2b-terms-title">';
		echo '<h2 id="dc-b2b-terms-title" class="dc-b2b__title">' .
			esc_html__( 'Wholesale terms at a glance', 'decorchi-core' ) .
			'</h2>';
		echo '<dl class="dc-b2b__terms">';

		foreach ( $rows as $label => $value ) {
			if ( '' === trim( (string) $value ) ) {
				continue;
			}

			echo '<div class="dc-b2b__term">';
			echo '<dt>' . esc_html( $label ) . '</dt>';
			echo '<dd>' . esc_html( $value ) . '</dd>';
			echo '</div>';
		}

		echo '</dl>';
		echo '</section>';

		return ob_get_clean();
	}

	/**
	 * Print fallback Service schema.
	 *
	 * @return void
	 */
	public static function schema() {
		if ( ! self::is_landing() ) {
			return;
		}

		if (
			function_exists( 'decorchi_has_seo_plugin' ) &&
			decorchi_has_seo_plugin()
		) {
			return;
		}

		$data = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'Service',
			'@id'         => trailingslashit( get_permalink() ) . '#wholesale-service',
			'name'        => get_the_title(),
			'url'         => get_permalink(),
			'serviceType' => 'Wholesale and custom decorative products',
			'provider'    => array(
				'@type' => 'Organization',
				'name'  => get_bloginfo( 'name' ),
				'url'   => home_url( '/' ),
			),
			'areaServed'  => array(
				'@type' => 'Country',
				'name'  => 'Iran',
			),
			'audience'    => array(
				'@type'        => 'BusinessAudience',
				'audienceType' => 'Retailers, gift shops, organisations and resellers',
			),
		);

		echo '<script type="application/ld+json">' .
			wp_json_encode(
				$data,
				JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			) .
			'</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}