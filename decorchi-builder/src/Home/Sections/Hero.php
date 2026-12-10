<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Hero section.
 *
 * Mirrors the theme hero: eyebrow, title with emphasis, lead text,
 * two CTAs and feature pills. The capsule scene is reused from the theme.
 */
class Hero {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'        => array(
				'type'    => 'text',
				'default' => 'Laser-cut décor · Malard',
				'max'     => 80,
			),
			'title'          => array(
				'type'    => 'text',
				'default' => 'دکور چوبی با طرح هندسی و برش لیزری',
				'max'     => 140,
			),
			'title_emphasis' => array(
				'type'    => 'text',
				'default' => 'طرح هندسی',
				'max'     => 60,
			),
			'lead'           => array(
				'type'    => 'textarea',
				'default' => 'ساعت، جاشمعی، گلدان و تابلو؛ سبک، دقیق و قابل شخصی‌سازی با متن و لوگوی شما.',
				'max'     => 320,
			),
			'cta_primary_label' => array(
				'type'    => 'text',
				'default' => 'مشاهده فروشگاه',
				'max'     => 40,
			),
			'cta_primary_url'   => array(
				'type'    => 'text',
				'default' => 'shop',
				'max'     => 300,
			),
			'cta_secondary_label' => array(
				'type'    => 'text',
				'default' => 'قیمت عمده و همکاری',
				'max'     => 40,
			),
			'cta_secondary_url'   => array(
				'type'    => 'text',
				'default' => 'partners',
				'max'     => 300,
			),
			'pills'          => array(
				'type'   => 'repeater',
				'limit'  => 4,
				'fields' => array(
					'label' => array(
						'type' => 'text',
						'max'  => 40,
					),
				),
			),
			'show_scene'     => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
	}

	/**
	 * Render the hero.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$primary = Helpers::link(
			isset( $data['cta_primary_url'] ) ? $data['cta_primary_url'] : 'shop',
			Helpers::link( 'shop' )
		);

		$secondary = Helpers::link(
			isset( $data['cta_secondary_url'] ) ? $data['cta_secondary_url'] : 'partners',
			Helpers::link( 'partners' )
		);

		$title = isset( $data['title'] ) ? $data['title'] : '';
		$emph  = isset( $data['title_emphasis'] ) ? $data['title_emphasis'] : '';

		if ( '' !== $emph && false !== mb_strpos( $title, $emph ) ) {
			$title_html = str_replace(
				$emph,
				'<em>' . esc_html( $emph ) . '</em>',
				esc_html( $title )
			);
		} else {
			$title_html = esc_html( $title );
		}

		Helpers::art_sprite();

		echo '<div class="dch-wrap dch-hero">';
		echo '<div>';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dch-en">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h1>' . $title_html . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.

		if ( ! empty( $data['lead'] ) ) {
			echo '<p>' . esc_html( $data['lead'] ) . '</p>';
		}

		echo '<div class="dch-cta">';

		if ( ! empty( $data['cta_primary_label'] ) ) {
			echo '<a class="dch-btn" href="' . esc_url( $primary ) . '">' .
				esc_html( $data['cta_primary_label'] ) . '</a>';
		}

		if ( ! empty( $data['cta_secondary_label'] ) ) {
			echo '<a class="dch-link" href="' . esc_url( $secondary ) . '">' .
				esc_html( $data['cta_secondary_label'] ) . '</a>';
		}

		echo '</div>';

		$pills = isset( $data['pills'] ) && is_array( $data['pills'] )
			? $data['pills']
			: array();

		if ( $pills ) {
			echo '<div class="dch-pills">';

			foreach ( $pills as $pill ) {
				$label = isset( $pill['label'] ) ? $pill['label'] : '';

				if ( '' !== $label ) {
					echo '<span><i></i>' . esc_html( $label ) . '</span>';
				}
			}

			echo '</div>';
		}

		echo '</div>';

		if (
			! empty( $data['show_scene'] ) &&
			function_exists( 'decorchi_hero_scene' )
		) {
			echo '<div class="dch-stage">';
			decorchi_hero_scene();
			echo '</div>';
		}

		echo '</div>';
	}
}