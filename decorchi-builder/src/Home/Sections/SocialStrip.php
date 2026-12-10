<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Social strip.
 *
 * Shows the brand's messaging and social channels. Any channel left
 * empty is hidden, so bots and future channels can be added later
 * without touching the code.
 */
class SocialStrip {

	/**
	 * Channel definitions.
	 *
	 * @return array
	 */
	private static function channels() {
		return array(
			'instagram' => array(
				'label' => __( 'اینستاگرام', 'decorchi-builder' ),
				'note'  => __( 'طرح‌ها و نمونه‌کارها', 'decorchi-builder' ),
				'color' => '#C1458A',
			),
			'telegram'  => array(
				'label' => __( 'تلگرام', 'decorchi-builder' ),
				'note'  => __( 'اعلام محصول جدید', 'decorchi-builder' ),
				'color' => '#2AA3DA',
			),
			'bale'      => array(
				'label' => __( 'بله', 'decorchi-builder' ),
				'note'  => __( 'کانال داخلی و پشتیبانی', 'decorchi-builder' ),
				'color' => '#1B9C85',
			),
			'whatsapp'  => array(
				'label' => __( 'واتساپ', 'decorchi-builder' ),
				'note'  => __( 'پاسخ سریع به سفارش', 'decorchi-builder' ),
				'color' => '#3DAF5B',
			),
		);
	}

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		$fields = array(
			'eyebrow' => array(
				'type'    => 'text',
				'default' => 'Follow Decorchi',
				'max'     => 80,
			),
			'title'   => array(
				'type'    => 'text',
				'default' => 'هر روز یک طرح تازه',
				'max'     => 120,
			),
			'lead'    => array(
				'type'    => 'textarea',
				'default' => 'محصول جدید، پشت صحنه کارگاه و تخفیف‌های مناسبتی را اول از همه آنجا می‌گذاریم.',
				'max'     => 260,
			),
			'phone'   => array(
				'type' => 'text',
				'max'  => 30,
			),
		);

		foreach ( array_keys( self::channels() ) as $key ) {
			$fields[ $key ] = array(
				'type' => 'text',
				'max'  => 200,
			);
		}

		return $fields;
	}

	/**
	 * Inline SVG icon for a channel.
	 *
	 * @param string $key Channel key.
	 * @return string
	 */
	private static function icon( $key ) {
		$icons = array(
			'instagram' => '<rect x="3.6" y="3.6" width="16.8" height="16.8" rx="5" stroke="currentColor" stroke-width="1.8"/><circle cx="12" cy="12" r="4" stroke="currentColor" stroke-width="1.8"/><circle cx="17" cy="7" r="1.2" fill="currentColor"/>',
			'telegram'  => '<path d="M21 4 2.8 11.2c-.9.4-.9 1.1.1 1.4l4.6 1.4 1.7 5.2c.3.8.8.9 1.4.3l2.5-2.4 4.7 3.5c.9.5 1.5.2 1.7-.8L21.9 5c.2-1-.3-1.4-.9-1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
			'bale'      => '<path d="M4 12a8 8 0 1 1 3.2 6.4L4 20l1.3-3.4A7.9 7.9 0 0 1 4 12Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 12h6M9 9h6M9 15h3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
			'whatsapp'  => '<path d="M4 20l1.4-3.9A8 8 0 1 1 8.6 19L4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.4 9.6c.4 2.6 2.4 4.6 5 5l.9-1.4 1.8.8c-.4 1.3-1.8 1.9-3.1 1.5a8 8 0 0 1-5.5-5.5c-.4-1.3.2-2.7 1.5-3.1l.8 1.8-1.4.9Z" fill="currentColor"/>',
		);

		$path = isset( $icons[ $key ] ) ? $icons[ $key ] : '';

		return $path
			? '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">' . $path . '</svg>'
			: '';
	}

	/**
	 * Resolve a channel URL from section data or the theme helper.
	 *
	 * @param string $key  Channel key.
	 * @param array  $data Section data.
	 * @return string
	 */
	private static function url( $key, array $data ) {
		$value = isset( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';

		if ( '' === $value && function_exists( 'decorchi_social_links' ) ) {
			$links = decorchi_social_links();

			if ( is_array( $links ) && ! empty( $links[ $key ] ) ) {
				$value = (string) $links[ $key ];
			}
		}

		if ( '' === $value ) {
			return '';
		}

		if ( 'whatsapp' === $key && ! preg_match( '#^https?://#i', $value ) ) {
			$digits = preg_replace( '/[^0-9]/', '', $value );

			return $digits ? 'https://wa.me/' . $digits : '';
		}

		if ( ! preg_match( '#^https?://#i', $value ) ) {
			$handle = ltrim( $value, '@/' );

			switch ( $key ) {
				case 'instagram':
					$value = 'https://instagram.com/' . $handle;
					break;

				case 'telegram':
					$value = 'https://t.me/' . $handle;
					break;

				case 'bale':
					$value = 'https://ble.ir/' . $handle;
					break;

				default:
					return '';
			}
		}

		return esc_url_raw( $value );
	}

	/**
	 * Render the strip.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$items = array();

		foreach ( self::channels() as $key => $channel ) {
			$url = self::url( $key, $data );

			if ( $url ) {
				$items[ $key ] = array_merge( $channel, array( 'url' => $url ) );
			}
		}

		$phone = isset( $data['phone'] ) ? trim( (string) $data['phone'] ) : '';

		if ( ! $items && '' === $phone ) {
			return;
		}

		echo '<div class="dch-wrap dcb-social">';

		echo '<div class="dcb-social__intro">';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dch-h">' . esc_html( isset( $data['title'] ) ? $data['title'] : '' ) . '</h2>';

		if ( ! empty( $data['lead'] ) ) {
			echo '<p class="dcb-social__lead">' . esc_html( $data['lead'] ) . '</p>';
		}

		if ( '' !== $phone ) {
			$tel = preg_replace( '/[^0-9+]/', '', $phone );

			echo '<a class="dcb-social__phone" href="tel:' . esc_attr( $tel ) . '" dir="ltr">' .
				esc_html( $phone ) . '</a>';
		}

		echo '</div>';

		echo '<div class="dcb-social__grid">';

		foreach ( $items as $key => $item ) {
			echo '<a class="dcb-social__card" href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener" style="--ch:' . esc_attr( $item['color'] ) . '">';
			echo '<span class="dcb-social__icon">' . self::icon( $key ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<b>' . esc_html( $item['label'] ) . '</b>';
			echo '<em>' . esc_html( $item['note'] ) . '</em>';
			echo '<i aria-hidden="true">↗</i>';
			echo '</a>';
		}

		echo '</div></div>';
	}
}