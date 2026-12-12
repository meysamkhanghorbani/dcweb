<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Closing call-to-action band.
 *
 * One clear headline, a primary and a secondary action, and direct
 * contact chips (phone, WhatsApp, Telegram, Bale). Optionally prints a
 * fixed contact bar on mobile so calling or messaging is always one tap
 * away. Empty channels are hidden automatically.
 */
class CtaBand {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'theme'               => array(
				'type'    => 'select',
				'default' => 'dark',
				'options' => array(
					'dark'    => 'Dark',
					'primary' => 'Brand green',
					'light'   => 'Light',
				),
			),
			'eyebrow'             => array(
				'type'    => 'text',
				'default' => 'Start your order',
				'max'     => 80,
			),
			'title'               => array(
				'type'    => 'text',
				'default' => 'طرحت را بگو، بقیه‌اش با ما',
				'max'     => 140,
			),
			'title_emphasis'      => array(
				'type'    => 'text',
				'default' => 'با ما',
				'max'     => 60,
			),
			'lead'                => array(
				'type'    => 'textarea',
				'default' => 'برای سفارش با لوگو، خرید عمده یا هدیه سازمانی، استعلام بفرست یا مستقیم پیام بده. معمولاً در کمتر از یک روز کاری پاسخ می‌دهیم.',
				'max'     => 320,
			),
			'cta_primary_label'   => array(
				'type'    => 'text',
				'default' => 'ثبت استعلام',
				'max'     => 40,
			),
			'cta_primary_url'     => array(
				'type'    => 'text',
				'default' => 'request',
				'max'     => 300,
			),
			'cta_secondary_label' => array(
				'type'    => 'text',
				'default' => 'مشاهده فروشگاه',
				'max'     => 40,
			),
			'cta_secondary_url'   => array(
				'type'    => 'text',
				'default' => 'shop',
				'max'     => 300,
			),
			'phone'               => array(
				'type' => 'text',
				'max'  => 30,
			),
			'whatsapp'            => array(
				'type' => 'text',
				'max'  => 200,
			),
			'telegram'            => array(
				'type' => 'text',
				'max'  => 200,
			),
			'bale'                => array(
				'type' => 'text',
				'max'  => 200,
			),
			'sticky_mobile'       => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
	}

	/**
	 * Inline SVG icons.
	 *
	 * @param string $key Icon key.
	 * @return string
	 */
	private static function icon( $key ) {
		$icons = array(
			'phone'    => '<path d="M5 4h3.5l1.6 4-2.2 1.4a11 11 0 0 0 4.7 4.7l1.4-2.2 4 1.6V17a2 2 0 0 1-2 2A14 14 0 0 1 3 6a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
			'whatsapp' => '<path d="M4 20l1.4-3.9A8 8 0 1 1 8.6 19L4 20Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
			'telegram' => '<path d="M21 4 2.8 11.2c-.9.4-.9 1.1.1 1.4l4.6 1.4 1.7 5.2c.3.8.8.9 1.4.3l2.5-2.4 4.7 3.5c.9.5 1.5.2 1.7-.8L21.9 5c.2-1-.3-1.4-.9-1Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
			'bale'     => '<path d="M4 12a8 8 0 1 1 3.2 6.4L4 20l1.3-3.4A7.9 7.9 0 0 1 4 12Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9 10.5h6M9 13.5h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
			'form'     => '<rect x="4" y="3.5" width="16" height="17" rx="3" stroke="currentColor" stroke-width="1.8"/><path d="M8 8.5h8M8 12h8M8 15.5h5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>',
		);

		return isset( $icons[ $key ] )
			? '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">' . $icons[ $key ] . '</svg>'
			: '';
	}

	/**
	 * Read a channel value from section data, falling back to theme links.
	 *
	 * @param string $key  Channel key.
	 * @param array  $data Section data.
	 * @return string
	 */
	private static function raw_channel( $key, array $data ) {
		$value = isset( $data[ $key ] ) ? trim( (string) $data[ $key ] ) : '';

		if ( '' === $value && function_exists( 'decorchi_social_links' ) ) {
			$links = decorchi_social_links();

			if ( is_array( $links ) && ! empty( $links[ $key ] ) ) {
				$value = trim( (string) $links[ $key ] );
			}
		}

		return $value;
	}

	/**
	 * Build the list of available contact channels.
	 *
	 * @param array $data Section data.
	 * @return array key => array( label, url, short )
	 */
	private static function contacts( array $data ) {
		$out = array();

		$phone = isset( $data['phone'] ) ? trim( (string) $data['phone'] ) : '';

		if ( '' !== $phone ) {
			$tel = preg_replace( '/[^0-9+]/', '', strtr( $phone, array_combine( array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), range( 0, 9 ) ) ) );

			if ( $tel ) {
				$out['phone'] = array(
					'label' => $phone,
					'short' => __( 'تماس', 'decorchi-builder' ),
					'url'   => 'tel:' . $tel,
				);
			}
		}

		$map = array(
			'whatsapp' => array( __( 'واتساپ', 'decorchi-builder' ), 'https://wa.me/' ),
			'telegram' => array( __( 'تلگرام', 'decorchi-builder' ), 'https://t.me/' ),
			'bale'     => array( __( 'بله', 'decorchi-builder' ), 'https://ble.ir/' ),
		);

		foreach ( $map as $key => $info ) {
			$value = self::raw_channel( $key, $data );

			if ( '' === $value ) {
				continue;
			}

			if ( ! preg_match( '#^https?://#i', $value ) ) {
				$handle = 'whatsapp' === $key
					? preg_replace( '/[^0-9]/', '', $value )
					: ltrim( $value, '@/' );

				if ( '' === $handle ) {
					continue;
				}

				$value = $info[1] . $handle;
			}

			$out[ $key ] = array(
				'label' => $info[0],
				'short' => $info[0],
				'url'   => esc_url_raw( $value ),
			);
		}

		return $out;
	}

	/**
	 * Render the band.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$theme = isset( $data['theme'] ) && in_array( $data['theme'], array( 'dark', 'primary', 'light' ), true )
			? $data['theme']
			: 'dark';

		$title = isset( $data['title'] ) ? $data['title'] : '';
		$emph  = isset( $data['title_emphasis'] ) ? $data['title_emphasis'] : '';

		$title_html = ( '' !== $emph && false !== mb_strpos( $title, $emph ) )
			? str_replace( $emph, '<em>' . esc_html( $emph ) . '</em>', esc_html( $title ) )
			: esc_html( $title );

		$primary_url = Helpers::link(
			isset( $data['cta_primary_url'] ) ? $data['cta_primary_url'] : 'request',
			Helpers::link( 'request' )
		);

		$secondary_url = Helpers::link(
			isset( $data['cta_secondary_url'] ) ? $data['cta_secondary_url'] : 'shop',
			Helpers::link( 'shop' )
		);

		$contacts = self::contacts( $data );

		echo '<div class="dch-wrap">';
		echo '<div class="dcb-cta dcb-cta--' . esc_attr( $theme ) . '">';

		echo '<div class="dcb-cta__text">';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dcb-cta__title">' . $title_html . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.

		if ( ! empty( $data['lead'] ) ) {
			echo '<p class="dcb-cta__lead">' . esc_html( $data['lead'] ) . '</p>';
		}

		echo '</div>';

		echo '<div class="dcb-cta__side">';
		echo '<div class="dcb-cta__buttons">';

		if ( ! empty( $data['cta_primary_label'] ) ) {
			echo '<a class="dcb-cta__btn" href="' . esc_url( $primary_url ) . '">' . esc_html( $data['cta_primary_label'] ) . '</a>';
		}

		if ( ! empty( $data['cta_secondary_label'] ) ) {
			echo '<a class="dcb-cta__ghost" href="' . esc_url( $secondary_url ) . '">' . esc_html( $data['cta_secondary_label'] ) . '</a>';
		}

		echo '</div>';

		if ( $contacts ) {
			echo '<div class="dcb-cta__contacts">';

			foreach ( $contacts as $key => $contact ) {
				$external = 'phone' !== $key;

				echo '<a class="dcb-cta__chip" href="' . esc_url( $contact['url'], array( 'http', 'https', 'tel' ) ) . '"' .
					( $external ? ' target="_blank" rel="noopener"' : '' ) .
					( 'phone' === $key ? ' dir="ltr"' : '' ) . '>';
				echo self::icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<span>' . esc_html( $contact['label'] ) . '</span>';
				echo '</a>';
			}

			echo '</div>';
		}

		echo '</div>';
		echo '</div>';
		echo '</div>';

		if ( ! empty( $data['sticky_mobile'] ) ) {
			self::mobile_bar( $contacts, $primary_url );
		}
	}

	/**
	 * Fixed contact bar for small screens. Printed once per page.
	 *
	 * @param array  $contacts    Contacts.
	 * @param string $primary_url Request URL.
	 * @return void
	 */
	private static function mobile_bar( array $contacts, $primary_url ) {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$items = array();

		if ( isset( $contacts['phone'] ) ) {
			$items[] = array( 'phone', $contacts['phone']['short'], $contacts['phone']['url'], false );
		}

		foreach ( array( 'whatsapp', 'telegram', 'bale' ) as $key ) {
			if ( isset( $contacts[ $key ] ) ) {
				$items[] = array( $key, __( 'پیام', 'decorchi-builder' ), $contacts[ $key ]['url'], true );
				break;
			}
		}

		if ( $primary_url ) {
			$items[] = array( 'form', __( 'استعلام', 'decorchi-builder' ), $primary_url, false );
		}

		if ( count( $items ) < 2 ) {
			return;
		}

		$printed = true;

		echo '<nav class="dcb-mbar" aria-label="' . esc_attr__( 'Quick contact', 'decorchi-builder' ) . '">';

		foreach ( $items as $item ) {
			list( $key, $label, $url, $external ) = $item;

			echo '<a class="dcb-mbar__item dcb-mbar__item--' . esc_attr( $key ) . '" href="' . esc_url( $url, array( 'http', 'https', 'tel' ) ) . '"' .
				( $external ? ' target="_blank" rel="noopener"' : '' ) . '>';
			echo self::icon( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<span>' . esc_html( $label ) . '</span>';
			echo '</a>';
		}

		echo '</nav>';
	}
}