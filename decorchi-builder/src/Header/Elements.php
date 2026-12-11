<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Catalogue of header elements and their safe settings.
 *
 * Each element declares an id, label, allowed areas and a render callback.
 * Presets reference elements by id only, so imported presets can never
 * inject markup or callables.
 */
class Elements {

	/**
	 * Cached element catalogue.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Return all registered elements.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$elements = array(
			'logo'    => array(
				'label'  => __( 'Logo', 'decorchi-builder' ),
				'render' => array( Parts::class, 'logo' ),
			),
			'menu'    => array(
				'label'    => __( 'Menu', 'decorchi-builder' ),
				'render'   => array( Parts::class, 'menu' ),
				'settings' => array(
					'location' => array(
						'type'    => 'text',
						'default' => 'primary',
					),
				),
			),
			'search'  => array(
				'label'  => __( 'Search', 'decorchi-builder' ),
				'render' => array( Parts::class, 'search' ),
			),
			'account' => array(
				'label'  => __( 'Account', 'decorchi-builder' ),
				'render' => array( Parts::class, 'account' ),
			),
			'cart'    => array(
				'label'  => __( 'Cart', 'decorchi-builder' ),
				'render' => array( Parts::class, 'cart' ),
			),
			'partner_cta' => array(
				'label'    => __( 'Partner button', 'decorchi-builder' ),
				'render'   => array( Parts::class, 'partner_cta' ),
				'settings' => array(
					'label' => array(
						'type'    => 'text',
						'default' => __( 'قیمت همکاری', 'decorchi-builder' ),
					),
				),
			),
			'phone'   => array(
				'label'    => __( 'Phone', 'decorchi-builder' ),
				'render'   => array( Parts::class, 'phone' ),
				'settings' => array(
					'number' => array(
						'type'    => 'text',
						'default' => '',
					),
				),
			),
			'social'  => array(
				'label'  => __( 'Social icons', 'decorchi-builder' ),
				'render' => array( Parts::class, 'social' ),
			),
			'text'    => array(
				'label'    => __( 'Text', 'decorchi-builder' ),
				'render'   => array( Parts::class, 'text' ),
				'settings' => array(
					'content' => array(
						'type'    => 'text',
						'default' => '',
					),
				),
			),
		);

		/**
		 * Filters the header element catalogue.
		 *
		 * @param array $elements Elements keyed by id.
		 */
		self::$cache = apply_filters( 'dcb_header_elements', $elements );

		return self::$cache;
	}

	/**
	 * Whether an element id exists.
	 *
	 * @param string $id Element id.
	 * @return bool
	 */
	public static function exists( $id ) {
		$all = self::all();

		return isset( $all[ sanitize_key( $id ) ] );
	}

	/**
	 * Get one element definition.
	 *
	 * @param string $id Element id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$all = self::all();
		$id  = sanitize_key( $id );

		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Sanitize an element instance stored inside a preset area.
	 *
	 * @param array $instance Raw instance.
	 * @return array|null
	 */
	public static function sanitize_instance( array $instance ) {
		$id = isset( $instance['id'] ) ? sanitize_key( $instance['id'] ) : '';

		$definition = self::get( $id );

		if ( ! $definition ) {
			return null;
		}

		$settings    = array();
		$schema      = isset( $definition['settings'] ) ? (array) $definition['settings'] : array();
		$raw_settings = isset( $instance['settings'] ) && is_array( $instance['settings'] )
			? $instance['settings']
			: array();

		foreach ( $schema as $key => $field ) {
			$key   = sanitize_key( $key );
			$value = isset( $raw_settings[ $key ] )
				? $raw_settings[ $key ]
				: ( isset( $field['default'] ) ? $field['default'] : '' );

			$settings[ $key ] = mb_substr(
				sanitize_text_field( (string) $value ),
				0,
				200
			);
		}

		return array(
			'id'       => $id,
			'settings' => $settings,
		);
	}
}