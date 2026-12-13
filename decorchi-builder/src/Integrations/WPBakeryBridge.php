<?php
namespace Decorchi\Builder\Integrations;

use Decorchi\Builder\Home\Registry;
use Decorchi\Builder\Home\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every registry section as a WPBakery element and shortcode.
 *
 * Shortcode name pattern: [dcb_hero], [dcb_category_grid], ...
 */
class WPBakeryBridge {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ), 30 );
		add_action( 'vc_before_init', array( __CLASS__, 'map_elements' ) );
	}

	/**
	 * Shortcode tag for a section type.
	 *
	 * @param string $type Section type.
	 * @return string
	 */
	public static function tag( $type ) {
		return 'dcb_' . sanitize_key( $type );
	}

	/**
	 * Register one shortcode per section.
	 *
	 * @return void
	 */
	public static function register_shortcodes() {
		foreach ( Registry::all() as $type => $definition ) {
			if ( empty( $definition['render'] ) ) {
				continue;
			}

			add_shortcode(
				self::tag( $type ),
				static function ( $atts ) use ( $type ) {
					return self::render_shortcode( $type, $atts );
				}
			);
		}
	}

	/**
	 * Render a section shortcode.
	 *
	 * @param string $type Section type.
	 * @param mixed  $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $type, $atts ) {
		$definition = Registry::get( $type );

		if ( ! $definition ) {
			return '';
		}

		$atts   = is_array( $atts ) ? $atts : array();
		$fields = isset( $definition['fields'] ) ? (array) $definition['fields'] : array();
		$data   = array();

		foreach ( $fields as $key => $field ) {
			if ( ! is_array( $field ) || ! array_key_exists( $key, $atts ) ) {
				continue;
			}

			$data[ $key ] = FieldMap::normalize(
				$atts[ $key ],
				isset( $field['type'] ) ? $field['type'] : 'text',
				$field
			);
		}

		$section = Registry::sanitize_section(
			array(
				'type' => $type,
				'id'   => 'vc-' . wp_generate_uuid4(),
				'data' => $data,
			)
		);

		if ( is_wp_error( $section ) ) {
			return '';
		}

		return Renderer::render_section(
			$section,
			array(
				'source' => 'wpbakery',
			)
		);
	}

	/**
	 * Map all sections into the WPBakery element list.
	 *
	 * @return void
	 */
	public static function map_elements() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}

		foreach ( Registry::all() as $type => $definition ) {
			if ( empty( $definition['render'] ) ) {
				continue;
			}

			$params = array();
			$fields = isset( $definition['fields'] ) ? (array) $definition['fields'] : array();

			foreach ( $fields as $key => $field ) {
				if ( ! is_array( $field ) ) {
					continue;
				}

				$param = FieldMap::to_wpbakery( $key, $field );

				if ( null !== $param ) {
					$params[] = $param;
				}
			}

			vc_map(
				array(
					'name'        => ! empty( $definition['label'] )
						? $definition['label']
						: $type,
					'base'        => self::tag( $type ),
					'category'    => __( 'Decorchi', 'decorchi-builder' ),
					'icon'        => 'icon-wpb-application-icon-large',
					'description' => ! empty( $definition['description'] )
						? $definition['description']
						: '',
					'params'      => $params,
				)
			);
		}
	}
}