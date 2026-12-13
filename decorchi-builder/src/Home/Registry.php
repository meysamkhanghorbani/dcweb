<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Canonical registry for Decorchi homepage sections.
 *
 * Every homepage section is registered once here. Elementor widgets,
 * WPBakery elements and imported JSON templates use the same definition.
 *
 * Example:
 *
 * Registry::register(
 *     'hero',
 *     array(
 *         'label'    => __( 'Hero', 'decorchi-builder' ),
 *         'fields'   => array(
 *             'title' => array(
 *                 'type'    => 'text',
 *                 'default' => '',
 *                 'max'     => 140,
 *             ),
 *         ),
 *         'render'   => array( Hero::class, 'render' ),
 *         'sanitize' => array( Hero::class, 'sanitize' ),
 *     )
 * );
 */
class Registry {

	const SCHEMA = 'decorchi.home.v1';

	/**
	 * Registered section definitions.
	 *
	 * @var array
	 */
	private static $sections = array();

	/**
	 * Whether third-party registration hooks have run.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Register registry bootstrap.
	 *
	 * @return void
	 */
	public static function init() {
		add_action(
			'init',
			array( __CLASS__, 'boot' ),
			20
		);
	}

	/**
	 * Allow Decorchi and third-party modules to register sections.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}

		self::$booted = true;

		/**
		 * Fires when homepage section types should be registered.
		 *
		 * Usage:
		 *
		 * add_action(
		 *     'dcb_register_home_sections',
		 *     function () {
		 *         Registry::register( 'hero', $definition );
		 *     }
		 * );
		 */
		do_action( 'dcb_register_home_sections' );

