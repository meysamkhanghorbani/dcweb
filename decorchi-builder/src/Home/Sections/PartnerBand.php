<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Partner / B2B band.
 *
 * Shows wholesale and affiliate benefits, commission tiers and the right
 * call to action for the current visitor:
 *
 * - guest or customer: register as a partner
 * - pending partner:   review notice
 * - approved partner:  go to the partner panel
 *
 * Tier numbers are editable here so the section works before the
 * commission engine exists. When Decorchi Core exposes live rates, the
 * dcb_partner_band_tiers filter can replace them.
 */
class PartnerBand {

	/**
	 * Available benefit icons.
	 *
	 * @return array
	 */
	public static function icons() {
		return array(
			'price'    => __( 'Price tag', 'decorchi-builder' ),
			'chart'    => __( 'Growth', 'decorchi-builder' ),
			'box'      => __( 'Bulk order', 'decorchi-builder' ),
			'engrave'  => __( 'Custom engraving', 'decorchi-builder' ),
			'truck'    => __( 'Shipping', 'decorchi-builder' ),
			'support'  => __( 'Support', 'decorchi-builder' ),
		);
	}

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'theme'          => array(
				'type'    => 'select',
				'default' => 'dark',
				'options' => array(
					'dark'  => 'Dark band',
					'light' => 'Light band',
				),
			),
			'eyebrow'        => array(
				'type'    => 'text',
				'default' => 'Partner program',
				'max'     => 80,
			),
			'title'          => array(
				'type'    => 'text',
				'default' => 'با دکورچی بفروش، پورسانت بگیر',
				'max'     => 140,
			),
			'title_emphasis' => array(
				'type'    => 'text',
				'default' => 'پورسانت بگیر',
				'max'     => 60,
			),
			'lead'           => array(
				'type'    => 'textarea',
				'default' => 'قیمت همکاری روی همه محصولات، پورسانت پلکانی ماهانه و پنل اختصاصی برای پیگیری فروش و تسویه.',
				'max'     => 320,
			),
			'benefits'       => array(
				'type'   => 'repeater',
				'limit'  => 6,
				'fields' => array(
					'icon'  => array(
						'type'    => 'select',
						'default' => 'price',
						'options' => array(
							'price'   => 'Price tag',
							'chart'   => 'Growth',
							'box'     => 'Bulk order',
							'engrave' => 'Custom engraving',
							'truck'   => 'Shipping',
							'support' => 'Support',
						),
					),
					'title' => array(
						'type' => 'text',
						'max'  => 60,
					),
					'text'  => array(
						'type' => 'textarea',
						'max'  => 160,
					),
				),
			),
			'show_tiers'     => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'tiers_title'    => array(
				'type'    => 'text',
				'default' => 'پاداش پلکانی ماهانه',
				'max'     => 80,
			),
			'tiers_note'     => array(
				'type'    => 'text',
				'default' => 'پاداش در پایان ماه روی همه سفارش‌های همان ماه اعمال می‌شود.',
				'max'     => 160,
			),
			'tiers'          => array(
				'type'   => 'repeater',
				'limit'  => 5,
				'fields' => array(
					'label' => array(
						'type' => 'text',
						'max'  => 40,
					),
					'range' => array(
						'type' => 'text',
						'max'  => 60,
					),
					'rate'  => array(
						'type' => 'text',
						'max'  => 30,
					),
				),
			),
			'stats'          => array(
				'type'   => 'repeater',
				'limit'  => 4,
				'fields' => array(
					'value' => array(
						'type' => 'text',
						'max'  => 20,
					),
					'label' => array(
						'type' => 'text',
						'max'  => 50,
					),
				),
			),
			'cta_primary_label'   => array(
				'type'    => 'text',
				'default' => 'ثبت‌نام همکار',
				'max'     => 40,
			),
			'cta_primary_url'     => array(
				'type'    => 'text',
				'default' => 'partners',
				'max'     => 300,
			),
			'cta_secondary_label' => array(
				'type'    => 'text',
				'default' => 'استعلام قیمت عمده',
				'max'     => 40,
			),
			'cta_secondary_url'   => array(
				'type'    => 'text',
				'default' => 'request',
				'max'     => 300,
			),
			'panel_label'    => array(
				'type'    => 'text',
				'default' => 'ورود به پنل همکار',
				'max'     => 40,
			),
			'pending_text'   => array(
				'type'    => 'text',
				'default' => 'درخواست همکاری شما در حال بررسی است. به‌محض تأیید، قیمت همکاری فعال می‌شود.',
				'max'     => 200,
			),
		);
	}

	/**
	 * Default benefits when none are configured.
	 *
	 * @return array
	 */
	private static function default_benefits() {
		return array(
			array(
				'icon'  => 'price',
				'title' => __( 'قیمت همکاری', 'decorchi-builder' ),
				'text'  => __( 'قیمت اختصاصی روی همه محصولات، جدا از تخفیف‌های فروشگاه.', 'decorchi-builder' ),
			),
			array(
				'icon'  => 'chart',
				'title' => __( 'پورسانت پلکانی', 'decorchi-builder' ),
				'text'  => __( 'هرچه فروش ماهانه بیشتر شود، درصد پورسانت بالاتر می‌رود.', 'decorchi-builder' ),
			),
			array(
				'icon'  => 'engrave',
				'title' => __( 'سفارش با لوگو', 'decorchi-builder' ),
				'text'  => __( 'حکاکی لوگو و متن دلخواه روی سفارش‌های سازمانی.', 'decorchi-builder' ),
			),
			array(
				'icon'  => 'box',
				'title' => __( 'تولید عمده', 'decorchi-builder' ),
				'text'  => __( 'ظرفیت تولید با لیزر و CNC برای سفارش‌های تعداد بالا.', 'decorchi-builder' ),
			),
		);
	}

	/**
	 * Default tiers when none are configured.
	 *
	 * @return array
	 */
	private static function default_tiers() {
		return array(
			array(
				'label' => __( 'پایه', 'decorchi-builder' ),
				'range' => __( 'تا ۲۰ میلیون تومان', 'decorchi-builder' ),
				'rate'  => __( 'بدون پاداش', 'decorchi-builder' ),
			),
			array(
				'label' => __( 'نقره‌ای', 'decorchi-builder' ),
				'range' => __( '۲۰ تا ۶۰ میلیون تومان', 'decorchi-builder' ),
				'rate'  => '+۱٪',
			),
			array(
				'label' => __( 'طلایی', 'decorchi-builder' ),
				'range' => __( 'بالای ۶۰ میلیون تومان', 'decorchi-builder' ),
				'rate'  => '+۲٪',
			),
		);
	}

	/**
	 * Inline SVG icon markup.
	 *
	 * @param string $key Icon key.
	 * @return string
	 */
	private static function icon( $key ) {
		$paths = array(
			'price'   => '<path d="M3 12V5a2 2 0 0 1 2-2h7l9 9-9 9-9-9Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="8" cy="8" r="1.6" fill="currentColor"/>',
			'chart'   => '<path d="M4 19V9m5 10V5m5 14v-7m5 7V8" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>',
			'box'     => '<path d="M3 8 12 4l9 4-9 4-9-4Zm0 0v8l9 4 9-4V8" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>',
			'engrave' => '<path d="M4 20h4L20 8a2.8 2.8 0 0 0-4-4L4 16v4Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 6l4 4" stroke="currentColor" stroke-width="1.7"/>',
			'truck'   => '<path d="M3 7h10v9H3V7Zm10 3h4l3 3v3h-7v-6Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><circle cx="7" cy="18" r="1.8" stroke="currentColor" stroke-width="1.6"/><circle cx="17" cy="18" r="1.8" stroke="currentColor" stroke-width="1.6"/>',
			'support' => '<circle cx="12" cy="12" r="8.4" stroke="currentColor" stroke-width="1.7"/><path d="M9.6 10a2.5 2.5 0 1 1 3.3 2.4c-.6.2-.9.7-.9 1.3v.4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/><circle cx="12" cy="17" r="1" fill="currentColor"/>',
		);

		$key = isset( $paths[ $key ] ) ? $key : 'price';

		return '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true">' . $paths[ $key ] . '</svg>';
	}

	/**
	 * Current visitor partner state.
	 *
	 * @return string guest|pending|partner
	 */
	private static function state() {
		if ( ! is_user_logged_in() || ! class_exists( '\Decorchi\Core\Helpers' ) ) {
			return 'guest';
		}

		$uid     = get_current_user_id();
		$helpers = '\Decorchi\Core\Helpers';

		if ( method_exists( $helpers, 'is_pending' ) && $helpers::is_pending( $uid ) ) {
			return 'pending';
		}

		if ( method_exists( $helpers, 'is_partner' ) && $helpers::is_partner( $uid ) ) {
			return 'partner';
		}

		return 'guest';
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

		$theme = ( isset( $data['theme'] ) && 'light' === $data['theme'] ) ? 'light' : 'dark';

		$benefits = ! empty( $data['benefits'] ) && is_array( $data['benefits'] )
			? array_filter(
				$data['benefits'],
				static function ( $row ) {
					return ! empty( $row['title'] );
				}
			)
			: array();

		if ( ! $benefits ) {
			$benefits = self::default_benefits();
		}

		$tiers = ! empty( $data['tiers'] ) && is_array( $data['tiers'] )
			? array_filter(
				$data['tiers'],
				static function ( $row ) {
					return ! empty( $row['label'] );
				}
			)
			: array();

		if ( ! $tiers ) {
			$tiers = self::default_tiers();
		}

		/**
		 * Filters the commission tiers shown in the partner band.
		 *
		 * Decorchi Core can replace these with live settings later.
		 *
		 * @param array $tiers Tier rows.
		 */
		$tiers = apply_filters( 'dcb_partner_band_tiers', $tiers );

		$stats = ! empty( $data['stats'] ) && is_array( $data['stats'] )
			? array_filter(
				$data['stats'],
				static function ( $row ) {
					return ! empty( $row['value'] );
				}
			)
			: array();

		$title = isset( $data['title'] ) ? $data['title'] : '';
		$emph  = isset( $data['title_emphasis'] ) ? $data['title_emphasis'] : '';

		$title_html = ( '' !== $emph && false !== mb_strpos( $title, $emph ) )
			? str_replace( $emph, '<em>' . esc_html( $emph ) . '</em>', esc_html( $title ) )
			: esc_html( $title );

		$state = self::state();

		echo '<div class="dcb-partner dcb-partner--' . esc_attr( $theme ) . '">';
		echo '<div class="dch-wrap dcb-partner__inner">';

		// Intro column.
		echo '<div class="dcb-partner__intro">';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dcb-partner__title">' . $title_html . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( ! empty( $data['lead'] ) ) {
			echo '<p class="dcb-partner__lead">' . esc_html( $data['lead'] ) . '</p>';
		}

		self::render_actions( $data, $state );

		if ( $stats ) {
			echo '<div class="dcb-partner__stats">';

			foreach ( $stats as $stat ) {
				echo '<div class="dcb-partner__stat"><b>' . esc_html( $stat['value'] ) . '</b>';

				if ( ! empty( $stat['label'] ) ) {
					echo '<span>' . esc_html( $stat['label'] ) . '</span>';
				}

				echo '</div>';
			}

			echo '</div>';
		}

		echo '</div>';

		// Cards column.
		echo '<div class="dcb-partner__cards">';

		foreach ( $benefits as $benefit ) {
			echo '<div class="dcb-partner__card">';
			echo '<span class="dcb-partner__icon">' . self::icon( isset( $benefit['icon'] ) ? $benefit['icon'] : 'price' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<b>' . esc_html( $benefit['title'] ) . '</b>';

			if ( ! empty( $benefit['text'] ) ) {
				echo '<p>' . esc_html( $benefit['text'] ) . '</p>';
			}

			echo '</div>';
		}

		echo '</div>';

		echo '</div>';

		// Tiers.
		if ( ! empty( $data['show_tiers'] ) && $tiers ) {
			echo '<div class="dch-wrap dcb-partner__tiers">';

			if ( ! empty( $data['tiers_title'] ) ) {
				echo '<h3>' . esc_html( $data['tiers_title'] ) . '</h3>';
			}

			echo '<div class="dcb-partner__tierlist">';

			$index = 1;

			foreach ( $tiers as $tier ) {
				echo '<div class="dcb-partner__tier">';
				echo '<span class="dcb-partner__tiernum">' . esc_html( number_format_i18n( $index ) ) . '</span>';
				echo '<b>' . esc_html( $tier['label'] ) . '</b>';

				if ( ! empty( $tier['range'] ) ) {
					echo '<span class="dcb-partner__tierrange">' . esc_html( $tier['range'] ) . '</span>';
				}

				if ( ! empty( $tier['rate'] ) ) {
					echo '<span class="dcb-partner__tierrate">' . esc_html( $tier['rate'] ) . '</span>';
				}

				echo '</div>';

				++$index;
			}

			echo '</div>';

			if ( ! empty( $data['tiers_note'] ) ) {
				echo '<p class="dcb-partner__note">' . esc_html( $data['tiers_note'] ) . '</p>';
			}

			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Render the call to action area based on visitor state.
	 *
	 * @param array  $data  Section data.
	 * @param string $state guest|pending|partner.
	 * @return void
	 */
	private static function render_actions( array $data, $state ) {
		if ( 'pending' === $state ) {
			echo '<div class="dcb-partner__notice" role="status">';
			echo esc_html(
				! empty( $data['pending_text'] )
					? $data['pending_text']
					: __( 'درخواست همکاری شما در حال بررسی است.', 'decorchi-builder' )
			);
			echo '</div>';

			return;
		}

		echo '<div class="dcb-partner__cta">';

		if ( 'partner' === $state ) {
			$panel_url = function_exists( 'wc_get_page_permalink' )
				? wc_get_page_permalink( 'myaccount' )
				: home_url( '/' );

			$panel_label = ! empty( $data['panel_label'] )
				? $data['panel_label']
				: __( 'ورود به پنل همکار', 'decorchi-builder' );

			echo '<a class="dcb-partner__btn" href="' . esc_url( $panel_url ) . '">' . esc_html( $panel_label ) . '</a>';
		} elseif ( ! empty( $data['cta_primary_label'] ) ) {
			$primary = Helpers::link(
				isset( $data['cta_primary_url'] ) ? $data['cta_primary_url'] : 'partners',
				Helpers::link( 'partners' )
			);

			echo '<a class="dcb-partner__btn" href="' . esc_url( $primary ) . '">' . esc_html( $data['cta_primary_label'] ) . '</a>';
		}

		if ( ! empty( $data['cta_secondary_label'] ) ) {
			$secondary = Helpers::link(
				isset( $data['cta_secondary_url'] ) ? $data['cta_secondary_url'] : 'request',
				Helpers::link( 'request' )
			);

			echo '<a class="dcb-partner__ghost" href="' . esc_url( $secondary ) . '">' . esc_html( $data['cta_secondary_label'] ) . '</a>';
		}

		echo '</div>';
	}
}