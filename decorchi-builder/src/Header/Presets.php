<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Header preset storage and sanitizing.
 *
 * A preset is a layout with three rows (topbar, main, bottom), each with
 * three areas (start, center, end) holding element instances.
 */
class Presets {

	const CPT  = 'dcb_header';
	const META = '_dcb_header_layout';

	/**
	 * Register the preset post type.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Headers', 'decorchi-builder' ),
					'singular_name' => __( 'Header', 'decorchi-builder' ),
				),
				'public'          => false,
				'show_ui'         => false,
				'show_in_menu'    => false,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'supports'        => array( 'title' ),
			)
		);
	}

	/**
	 * The rows a header can contain.
	 *
	 * @return array
	 */
	public static function rows() {
		return array( 'topbar', 'main', 'bottom' );
	}

	/**
	 * The areas inside each row.
	 *
	 * @return array
	 */
	public static function areas() {
		return array( 'start', 'center', 'end' );
	}

	/**
	 * Default global layout settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'sticky'      => true,
			'transparent' => false,
			'rows'        => array(
				'topbar' => array( 'enabled' => false ),
				'main'   => array( 'enabled' => true ),
				'bottom' => array( 'enabled' => false ),
			),
		);
	}

	/**
	 * A sensible starter layout.
	 *
	 * @return array
	 */
	public static function starter_layout() {
		return array(
			'settings' => self::default_settings(),
			'rows'     => array(
				'topbar' => array(
					'start'  => array(),
					'center' => array(),
					'end'    => array(),
				),
				'main'   => array(
					'start'  => array( array( 'id' => 'logo' ) ),
					'center' => array( array( 'id' => 'menu' ) ),
					'end'    => array(
						array( 'id' => 'search' ),
						array( 'id' => 'account' ),
						array( 'id' => 'cart' ),
					),
				),
				'bottom' => array(
					'start'  => array(),
					'center' => array(),
					'end'    => array(),
				),
			),
		);
	}

	/**
	 * Sanitize a full layout array.
	 *
	 * @param array $layout Raw layout.
	 * @return array
	 */
	public static function sanitize_layout( array $layout ) {
		$defaults = self::default_settings();

		$raw_settings = isset( $layout['settings'] ) && is_array( $layout['settings'] )
			? $layout['settings']
			: array();

		$settings = array(
			'sticky'      => ! empty( $raw_settings['sticky'] ),
			'transparent' => ! empty( $raw_settings['transparent'] ),
			'rows'        => array(),
		);

		$raw_rows_settings = isset( $raw_settings['rows'] ) && is_array( $raw_settings['rows'] )
			? $raw_settings['rows']
			: array();

		foreach ( self::rows() as $row ) {
			$enabled_default = ! empty( $defaults['rows'][ $row ]['enabled'] );
			$settings['rows'][ $row ] = array(
				'enabled' => isset( $raw_rows_settings[ $row ]['enabled'] )
					? ! empty( $raw_rows_settings[ $row ]['enabled'] )
					: $enabled_default,
			);
		}

		$clean_rows = array();
		$raw_rows   = isset( $layout['rows'] ) && is_array( $layout['rows'] )
			? $layout['rows']
			: array();

		foreach ( self::rows() as $row ) {
			$clean_rows[ $row ] = array();

			foreach ( self::areas() as $area ) {
				$clean_rows[ $row ][ $area ] = array();

				$instances = isset( $raw_rows[ $row ][ $area ] ) && is_array( $raw_rows[ $row ][ $area ] )
					? $raw_rows[ $row ][ $area ]
					: array();

				$instances = array_slice( $instances, 0, 8 );

				foreach ( $instances as $instance ) {
					if ( ! is_array( $instance ) ) {
						continue;
					}

					$clean = Elements::sanitize_instance( $instance );

					if ( null !== $clean ) {
						$clean_rows[ $row ][ $area ][] = $clean;
					}
				}
			}
		}

		return array(
			'settings' => $settings,
			'rows'     => $clean_rows,
		);
	}

	/**
	 * Create a preset.
	 *
	 * @param string $name   Preset name.
	 * @param array  $layout Layout (optional).
	 * @return int|\WP_Error
	 */
	public static function create( $name, array $layout = array() ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to create headers.', 'decorchi-builder' )
			);
		}

		$name = sanitize_text_field( $name );

		if ( '' === $name ) {
			$name = __( 'Header', 'decorchi-builder' );
		}

		$id = wp_insert_post(
			array(
				'post_type'   => self::CPT,
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		$layout = $layout ? $layout : self::starter_layout();

		update_post_meta( $id, self::META, self::sanitize_layout( $layout ) );

		return (int) $id;
	}

	/**
	 * Get a preset layout.
	 *
	 * @param int $preset_id Preset ID.
	 * @return array|null
	 */
	public static function layout( $preset_id ) {
		$preset_id = absint( $preset_id );

		if ( ! $preset_id || self::CPT !== get_post_type( $preset_id ) ) {
			return null;
		}

		$layout = get_post_meta( $preset_id, self::META, true );

		return is_array( $layout ) ? $layout : null;
	}

	/**
	 * Save a preset layout.
	 *
	 * @param int   $preset_id Preset ID.
	 * @param array $layout    Layout.
	 * @return bool|\WP_Error
	 */
	public static function save_layout( $preset_id, array $layout ) {
		$preset_id = absint( $preset_id );

		if ( ! current_user_can( 'edit_post', $preset_id ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to edit this header.', 'decorchi-builder' )
			);
		}

		update_post_meta( $preset_id, self::META, self::sanitize_layout( $layout ) );

		return true;
	}

	/**
	 * All presets.
	 *
	 * @return array
	 */
	public static function all() {
		return get_posts(
			array(
				'post_type'     => self::CPT,
				'post_status'   => 'publish',
				'numberposts'   => 50,
				'no_found_rows' => true,
			)
		);
	}

	/**
	 * Delete a preset.
	 *
	 * @param int $preset_id Preset ID.
	 * @return bool
	 */
	public static function delete( $preset_id ) {
		$preset_id = absint( $preset_id );

		if ( ! current_user_can( 'delete_post', $preset_id ) ) {
			return false;
		}

		Assignments::remove_preset( $preset_id );

		return (bool) wp_delete_post( $preset_id, true );
	}
}