		/**
		 * Fires after all section types have been registered.
		 *
		 * @param array $sections Registered definitions.
		 */
		do_action( 'dcb_home_sections_registered', self::$sections );
	}

	/**
	 * Register one section type.
	 *
	 * @param string $type       Unique lowercase section identifier.
	 * @param array  $definition Section definition.
	 * @return bool
	 */
	public static function register( $type, array $definition ) {
		$type = sanitize_key( $type );

		if (
			! $type ||
			! preg_match( '/^[a-z][a-z0-9_-]{1,63}$/', $type )
		) {
			return false;
		}

		$defaults = array(
			'label'       => $type,
			'description' => '',
			'category'    => 'general',
			'fields'      => array(),
			'render'      => null,
			'sanitize'    => null,
			'assets'      => array(
				'styles' => array(),
				'scripts' => array(),
			),
			'version'     => 1,
		);

		$definition = wp_parse_args( $definition, $defaults );

		if ( ! is_array( $definition['fields'] ) ) {
			$definition['fields'] = array();
		}

		if ( ! is_array( $definition['assets'] ) ) {
			$definition['assets'] = $defaults['assets'];
		}

		$definition['assets'] = wp_parse_args(
			$definition['assets'],
			$defaults['assets']
		);

		$definition['label'] = sanitize_text_field(
			(string) $definition['label']
		);

		$definition['description'] = sanitize_text_field(
			(string) $definition['description']
		);

		$definition['category'] = sanitize_key(
			(string) $definition['category']
		);

		$definition['version'] = max(
			1,
			absint( $definition['version'] )
		);

		/**
		 * Filters a section definition before it is stored.
		 *
		 * @param array  $definition Section definition.
		 * @param string $type       Section type.
		 */
		$definition = apply_filters(
			'dcb_home_section_definition',
			$definition,
			$type
		);

		if ( ! is_array( $definition ) ) {
			return false;
		}

		self::$sections[ $type ] = $definition;

		return true;
	}

	/**
	 * Remove a registered section.
	 *
	 * @param string $type Section type.
	 * @return void
	 */
	public static function unregister( $type ) {
		unset( self::$sections[ sanitize_key( $type ) ] );
	}

	/**
	 * Return all registered sections.
	 *
	 * @return array
	 */
	public static function all() {
		self::ensure_booted();

		return self::$sections;
	}

	/**
	 * Return one section definition.
	 *
	 * @param string $type Section type.
	 * @return array|null
	 */
	public static function get( $type ) {
		self::ensure_booted();

		$type = sanitize_key( $type );

		return isset( self::$sections[ $type ] )
			? self::$sections[ $type ]
			: null;
	}

	/**
	 * Whether a section type exists.
	 *
	 * @param string $type Section type.
	 * @return bool
	 */
	public static function exists( $type ) {
		return null !== self::get( $type );
	}

	/**
	 * Sanitize one section instance.
	 *
	 * Imported files never reach the renderer without passing through here.
	 *
	 * @param array $section Raw section instance.
	 * @return array|\WP_Error
	 */
	public static function sanitize_section( array $section ) {
		$type = isset( $section['type'] )
			? sanitize_key( $section['type'] )
			: '';

		if ( ! self::exists( $type ) ) {
			return new \WP_Error(
				'dcb_unknown_section',
				sprintf(
					/* translators: %s: section type */
					__(
						'Unknown homepage section type: %s',
						'decorchi-builder'
					),
					$type ? $type : '(empty)'
				)
			);
		}

		$definition = self::get( $type );

		$instance_id = isset( $section['id'] )
			? sanitize_key( $section['id'] )
			: '';

		if ( ! $instance_id ) {
			$instance_id = $type . '-' . wp_generate_uuid4();
		}

		$raw_data = isset( $section['data'] ) && is_array( $section['data'] )
			? $section['data']
			: array();

		if ( is_callable( $definition['sanitize'] ) ) {
			$data = call_user_func(
				$definition['sanitize'],
				$raw_data,
				$definition
			);
		} else {
			$data = self::sanitize_fields(
				$raw_data,
				$definition['fields']
			);
		}

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( ! is_array( $data ) ) {
			return new \WP_Error(
				'dcb_invalid_section_data',
				__(
					'The section sanitizer did not return valid data.',
					'decorchi-builder'
				)
			);
		}

		return array(
			'id'      => $instance_id,
			'type'    => $type,
			'enabled' => ! isset( $section['enabled'] ) || ! empty( $section['enabled'] ),
			'data'    => $data,
			'version' => isset( $section['version'] )
				? max( 1, absint( $section['version'] ) )
				: (int) $definition['version'],
		);
	}

	/**
	 * Sanitize data according to a section's field definitions.
	 *
	 * Supported types:
	 * text, textarea, url, email, number, integer, boolean, color,
	 * select, attachment, ids, group and repeater.
	 *
	 * @param array $data   Submitted section data.
	 * @param array $fields Field definitions.
	 * @return array
	 */
	public static function sanitize_fields( array $data, array $fields ) {
		$output = array();

		foreach ( $fields as $key => $field ) {
			$key = sanitize_key( $key );

			if ( ! $key || ! is_array( $field ) ) {
				continue;
			}

			$type = isset( $field['type'] )
				? sanitize_key( $field['type'] )
				: 'text';

			$value = array_key_exists( $key, $data )
				? $data[ $key ]
				: ( isset( $field['default'] ) ? $field['default'] : null );

			$output[ $key ] = self::sanitize_value(
				$value,
				$type,
				$field
			);
		}

		return $output;
	}

	/**
	 * Sanitize one field value.
	 *
	 * @param mixed  $value Field value.
	 * @param string $type  Field type.
	 * @param array  $field Field definition.
	 * @return mixed
	 */
	private static function sanitize_value( $value, $type, array $field ) {
		switch ( $type ) {
			case 'textarea':
				$max = isset( $field['max'] )
					? max( 1, absint( $field['max'] ) )
					: 2000;

				return mb_substr(
					sanitize_textarea_field( (string) $value ),
					0,
					$max
				);

			case 'url':
				return esc_url_raw( (string) $value );

			case 'email':
				return sanitize_email( (string) $value );

			case 'number':
				$number = is_numeric( $value ) ? (float) $value : 0.0;

				if ( isset( $field['min'] ) ) {
					$number = max( (float) $field['min'], $number );
				}

				if ( isset( $field['max'] ) ) {
					$number = min( (float) $field['max'], $number );
				}

				return $number;

			case 'integer':
				$number = (int) $value;

				if ( isset( $field['min'] ) ) {
					$number = max( (int) $field['min'], $number );
				}

				if ( isset( $field['max'] ) ) {
					$number = min( (int) $field['max'], $number );
				}

				return $number;

			case 'boolean':
				return ! empty( $value );

			case 'color':
				$color = sanitize_hex_color( (string) $value );

				return $color
					? $color
					: (
						isset( $field['default'] )
							? sanitize_hex_color( $field['default'] )
							: ''
					);

			case 'select':
				$options = isset( $field['options'] ) && is_array( $field['options'] )
					? $field['options']
					: array();

				$value = sanitize_key( (string) $value );

				if ( array_key_exists( $value, $options ) ) {
					return $value;
				}

				return isset( $field['default'] )
					? sanitize_key( $field['default'] )
					: '';

			case 'attachment':
				return absint( $value );

			case 'ids':
				return array_values(
					array_unique(
						array_filter(
							array_map( 'absint', (array) $value )
						)
					)
				);

			case 'group':
				$children = isset( $field['fields'] ) && is_array( $field['fields'] )
					? $field['fields']
					: array();

				return self::sanitize_fields(
					is_array( $value ) ? $value : array(),
					$children
				);

			case 'repeater':
				$children = isset( $field['fields'] ) && is_array( $field['fields'] )
					? $field['fields']
					: array();

				$limit = isset( $field['limit'] )
					? max( 1, min( 100, absint( $field['limit'] ) ) )
					: 20;

				$rows = array_slice(
					is_array( $value ) ? $value : array(),
					0,
					$limit
				);

				$output = array();

				foreach ( $rows as $row ) {
					if ( is_array( $row ) ) {
						$output[] = self::sanitize_fields(
							$row,
							$children
						);
					}
				}

				return $output;

			case 'text':
			default:
				$max = isset( $field['max'] )
					? max( 1, absint( $field['max'] ) )
					: 300;

				return mb_substr(
					sanitize_text_field( (string) $value ),
					0,
					$max
				);
		}
	}

	/**
	 * Ensure section registration has run.
	 *
	 * @return void
	 */
	private static function ensure_booted() {
		if ( ! self::$booted ) {
			self::boot();
		}
	}
}