<?php
namespace Decorchi\Core\Social;

defined( 'ABSPATH' ) || exit;

/**
 * Builds per-network captions from a product.
 *
 * Each network has its own tone and limits:
 * - Instagram: emoji-rich, hashtag block, no bare links in body.
 * - Telegram:  clean, one strong line, link at the end.
 * - Bale:      similar to Telegram, Persian-first.
 *
 * All text is plain, ready to copy. Templates are filterable so the
 * theme or another plugin can override them.
 */
class Templates {

	/**
	 * Build the three captions for a product.
	 *
	 * @param int   $product_id Product ID.
	 * @param array $overrides  Optional field overrides from the UI.
	 * @return array array keyed by network with caption strings.
	 */
	public static function build( $product_id, array $overrides = array() ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return array(
				'instagram' => '',
				'telegram'  => '',
				'bale'      => '',
			);
		}

		$data = self::collect( $product, $overrides );

		return array(
			'instagram' => self::instagram( $data ),
			'telegram'  => self::telegram( $data ),
			'bale'      => self::bale( $data ),
		);
	}

	/**
	 * Collect the shared fields used by every template.
	 *
	 * @param \WC_Product $product   Product.
	 * @param array       $overrides Overrides from the UI.
	 * @return array
	 */
	private static function collect( $product, array $overrides ) {
		$name = isset( $overrides['title'] ) && '' !== $overrides['title']
			? $overrides['title']
			: $product->get_name();

		$intro = isset( $overrides['intro'] ) && '' !== $overrides['intro']
			? $overrides['intro']
			: wp_strip_all_tags( $product->get_short_description() );

		if ( '' === $intro ) {
			$intro = wp_trim_words( wp_strip_all_tags( $product->get_description() ), 30 );
		}

		$price_line = '';

		if ( empty( $overrides['hide_price'] ) ) {
			$price = (float) $product->get_price();

			if ( $price > 0 ) {
				$price_line = sprintf(
					/* translators: %s: formatted price */
					__( 'قیمت: %s', 'decorchi-core' ),
					wp_strip_all_tags( wc_price( $price ) )
				);
			}
		}

		$url = isset( $overrides['url'] ) && '' !== $overrides['url']
			? esc_url_raw( $overrides['url'] )
			: get_permalink( $product->get_id() );

		$tags = isset( $overrides['hashtags'] ) && '' !== $overrides['hashtags']
			? $overrides['hashtags']
			: (string) get_option( 'dccore_social_default_tags', '#دکورچی #دکور_چوبی #هدیه_چوبی' );

		$cta = isset( $overrides['cta'] ) && '' !== $overrides['cta']
			? $overrides['cta']
			: __( 'برای سفارش و مشاهده جزئیات به سایت سر بزنید.', 'decorchi-core' );

		$data = array(
			'name'       => trim( wp_strip_all_tags( $name ) ),
			'intro'      => trim( $intro ),
			'price_line' => $price_line,
			'url'        => $url,
			'hashtags'   => trim( $tags ),
			'cta'        => trim( $cta ),
		);

		/**
		 * Filters the data used to build social captions.
		 *
		 * @param array       $data    Collected fields.
		 * @param \WC_Product $product Product.
		 */
		return apply_filters( 'dccore_social_caption_data', $data, $product );
	}

	/**
	 * Instagram caption.
	 *
	 * @param array $d Data.
	 * @return string
	 */
	private static function instagram( array $d ) {
		$lines = array();

		$lines[] = '🪵 ' . $d['name'];

		if ( $d['intro'] ) {
			$lines[] = '';
			$lines[] = $d['intro'];
		}

		$lines[] = '';

		$lines[] = '✨ ساخت کارگاه دکورچی با برش لیزری';
		$lines[] = '🎁 قابل حکاکی نام و لوگو';
		$lines[] = '🚚 ارسال به سراسر کشور';

		if ( $d['price_line'] ) {
			$lines[] = '';
			$lines[] = '💰 ' . $d['price_line'];
		}

		$lines[] = '';
		$lines[] = '📩 ' . __( 'سفارش از طریق دایرکت یا لینک بیو', 'decorchi-core' );

		if ( $d['hashtags'] ) {
			$lines[] = '';
			$lines[] = $d['hashtags'];
		}

		return self::join( $lines );
	}

	/**
	 * Telegram caption.
	 *
	 * @param array $d Data.
	 * @return string
	 */
	private static function telegram( array $d ) {
		$lines = array();

		$lines[] = '🪵 ' . $d['name'];

		if ( $d['intro'] ) {
			$lines[] = '';
			$lines[] = $d['intro'];
		}

		$lines[] = '';
		$lines[] = '• ' . __( 'برش لیزری روی چوب', 'decorchi-core' );
		$lines[] = '• ' . __( 'قابل حکاکی نام و لوگو', 'decorchi-core' );
		$lines[] = '• ' . __( 'ارسال سراسری', 'decorchi-core' );

		if ( $d['price_line'] ) {
			$lines[] = '';
			$lines[] = '💰 ' . $d['price_line'];
		}

		if ( $d['url'] ) {
			$lines[] = '';
			$lines[] = '👉 ' . $d['cta'];
			$lines[] = $d['url'];
		}

		return self::join( $lines );
	}

	/**
	 * Bale caption.
	 *
	 * @param array $d Data.
	 * @return string
	 */
	private static function bale( array $d ) {
		$lines = array();

		$lines[] = '✨ ' . $d['name'];

		if ( $d['intro'] ) {
			$lines[] = '';
			$lines[] = $d['intro'];
		}

		$lines[] = '';
		$lines[] = '🪵 ' . __( 'دست‌ساز در کارگاه دکورچی', 'decorchi-core' );
		$lines[] = '🎁 ' . __( 'مناسب هدیه و سفارش سازمانی', 'decorchi-core' );

		if ( $d['price_line'] ) {
			$lines[] = '';
			$lines[] = '💰 ' . $d['price_line'];
		}

		if ( $d['url'] ) {
			$lines[] = '';
			$lines[] = '🔗 ' . $d['cta'];
			$lines[] = $d['url'];
		}

		return self::join( $lines );
	}

	/**
	 * Join lines and collapse extra blank lines.
	 *
	 * @param array $lines Lines.
	 * @return string
	 */
	private static function join( array $lines ) {
		$text = implode( "\n", $lines );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}
}