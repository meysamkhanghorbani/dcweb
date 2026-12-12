<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Hero section.
 *
 * Eyebrow, emphasized title, lead, two CTAs, feature pills and the
 * inline decorative SVG scene. The scene is inline SVG, so it needs no
 * image preloading or lazy-loading.
 */
class Hero {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow' => array(
				'type'    => 'text',
				'default' => 'Laser-cut décor · Malard',
				'max'     => 80,
			),
			'title' => array(
				'type'    => 'text',
				'default' => 'دکور چوبی با طرح هندسی و برش لیزری',
				'max'     => 140,
			),
			'title_emphasis' => array(
				'type'    => 'text',
				'default' => 'طرح هندسی',
				'max'     => 60,
			),
			'lead' => array(
				'type'    => 'textarea',
				'default' => 'ساعت، جاشمعی، گلدان و تابلو؛ سبک، دقیق و قابل شخصی‌سازی با متن و لوگوی شما.',
				'max'     => 320,
			),
			'cta_primary_label' => array(
				'type'    => 'text',
				'default' => 'مشاهده فروشگاه',
				'max'     => 40,
			),
			'cta_primary_url' => array(
				'type'    => 'text',
				'default' => 'shop',
				'max'     => 300,
			),
			'cta_secondary_label' => array(
				'type'    => 'text',
				'default' => 'قیمت عمده و همکاری',
				'max'     => 40,
			),
			'cta_secondary_url' => array(
				'type'    => 'text',
				'default' => 'partners',
				'max'     => 300,
			),
			'pills' => array(
				'type'   => 'repeater',
				'limit'  => 4,
				'fields' => array(
					'label' => array(
						'type' => 'text',
						'max'  => 40,
					),
				),
			),
			'show_scene' => array(
				'type'    => 'boolean',
				'default' => true,
			),
		);
	}

	/**
	 * Safely escaped title with one emphasized phrase.
	 *
	 * @param string $title    Title.
	 * @param string $emphasis Phrase to wrap in <em>.
	 * @return string Safe HTML.
	 */
	private static function title_html( $title, $emphasis ) {
		$title    = (string) $title;
		$emphasis = (string) $emphasis;

		if ( '' === $title || '' === $emphasis ) {
			return esc_html( $title );
		}

		$pos = mb_strpos( $title, $emphasis );

		if ( false === $pos ) {
			return esc_html( $title );
		}

		$before = mb_substr( $title, 0, $pos );
		$after  = mb_substr( $title, $pos + mb_strlen( $emphasis ) );

		return esc_html( $before ) . '<em>' . esc_html( $emphasis ) . '</em>' . esc_html( $after );
	}

	/**
	 * Render feature pills as a semantic list.
	 *
	 * @param array $pills Pill rows.
	 * @return void
	 */
	private static function render_pills( $pills ) {
		if ( ! is_array( $pills ) || empty( $pills ) ) {
			return;
		}

		$labels = array();

		foreach ( array_slice( $pills, 0, 4 ) as $pill ) {
			$label = isset( $pill['label'] ) ? trim( (string) $pill['label'] ) : '';

			if ( '' !== $label ) {
				$labels[] = $label;
			}
		}

		if ( empty( $labels ) ) {
			return;
		}

		echo '<ul class="dch-pills" aria-label="' . esc_attr__( 'Product features', 'decorchi-builder' ) . '">';

		foreach ( $labels as $label ) {
			echo '<li><i aria-hidden="true"></i>' . esc_html( $label ) . '</li>';
		}

		echo '</ul>';
	}

	/**
	 * Render the decorative inline SVG scene.
	 *
	 * @param array $data Section data.
	 * @return void
	 */
	private static function render_scene( $data ) {
		if ( empty( $data['show_scene'] ) || ! function_exists( 'decorchi_hero_scene' ) ) {
			return;
		}

		echo '<div class="dch-stage" aria-hidden="true">';
		decorchi_hero_scene();
		echo '</div>';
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

		$title      = isset( $data['title'] ) ? trim( (string) $data['title'] ) : '';
		$emphasis   = isset( $data['title_emphasis'] ) ? trim( (string) $data['title_emphasis'] ) : '';
		$title_html = self::title_html( $title, $emphasis );

		Helpers::art_sprite();

		echo '<section class="dch-wrap dch-hero" aria-labelledby="dch-hero-title">';
		echo '<div>';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dch-en">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		if ( '' !== $title ) {
			echo '<h1 id="dch-hero-title">' . $title_html . '</h1>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in title_html().
		}

		if ( ! empty( $data['lead'] ) ) {
			echo '<p>' . esc_html( $data['lead'] ) . '</p>';
		}

		if ( ! empty( $data['cta_primary_label'] ) || ! empty( $data['cta_secondary_label'] ) ) {
			echo '<div class="dch-cta">';

			if ( ! empty( $data['cta_primary_label'] ) ) {
				echo '<a class="dch-btn" href="' . esc_url( $primary ) . '">' . esc_html( $data['cta_primary_label'] ) . '</a>';
			}

			if ( ! empty( $data['cta_secondary_label'] ) ) {
				echo '<a class="dch-link" href="' . esc_url( $secondary ) . '">' . esc_html( $data['cta_secondary_label'] ) . '</a>';
			}

			echo '</div>';
		}

		self::render_pills( isset( $data['pills'] ) ? $data['pills'] : array() );

		echo '</div>';

		self::render_scene( $data );

		echo '</section>';
	}
}