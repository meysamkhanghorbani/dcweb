<?php
namespace Decorchi\Core\Product;

defined( 'ABSPATH' ) || exit;

/**
 * Lightweight custom-product request experience.
 *
 * Shows a simple preview on selected product pages and sends the
 * product, engraving text, requested colour and selected variation label
 * to the existing Decorchi Connect request form.
 */
class CustomRequest {

	const META_ENABLED = '_dc_custom_request_enabled';
	const META_IMAGE   = '_dc_custom_request_image';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'woocommerce_product_options_general_product_data',
			array( __CLASS__, 'admin_fields' )
		);

		add_action(
			'woocommerce_admin_process_product_object',
			array( __CLASS__, 'save_admin_fields' )
		);

		add_action(
			'woocommerce_after_single_product_summary',
			array( __CLASS__, 'render' ),
			9
		);
	}

	/**
	 * Add product admin controls.
	 *
	 * @return void
	 */
	public static function admin_fields() {
		echo '<div class="options_group">';

		woocommerce_wp_checkbox(
			array(
				'id'          => self::META_ENABLED,
				'label'       => __( 'Custom design request', 'decorchi-core' ),
				'description' => __( 'Show the engraving and colour request preview on this product.', 'decorchi-core' ),
				'desc_tip'    => true,
			)
		);

		woocommerce_wp_text_input(
			array(
				'id'          => self::META_IMAGE,
				'label'       => __( 'Custom preview image URL', 'decorchi-core' ),
				'description' => __( 'Optional. Leave empty to use the main product image.', 'decorchi-core' ),
				'desc_tip'    => true,
				'type'        => 'url',
			)
		);

		echo '</div>';
	}

	/**
	 * Save product admin controls.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public static function save_admin_fields( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		// WooCommerce has already verified the product-save nonce; this guards against direct calls.
		if ( ! current_user_can( 'edit_post', $product->get_id() ) ) {
			return;
		}

		$product->update_meta_data(
			self::META_ENABLED,
			isset( $_POST[ self::META_ENABLED ] ) ? 'yes' : 'no'
		);

		$image = isset( $_POST[ self::META_IMAGE ] )
			? esc_url_raw( wp_unslash( $_POST[ self::META_IMAGE ] ) )
			: '';

		if ( '' !== $image ) {
			$product->update_meta_data( self::META_IMAGE, $image );
		} else {
			$product->delete_meta_data( self::META_IMAGE );
		}
	}

	/**
	 * Render the preview/request box.
	 *
	 * @return void
	 */
	public static function render() {
		global $product;

		if (
			! $product instanceof \WC_Product ||
			'yes' !== $product->get_meta( self::META_ENABLED )
		) {
			return;
		}

		$request_url = self::request_url();

		if ( '' === $request_url ) {
			return;
		}

		wp_enqueue_script(
			'dccore-custom-request',
			DCCORE_URL . 'assets/custom-request.js',
			array(),
			DCCORE_VERSION,
			true
		);

		echo '<section class="dc-custom-request" data-dc-custom-request>';
		echo '<div class="dc-custom-request__heading">';
		echo '<span class="dc-custom-request__eyebrow">' .
			esc_html__( 'Preview your idea', 'decorchi-core' ) .
			'</span>';
		echo '<h2>' .
			esc_html__( 'Order with your own text and colour', 'decorchi-core' ) .
			'</h2>';
		echo '<p>' .
			esc_html__( 'Create a quick preview, then send it to the workshop for feasibility and pricing.', 'decorchi-core' ) .
			'</p>';
		echo '</div>';

		echo '<div class="dc-custom-request__layout">';

		self::render_preview( $product );
		self::render_form( $product, $request_url );

		echo '</div>';
		echo '</section>';
	}

	/**
	 * Render preview side.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	private static function render_preview( $product ) {
		$image_url = self::preview_image( $product );

		echo '<div class="dc-custom-request__preview-wrap">';
		echo '<div class="dc-custom-request__preview" data-dc-preview aria-live="polite">';

		if ( '' !== $image_url ) {
			echo '<img class="dc-custom-request__image" data-dc-preview-image src="' .
				esc_url( $image_url ) .
				'" alt="' .
				esc_attr(
					sprintf(
						/* translators: %s: product name */
						__( 'Custom preview for %s', 'decorchi-core' ),
						$product->get_name()
					)
				) .
				'">';
		} else {
			echo '<div class="dc-custom-request__placeholder" aria-hidden="true"><span></span></div>';
		}

		echo '<span class="dc-custom-request__engraving" data-dc-preview-text hidden></span>';
		echo '</div>';

		echo '<p class="dc-custom-request__preview-note">' .
			esc_html__( 'This is an approximate preview, not a final production proof.', 'decorchi-core' ) .
			'</p>';

		echo '</div>';
	}

	/**
	 * Render form side.
	 *
	 * @param \WC_Product $product     Product.
	 * @param string      $request_url Request page URL.
	 * @return void
	 */
	private static function render_form( $product, $request_url ) {
		$action = add_query_arg(
			array(
				'dc_type' => 'custom',
			),
			$request_url
		);

		echo '<form class="dc-custom-request__form" method="get" action="' .
			esc_url( $action . '#dc-request-form' ) .
			'" data-dc-custom-form>';

		echo '<input type="hidden" name="dc_product" value="' .
			esc_attr( $product->get_id() ) .
			'">';

		echo '<input type="hidden" name="dc_type" value="custom">';

		echo '<input type="hidden" name="dc_variation_label" value="" data-dc-variation-label>';

		echo '<div class="dc-custom-request__field">';
		echo '<label for="dc-custom-engrave">' .
			esc_html__( 'Engraving text', 'decorchi-core' ) .
			'</label>';
		echo '<input id="dc-custom-engrave" name="dc_engrave" type="text" maxlength="80" autocomplete="off" placeholder="' .
			esc_attr__( 'For example: For Sara, with love', 'decorchi-core' ) .
			'" data-dc-engrave>';
		echo '<span class="dc-custom-request__counter"><b data-dc-count>0</b>/80</span>';
		echo '</div>';

		echo '<fieldset class="dc-custom-request__field dc-custom-request__colours">';
		echo '<legend>' .
			esc_html__( 'Requested colour', 'decorchi-core' ) .
			'</legend>';

		self::colour_option( '#5B3824', __( 'Walnut', 'decorchi-core' ), true );
		self::colour_option( '#C69255', __( 'Natural wood', 'decorchi-core' ) );
		self::colour_option( '#051F20', __( 'Dark green', 'decorchi-core' ) );
		self::colour_option( '#F1E4C8', __( 'Light cream', 'decorchi-core' ) );
		self::colour_option( '#A53F32', __( 'Warm red', 'decorchi-core' ) );

		echo '<span class="dc-custom-request__help">' .
			esc_html__( 'The displayed colour is approximate and may differ by material and finishing.', 'decorchi-core' ) .
			'</span>';

		echo '</fieldset>';

		echo '<div class="dc-custom-request__field">';
		echo '<label for="dc-custom-rotation">' .
			esc_html__( 'Preview rotation', 'decorchi-core' ) .
			'</label>';
		echo '<div class="dc-custom-request__range">';
		echo '<input id="dc-custom-rotation" type="range" min="-8" max="8" step="1" value="0" data-dc-rotation>';
		echo '<output for="dc-custom-rotation" data-dc-rotation-value>0°</output>';
		echo '</div>';
		echo '<span class="dc-custom-request__help">' .
			esc_html__( 'Rotation is only for preview and is not sent as a production measurement.', 'decorchi-core' ) .
			'</span>';
		echo '</div>';

		echo '<button class="dc-custom-request__submit" type="submit">';
		echo esc_html__( 'Send this design for a quote', 'decorchi-core' );
		echo '</button>';

		echo '<p class="dc-custom-request__privacy">' .
			esc_html__( 'The next page lets you add quantity, dimensions, logo and delivery deadline.', 'decorchi-core' ) .
			'</p>';

		echo '</form>';
	}

	/**
	 * Render one colour option.
	 *
	 * @param string $value   Hex colour.
	 * @param string $label   Label.
	 * @param bool   $checked Checked.
	 * @return void
	 */
	private static function colour_option( $value, $label, $checked = false ) {
		$id = 'dc-tone-' . strtolower( str_replace( '#', '', $value ) );

		echo '<label class="dc-custom-request__colour" for="' . esc_attr( $id ) . '">';

		echo '<input id="' .
			esc_attr( $id ) .
			'" type="radio" name="dc_tone" value="' .
			esc_attr( $value ) .
			'" data-dc-tone ' .
			checked( $checked, true, false ) .
			'>';

		echo '<span class="dc-custom-request__swatch" style="--dc-swatch:' .
			esc_attr( $value ) .
			'" aria-hidden="true"></span>';

		echo '<span>' . esc_html( $label ) . '</span>';

		echo '</label>';
	}

	/**
	 * Resolve request page URL.
	 *
	 * @return string
	 */
	private static function request_url() {
		$url = '';

		if (
			class_exists( '\Decorchi\Connect\Settings' ) &&
			method_exists( '\Decorchi\Connect\Settings', 'get' )
		) {
			$page_id = absint( \Decorchi\Connect\Settings::get( 'request_page' ) );

			if ( $page_id ) {
				$url = get_permalink( $page_id );
				$url = $url ? $url : '';
			}
		}

		if ( '' === $url ) {
			$page = get_page_by_path( 'partners' );

			if ( $page instanceof \WP_Post ) {
				$url = get_permalink( $page );
				$url = $url ? $url : '';
			}
		}

		return (string) apply_filters( 'decorchi_custom_request_url', $url );
	}

	/**
	 * Resolve preview image URL.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	private static function preview_image( $product ) {
		$custom = esc_url_raw( (string) $product->get_meta( self::META_IMAGE ) );

		if ( '' !== $custom ) {
			return $custom;
		}

		$image_id = $product->get_image_id();

		if ( ! $image_id ) {
			return '';
		}

		$image = wp_get_attachment_image_url( $image_id, 'woocommerce_single' );

		return $image ? $image : '';
	}
}