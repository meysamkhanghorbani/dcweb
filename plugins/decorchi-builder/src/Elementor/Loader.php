<?php
namespace Decorchi\Builder\Elementor;

use Elementor\Controls_Manager;

defined( 'ABSPATH' ) || exit;

/** Registers the Decorchi widgets and the section pattern control. */
class Loader {

	public static function patterns() {
		return array(
			''           => __( 'None', 'decorchi-builder' ),
			'contour'    => __( 'Layered contour', 'decorchi-builder' ),
			'cross-grid' => __( 'Cut grid', 'decorchi-builder' ),
			'halftone'   => __( 'Halftone dots', 'decorchi-builder' ),
			'arches'     => __( 'Arches', 'decorchi-builder' ),
			'waves'      => __( 'Laser waves', 'decorchi-builder' ),
			'kerf'       => __( 'Kerf lines', 'decorchi-builder' ),
			'girih-star' => __( 'Girih star', 'decorchi-builder' ),
			'cube-lattice' => __( 'Cube lattice', 'decorchi-builder' ),
			'rings'      => __( 'Concentric rings', 'decorchi-builder' ),
			'lowpoly-grid' => __( 'Low-poly grid', 'decorchi-builder' ),
			'quarter-circles' => __( 'Quarter circles (brand)', 'decorchi-builder' ),
			'tile-print' => __( 'Tile print', 'decorchi-builder' ),
			'kerf-slots' => __( 'Kerf slots', 'decorchi-builder' ),
		);
	}

	public static function init() {
		add_action( 'elementor/elements/categories_registered', function ( $manager ) {
			$manager->add_category( 'decorchi', array( 'title' => __( 'Decorchi', 'decorchi-builder' ), 'icon' => 'eicon-woocommerce' ) );
		} );
		add_action( 'elementor/widgets/register', array( __CLASS__, 'widgets' ) );
		foreach ( array( 'container', 'section' ) as $el ) {
			add_action( 'elementor/element/' . $el . '/section_background/after_section_end', array( __CLASS__, 'pattern_controls' ) );
		}
	}

	public static function widgets( $manager ) {
		foreach ( array( 'ProductCarousel', 'Countdown', 'Reward', 'Reviews', 'Logos', 'AudienceCta' ) as $w ) {
			$class = 'Decorchi\\Builder\\Elementor\\Widgets\\' . $w;
			$manager->register( new $class() );
		}
	}

	/** Background pattern for any container/section: choose a pattern and its strength. */
	public static function pattern_controls( $element ) {
		$element->start_controls_section( 'dcb_pattern_section', array( 'label' => __( 'Decorchi pattern', 'decorchi-builder' ), 'tab' => Controls_Manager::TAB_STYLE ) );
		$element->add_control( 'dcb_pattern', array( 'label' => __( 'Pattern', 'decorchi-builder' ), 'type' => Controls_Manager::SELECT, 'options' => self::patterns(), 'default' => '', 'prefix_class' => 'dcb-pat-' ) );
		$element->add_control(
			'dcb_pattern_opacity',
			array(
				'label'      => __( 'Strength', 'decorchi-builder' ),
				'type'       => Controls_Manager::SLIDER,
				'range'      => array( 'px' => array( 'min' => 0.1, 'max' => 1, 'step' => 0.05 ) ),
				'default'    => array( 'size' => 0.6 ),
				'selectors'  => array( '{{WRAPPER}}' => '--dcb-pat-o: {{SIZE}};' ),
				'condition'  => array( 'dcb_pattern!' => '' ),
			)
		);
		$element->end_controls_section();
	}
}
