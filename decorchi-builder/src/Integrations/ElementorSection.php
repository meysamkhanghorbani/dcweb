<?php
namespace Decorchi\Builder\Integrations;

use Decorchi\Builder\Home\Registry;
use Decorchi\Builder\Home\Renderer;
use Elementor\Widget_Base;
use Elementor\Repeater;

defined( 'ABSPATH' ) || exit;

/**
 * Generic Elementor widget backed by a registry section.
 *
 * One class serves every registered section type. The type is resolved
 * from the widget name so saved documents keep working.
 */
class ElementorSection extends Widget_Base {

	/**
	 * Registry section type.
	 *
	 * @var string
	 */
	protected $dcb_type = '';

	/**
	 * Constructor.
	 *
	 * @param array      $data Widget data.
	 * @param array|null $args Widget arguments.
	 */
	public function __construct( $data = array(), $args = null ) {
		if ( is_array( $args ) && ! empty( $args['dcb_type'] ) ) {
			$this->dcb_type = sanitize_key( $args['dcb_type'] );
		} elseif ( ! empty( $data['widgetType'] ) ) {
			$this->dcb_type = sanitize_key(
				preg_replace( '/^dcb-/', '', (string) $data['widgetType'] )
			);
		}

		parent::__construct( $data, $args );
	}

	/**
	 * Section definition.
	 *
	 * @return array
	 */
	protected function definition() {
		$definition = Registry::get( $this->dcb_type );

		return is_array( $definition ) ? $definition : array();
	}

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'dcb-' . $this->dcb_type;
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		$definition = $this->definition();

		return ! empty( $definition['label'] )
			? $definition['label']
			: __( 'Decorchi section', 'decorchi-builder' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-section';
	}

	/**
	 * Widget categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'decorchi' );
	}

	/**
	 * Keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'decorchi', 'home', 'section' );
	}

	/**
	 * Register controls from the registry schema.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$definition = $this->definition();
		$fields     = isset( $definition['fields'] ) ? (array) $definition['fields'] : array();

		$this->start_controls_section(
			'dcb_content',
			array(
				'label' => __( 'Content', 'decorchi-builder' ),
			)
		);

		foreach ( $fields as $key => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$control = FieldMap::to_elementor( $key, $field );

			if ( null === $control ) {
				continue;
			}

			if ( 'repeater' === ( isset( $field['type'] ) ? $field['type'] : '' ) ) {
				$repeater = new Repeater();
				$children = isset( $field['fields'] ) ? (array) $field['fields'] : array();

				foreach ( $children as $child_key => $child ) {
					if ( ! is_array( $child ) ) {
						continue;
					}

					$child_control = FieldMap::to_elementor( $child_key, $child );

					if ( null !== $child_control ) {
						$repeater->add_control( $child_key, $child_control );
					}
				}

				$control['fields'] = $repeater->get_controls();

				if ( ! empty( $children ) ) {
					$control['title_field'] = '{{{ ' . array_key_first( $children ) . ' }}}';
				}
			}

			$this->add_control( $key, $control );
		}

		$this->end_controls_section();
	}

	/**
	 * Render the section on the frontend and in the editor.
	 *
	 * @return void
	 */
	protected function render() {
		$definition = $this->definition();

		if ( ! $definition ) {
			return;
		}

		$settings = $this->get_settings_for_display();
		$fields   = isset( $definition['fields'] ) ? (array) $definition['fields'] : array();
		$data     = array();

		foreach ( $fields as $key => $field ) {
			if ( ! is_array( $field ) || ! array_key_exists( $key, $settings ) ) {
				continue;
			}

			$type = isset( $field['type'] ) ? $field['type'] : 'text';

			$data[ $key ] = FieldMap::normalize(
				$settings[ $key ],
				$type,
				$field
			);
		}

		$section = Registry::sanitize_section(
			array(
				'type' => $this->dcb_type,
				'id'   => 'el-' . $this->get_id(),
				'data' => $data,
			)
		);

		if ( is_wp_error( $section ) ) {
			return;
		}

		echo Renderer::render_section( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			$section,
			array(
				'source' => 'elementor',
			)
		);
	}
}