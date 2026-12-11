<?php
namespace Decorchi\Builder\Home\Sections;

defined( 'ABSPATH' ) || exit;

/**
 * Sketch Studio section (phase A).
 *
 * A light, mobile-friendly personalization preview. The product image is
 * shown as a pencil sketch using CSS filters. The visitor types custom
 * engraving text, picks a limited wood tone and tilts the object for a
 * subtle 3D feel. No heavy 3D engine is loaded.
 *
 * Each product is defined by the admin: a product id and a base sketch
 * image. Only published products are used.
 */
class SketchStudio {

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		return array(
			'eyebrow'     => array(
				'type'    => 'text',
				'default' => 'Sketch studio',
				'max'     => 80,
			),
			'title'       => array(
				'type'    => 'text',
				'default' => 'محصولت را با دست خودت طراحی کن',
				'max'     => 140,
			),
			'title_emphasis' => array(
				'type'    => 'text',
				'default' => 'با دست خودت',
				'max'     => 60,
			),
			'lead'        => array(
				'type'    => 'textarea',
				'default' => 'نام یا لوگوی دلخواهت را روی محصول بنویس، رنگ چوب را عوض کن و طرح را بچرخان. هر طرحی ساختی، همان را استعلام بگیر.',
				'max'     => 320,
			),
			'engrave_hint' => array(
				'type'    => 'text',
				'default' => 'متن حکاکی…',
				'max'     => 40,
			),
			'engrave_max' => array(
				'type'    => 'integer',
				'default' => 18,
				'min'     => 4,
				'max'     => 40,
			),
			'cta_label'   => array(
				'type'    => 'text',
				'default' => 'استعلام این طرح',
				'max'     => 40,
			),
			'cta_url'     => array(
				'type'    => 'text',
				'default' => 'request',
				'max'     => 300,
			),
			'tones'       => array(
				'type'   => 'repeater',
				'limit'  => 6,
				'fields' => array(
					'label' => array(
						'type' => 'text',
						'max'  => 30,
					),
					'color' => array(
						'type'    => 'color',
						'default' => '#B9825B',
					),
				),
			),
			'items'       => array(
				'type'   => 'repeater',
				'limit'  => 8,
				'fields' => array(
					'product' => array(
						'type' => 'integer',
						'min'  => 0,
					),
					'image'   => array(
						'type' => 'attachment',
					),
					'name'    => array(
						'type' => 'text',
						'max'  => 60,
					),
				),
			),
		);
	}

	/**
	 * Default wood tones when none are configured.
	 *
	 * @return array
	 */
	private static function default_tones() {
		return array(
			array( 'label' => __( 'گردو', 'decorchi-builder' ), 'color' => '#6B4A33' ),
			array( 'label' => __( 'بلوط', 'decorchi-builder' ), 'color' => '#B9825B' ),
			array( 'label' => __( 'افرا', 'decorchi-builder' ), 'color' => '#E8D7BE' ),
			array( 'label' => __( 'زغالی', 'decorchi-builder' ), 'color' => '#2B2B2B' ),
		);
	}

	/**
	 * Resolve the configured items into renderable objects.
	 *
	 * @param array $data Section data.
	 * @return array
	 */
	private static function items( $data ) {
		$raw = isset( $data['items'] ) && is_array( $data['items'] )
			? $data['items']
			: array();

		$items = array();

		foreach ( $raw as $row ) {
			$product_id = isset( $row['product'] ) ? absint( $row['product'] ) : 0;
			$image_id   = isset( $row['image'] ) ? absint( $row['image'] ) : 0;

			$product = $product_id ? wc_get_product( $product_id ) : null;

			if ( $product_id && ( ! $product || 'publish' !== get_post_status( $product_id ) ) ) {
				continue;
			}

			$image_url = '';

			if ( $image_id ) {
				$src = wp_get_attachment_image_src( $image_id, 'large' );

				if ( $src ) {
					$image_url = $src[0];
				}
			}

			if ( ! $image_url && $product ) {
				$image_url = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
			}

			if ( ! $image_url ) {
				continue;
			}

			$name = isset( $row['name'] ) && '' !== $row['name']
				? $row['name']
				: ( $product ? $product->get_name() : '' );

			$items[] = array(
				'id'    => $product_id,
				'name'  => $name,
				'image' => $image_url,
				'url'   => $product ? get_permalink( $product_id ) : '',
			);
		}

		return $items;
	}

	/**
	 * Sanitize callback for tone colors kept valid.
	 *
	 * @param array $tones Raw tones.
	 * @return array
	 */
	private static function tones( $data ) {
		$tones = isset( $data['tones'] ) && is_array( $data['tones'] ) ? $data['tones'] : array();

		$out = array();

		foreach ( $tones as $tone ) {
			$color = isset( $tone['color'] ) ? sanitize_hex_color( $tone['color'] ) : '';

			if ( ! $color ) {
				continue;
			}

			$out[] = array(
				'label' => isset( $tone['label'] ) ? $tone['label'] : '',
				'color' => $color,
			);
		}

		return $out ? $out : self::default_tones();
	}

	/**
	 * Render the section.
	 *
	 * @param array $data    Sanitized data.
	 * @param array $context Render context.
	 * @return void
	 */
	public static function render( $data, $context = array() ) {
		unset( $context );

		$items = self::items( $data );

		if ( ! $items ) {
			return;
		}

		$tones    = self::tones( $data );
		$cta_url  = Helpers::link(
			isset( $data['cta_url'] ) ? $data['cta_url'] : 'request',
			Helpers::link( 'request' )
		);
		$max      = isset( $data['engrave_max'] ) ? max( 4, min( 40, (int) $data['engrave_max'] ) ) : 18;
		$hint     = isset( $data['engrave_hint'] ) ? $data['engrave_hint'] : '';
		$cta_label = isset( $data['cta_label'] ) && '' !== $data['cta_label']
			? $data['cta_label']
			: __( 'استعلام این طرح', 'decorchi-builder' );

		$title = isset( $data['title'] ) ? $data['title'] : '';
		$emph  = isset( $data['title_emphasis'] ) ? $data['title_emphasis'] : '';

		$title_html = ( '' !== $emph && false !== mb_strpos( $title, $emph ) )
			? str_replace( $emph, '<em>' . esc_html( $emph ) . '</em>', esc_html( $title ) )
			: esc_html( $title );

		$config = array(
			'tones'   => $tones,
			'items'   => $items,
			'max'     => $max,
			'cta_url' => $cta_url,
		);

		echo '<div class="dch-wrap dcb-sketch" data-dcb-sketch="' .
			esc_attr( wp_json_encode( $config ) ) . '">';

		echo '<div class="dcb-sketch__intro">';

		if ( ! empty( $data['eyebrow'] ) ) {
			echo '<span class="dcb-eyebrow">' . esc_html( $data['eyebrow'] ) . '</span>';
		}

		echo '<h2 class="dch-h">' . $title_html . '</h2>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( ! empty( $data['lead'] ) ) {
			echo '<p class="dcb-sketch__lead">' . esc_html( $data['lead'] ) . '</p>';
		}

		// Product chooser.
		echo '<div class="dcb-sketch__choose" role="tablist" aria-label="' . esc_attr__( 'Choose a product', 'decorchi-builder' ) . '">';

		foreach ( $items as $i => $item ) {
			echo '<button type="button" class="dcb-sketch__chip" role="tab" data-index="' . (int) $i . '"' .
				( 0 === $i ? ' aria-selected="true"' : ' aria-selected="false"' ) . '>' .
				esc_html( $item['name'] ) . '</button>';
		}

		echo '</div>';

		// Engrave input.
		echo '<label class="dcb-sketch__field">';
		echo '<span>' . esc_html__( 'متن حکاکی', 'decorchi-builder' ) . '</span>';
		echo '<input type="text" class="dcb-sketch__text" maxlength="' . (int) $max . '" placeholder="' . esc_attr( $hint ) . '" dir="auto">';
		echo '</label>';

		// Tones.
		echo '<div class="dcb-sketch__tones" role="group" aria-label="' . esc_attr__( 'Wood tone', 'decorchi-builder' ) . '">';

		foreach ( $tones as $t => $tone ) {
			echo '<button type="button" class="dcb-sketch__tone" data-color="' . esc_attr( $tone['color'] ) . '" title="' . esc_attr( $tone['label'] ) . '" aria-label="' . esc_attr( $tone['label'] ) . '"' .
				( 0 === $t ? ' aria-pressed="true"' : ' aria-pressed="false"' ) .
				' style="--tone:' . esc_attr( $tone['color'] ) . '"></button>';
		}

		echo '</div>';

		echo '<a class="dch-btn dcb-sketch__cta" href="' . esc_url( $cta_url ) . '">' . esc_html( $cta_label ) . '</a>';

		echo '</div>'; // intro

		// Stage.
		echo '<div class="dcb-sketch__stage">';
		echo '<div class="dcb-sketch__scene">';
		echo '<div class="dcb-sketch__paper" aria-hidden="true"></div>';

		foreach ( $items as $i => $item ) {
			echo '<figure class="dcb-sketch__obj' . ( 0 === $i ? ' is-active' : '' ) . '" data-index="' . (int) $i . '">';
			echo '<img src="' . esc_url( $item['image'] ) . '" alt="' . esc_attr( $item['name'] ) . '" loading="lazy" decoding="async" class="dcb-sketch__img">';
			echo '<figcaption class="dcb-sketch__engrave" aria-hidden="true"></figcaption>';
			echo '</figure>';
		}

		echo '</div>';

		echo '<div class="dcb-sketch__rotate" aria-hidden="true">';
		echo '<button type="button" class="dcb-sketch__rot" data-rot="-1" aria-label="' . esc_attr__( 'Rotate left', 'decorchi-builder' ) . '">‹</button>';
		echo '<span class="dcb-sketch__hint">' . esc_html__( 'بچرخان', 'decorchi-builder' ) . '</span>';
		echo '<button type="button" class="dcb-sketch__rot" data-rot="1" aria-label="' . esc_attr__( 'Rotate right', 'decorchi-builder' ) . '">›</button>';
		echo '</div>';

		echo '</div>'; // stage

		echo '</div>'; // wrap
	}
}