<?php
namespace Decorchi\Core\Social;

defined( 'ABSPATH' ) || exit;

/**
 * Social composer metabox on the product edit screen.
 *
 * Generates copy-ready captions for Instagram, Telegram and Bale from
 * the product and lets the shop owner tweak the intro, price visibility
 * and hashtags before copying. It also surfaces the product image for
 * download. Publishing itself stays manual.
 */
class Composer {

	const AJAX = 'dc_social_preview';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ) );
		add_action( 'wp_ajax_' . self::AJAX, array( __CLASS__, 'ajax_preview' ) );
	}

	/**
	 * Register the metabox on products.
	 *
	 * @return void
	 */
	public static function box() {
		add_meta_box(
			'dc_social_composer',
			__( 'Share on social networks', 'decorchi-core' ),
			array( __CLASS__, 'render' ),
			'product',
			'normal',
			'default'
		);
	}

	/**
	 * Build the three captions for the current fields via AJAX.
	 *
	 * @return void
	 */
	public static function ajax_preview() {
		check_ajax_referer( self::AJAX, 'nonce' );

		if ( ! current_user_can( 'edit_products' ) ) {
			wp_send_json_error( array( 'message' => __( 'Not allowed.', 'decorchi-core' ) ), 403 );
		}

		$product_id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;

		if ( ! $product_id || 'product' !== get_post_type( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'decorchi-core' ) ), 404 );
		}

		$overrides = array(
			'title'      => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'intro'      => isset( $_POST['intro'] ) ? sanitize_textarea_field( wp_unslash( $_POST['intro'] ) ) : '',
			'hashtags'   => isset( $_POST['hashtags'] ) ? sanitize_text_field( wp_unslash( $_POST['hashtags'] ) ) : '',
			'cta'        => isset( $_POST['cta'] ) ? sanitize_text_field( wp_unslash( $_POST['cta'] ) ) : '',
			'hide_price' => ! empty( $_POST['hide_price'] ) ? 1 : 0,
		);

		$captions = Templates::build( $product_id, $overrides );

		wp_send_json_success( array( 'captions' => $captions ) );
	}

	/**
	 * Render the metabox.
	 *
	 * @param \WP_Post $post Product post.
	 * @return void
	 */
	public static function render( $post ) {
		$product = wc_get_product( $post->ID );

		if ( ! $product ) {
			echo '<p>' . esc_html__( 'Save the product first to compose a social post.', 'decorchi-core' ) . '</p>';

			return;
		}

		wp_enqueue_style(
			'dccore-social-composer',
			DCCORE_URL . 'assets/social-composer.css',
			array(),
			DCCORE_VERSION
		);

		wp_enqueue_script(
			'dccore-social-composer',
			DCCORE_URL . 'assets/social-composer.js',
			array(),
			DCCORE_VERSION,
			true
		);

		$captions = Templates::build( $post->ID );
		$image_id = $product->get_image_id();
		$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
		$full     = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
		$tags     = (string) get_option( 'dccore_social_default_tags', '#دکورچی #دکور_چوبی #هدیه_چوبی' );

		wp_localize_script(
			'dccore-social-composer',
			'dcSocial',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::AJAX ),
				'product' => $post->ID,
				'i18n'    => array(
					'copied'  => __( 'Copied!', 'decorchi-core' ),
					'copy'    => __( 'Copy caption', 'decorchi-core' ),
					'loading' => __( 'Updating…', 'decorchi-core' ),
				),
			)
		);

		echo '<div class="dc-soc" id="dc-soc">';

		// Controls.
		echo '<div class="dc-soc__controls">';

		echo '<p class="dc-soc__field"><label for="dc-soc-title">' . esc_html__( 'Title', 'decorchi-core' ) . '</label>';
		echo '<input type="text" id="dc-soc-title" value="' . esc_attr( $product->get_name() ) . '"></p>';

		echo '<p class="dc-soc__field"><label for="dc-soc-intro">' . esc_html__( 'Intro text', 'decorchi-core' ) . '</label>';
		echo '<textarea id="dc-soc-intro" rows="3" placeholder="' . esc_attr__( 'A short, warm description. Leave empty to use the product summary.', 'decorchi-core' ) . '">' . esc_textarea( wp_strip_all_tags( $product->get_short_description() ) ) . '</textarea></p>';

		echo '<p class="dc-soc__field"><label for="dc-soc-cta">' . esc_html__( 'Call to action', 'decorchi-core' ) . '</label>';
		echo '<input type="text" id="dc-soc-cta" value="' . esc_attr__( 'برای سفارش و مشاهده جزئیات به سایت سر بزنید.', 'decorchi-core' ) . '"></p>';

		echo '<p class="dc-soc__field"><label for="dc-soc-tags">' . esc_html__( 'Hashtags', 'decorchi-core' ) . '</label>';
		echo '<input type="text" id="dc-soc-tags" dir="ltr" value="' . esc_attr( $tags ) . '"></p>';

		echo '<p class="dc-soc__field dc-soc__field--check"><label><input type="checkbox" id="dc-soc-hideprice"> ' . esc_html__( 'Hide price in captions', 'decorchi-core' ) . '</label></p>';

		echo '<button type="button" class="button dc-soc__refresh" id="dc-soc-refresh">' . esc_html__( 'Update previews', 'decorchi-core' ) . '</button>';

		echo '</div>';

		// Image.
		if ( $image ) {
			echo '<div class="dc-soc__image">';
			echo '<img src="' . esc_url( $image ) . '" alt="">';
			echo '<a class="button" href="' . esc_url( $full ? $full : $image ) . '" download target="_blank" rel="noopener">' . esc_html__( 'Download image', 'decorchi-core' ) . '</a>';
			echo '</div>';
		} else {
			echo '<div class="dc-soc__image dc-soc__image--empty"><p>' . esc_html__( 'Set a product image to share a visual with your post.', 'decorchi-core' ) . '</p></div>';
		}

		// Cards.
		echo '<div class="dc-soc__cards">';

		$networks = array(
			'instagram' => __( 'Instagram', 'decorchi-core' ),
			'telegram'  => __( 'Telegram', 'decorchi-core' ),
			'bale'      => __( 'Bale', 'decorchi-core' ),
		);

		foreach ( $networks as $key => $label ) {
			echo '<div class="dc-soc__card dc-soc__card--' . esc_attr( $key ) . '">';
			echo '<div class="dc-soc__card-head"><b>' . esc_html( $label ) . '</b>';
			echo '<button type="button" class="dc-soc__copy" data-net="' . esc_attr( $key ) . '">' . esc_html__( 'Copy caption', 'decorchi-core' ) . '</button></div>';
			echo '<textarea class="dc-soc__text" data-net="' . esc_attr( $key ) . '" rows="12" readonly>' . esc_textarea( isset( $captions[ $key ] ) ? $captions[ $key ] : '' ) . '</textarea>';
			echo '</div>';
		}

		echo '</div>';

		echo '<p class="dc-soc__note">' . esc_html__( 'Captions are ready to paste. Edit any caption by hand before copying if you like.', 'decorchi-core' ) . '</p>';

		echo '</div>';
	}
}