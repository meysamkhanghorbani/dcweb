<?php
namespace Decorchi\Builder\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * Translates registry field definitions into page builder controls.
 *
 * One registry schema feeds Elementor controls, WPBakery params and JSON
 * import, so a section never has to be described twice.
 */
class FieldMap {

	/**
	 * Human readable label for a field key.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field definition.
	 * @return string
	 */
	public static function label( $key, array $field ) {
		if ( ! empty( $field['label'] ) ) {
			return (string) $field['label'];
		}

		return ucwords( str_replace( array( '_', '-' ), ' ', $key ) );
	}

	/**
	 * Map one registry field to an Elementor control definition.
	 *
	 * Returns null when the field has no sensible builder control.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field definition.
	 * @return array|null
	 */
	public static function to_elementor( $key, array $field ) {
		if ( ! class_exists( '\Elementor\Controls_Manager' ) ) {
			return null;
		}

		$cm   = '\Elementor\Controls_Manager';
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		$base = array(
			'label'       => self::label( $key, $field ),
			'label_block' => true,
		);

		if ( isset( $field['default'] ) && ! is_array( $field['default'] ) ) {
			$base['default'] = $field['default'];
		}

		switch ( $type ) {
			case 'textarea':
				$base['type'] = constant( $cm . '::TEXTAREA' );
				$base['rows'] = 4;
				return $base;

			case 'url':
				$base['type']        = constant( $cm . '::TEXT' );
				$base['input_type']  = 'url';
				$base['placeholder'] = 'https://';
				return $base;

			case 'number':
			case 'integer':
				$base['type'] = constant( $cm . '::NUMBER' );

				if ( isset( $field['min'] ) ) {
					$base['min'] = $field['min'];
				}

				if ( isset( $field['max'] ) ) {
					$base['max'] = $field['max'];
				}

				return $base;

			case 'boolean':
				$base['type']    = constant( $cm . '::SWITCHER' );
				$base['default'] = ! empty( $field['default'] ) ? 'yes' : '';
				return $base;

			case 'color':
				$base['type'] = constant( $cm . '::COLOR' );
				return $base;

			case 'select':
				$base['type']    = constant( $cm . '::SELECT' );
				$base['options'] = isset( $field['options'] ) ? (array) $field['options'] : array();
				return $base;

			case 'attachment':
				$base['type']    = constant( $cm . '::MEDIA' );
				$base['default'] = array( 'url' => '' );
				return $base;

			case 'ids':
				$base['type']        = constant( $cm . '::TEXT' );
				$base['placeholder'] = '12, 34, 56';
				$base['description'] = __( 'Comma separated IDs.', 'decorchi-builder' );
				return $base;

			case 'repeater':
				$base['type'] = constant( $cm . '::REPEATER' );
				return $base;

			case 'group':
				return null;

			case 'text':
			default:
				$base['type'] = constant( $cm . '::TEXT' );
				return $base;
		}
	}

	/**
	 * Map one registry field to a WPBakery param.
	 *
	 * @param string $key   Field key.
	 * @param array  $field Field definition.
	 * @return array|null
	 */
	public static function to_wpbakery( $key, array $field ) {
		$type = isset( $field['type'] ) ? $field['type'] : 'text';

		$base = array(
			'param_name' => $key,
			'heading'    => self::label( $key, $field ),
			'group'      => __( 'Content', 'decorchi-builder' ),
		);

		if ( isset( $field['default'] ) && ! is_array( $field['default'] ) ) {
			$base['value'] = $field['default'];
		}

		switch ( $type ) {
			case 'textarea':
				$base['type'] = 'textarea';
				return $base;

			case 'number':
			case 'integer':
				$base['type'] = 'textfield';
				return $base;

			case 'boolean':
				$base['type']  = 'checkbox';
				$base['value'] = array( __( 'Yes', 'decorchi-builder' ) => '1' );

				if ( ! empty( $field['default'] ) ) {
					$base['std'] = '1';
				}

				return $base;

			case 'color':
				$base['type'] = 'colorpicker';
				return $base;

			case 'select':
				$options = isset( $field['options'] ) ? (array) $field['options'] : array();
				$flipped = array();

				foreach ( $options as $value => $label ) {
					$flipped[ $label ] = $value;
				}

				$base['type']  = 'dropdown';
				$base['value'] = $flipped;

				if ( isset( $field['default'] ) ) {
					$base['std'] = $field['default'];
				}

				return $base;

			case 'attachment':
				$base['type'] = 'attach_image';
				return $base;

			case 'ids':
				$base['type']        = 'textfield';
				$base['description'] = __( 'Comma separated IDs.', 'decorchi-builder' );
				return $base;

			case 'repeater':
			case 'group':
				$base['type']        = 'textarea';
				$base['description'] = __( 'One item per line.', 'decorchi-builder' );
				return $base;

			case 'url':
			case 'text':
			default:
				$base['type'] = 'textfield';
				return $base;
		}
	}

	/**
	 * Normalize a builder value into registry-friendly input.
	 *
	 * @param mixed  $value Raw builder value.
	 * @param string $type  Registry field type.
	 * @param array  $field Field definition.
	 * @return mixed
	 */
	public static function normalize( $value, $type, array $field ) {
		switch ( $type ) {
			case 'boolean':
				return ( 'yes' === $value || '1' === $value || true === $value || 1 === $value );

			case 'ids':
				if ( is_array( $value ) ) {
					return $value;
				}

				return array_filter(
					array_map( 'trim', explode( ',', (string) $value ) )
				);

			case 'attachment':
				if ( is_array( $value ) ) {
					return isset( $value['id'] ) ? $value['id'] : 0;
				}

				return $value;

			case 'repeater':
				if ( is_array( $value ) ) {
					return $value;
				}

				/*
				 * WPBakery sends plain lines. Each line fills the first
				 * sub-field of the repeater row.
				 */
				$children = isset( $field['fields'] ) && is_array( $field['fields'] )
					? array_keys( $field['fields'] )
					: array();

				if ( ! $children ) {
					return array();
				}

				$first = $children[0];
				$rows  = array();

				foreach ( preg_split( '/\r\n|\r|\n/', (string) $value ) as $line ) {
					$line = trim( $line );

					if ( '' !== $line ) {
						$rows[] = array( $first => $line );
					}
				}

				return $rows;

			default:
				return $value;
		}
	}
}