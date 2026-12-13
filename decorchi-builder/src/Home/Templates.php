<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Homepage templates storage.
 *
 * Each template is a private custom post whose _dcb_home_config meta holds
 * a sanitized configuration array. One template can be marked active.
 */
class Templates {

	const CPT        = 'dcb_home_tpl';
	const META       = '_dcb_home_config';
	const ACTIVE     = 'dcb_active_home_template';
	const BACKUP     = '_dcb_home_backup';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the templates post type.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'          => __( 'Homepage templates', 'decorchi-builder' ),
					'singular_name' => __( 'Homepage template', 'decorchi-builder' ),
				),
				'public'              => false,
				'hierarchical'        => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'supports'            => array( 'title' ),
			)
		);
	}

	/**
	 * Create a new template.
	 *
	 * @param string $name   Template name.
	 * @param array  $config Sanitized configuration.
	 * @return int|\WP_Error
	 */
	public static function create( $name, array $config ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to create homepage templates.', 'decorchi-builder' )
			);
		}

		$name = sanitize_text_field( $name );

		if ( '' === $name ) {
			$name = __( 'Homepage', 'decorchi-builder' ) . ' ' . wp_date( 'Y-m-d H:i' );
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

		update_post_meta( $id, self::META, $config );

		return (int) $id;
	}

	/**
	 * Return the configuration of a template.
	 *
	 * @param int $template_id Template ID.
	 * @return array|null
	 */
	public static function config( $template_id ) {
		$template_id = absint( $template_id );

		if ( ! $template_id || self::CPT !== get_post_type( $template_id ) ) {
			return null;
		}

		$config = get_post_meta( $template_id, self::META, true );

		return is_array( $config ) ? $config : null;
	}

	/**
	 * Update a template configuration.
	 *
	 * The previous configuration is stored for one-step rollback.
	 *
	 * @param int   $template_id Template ID.
	 * @param array $config      New sanitized configuration.
	 * @return bool|\WP_Error
	 */
	public static function update_config( $template_id, array $config ) {
		$template_id = absint( $template_id );

		if ( ! current_user_can( 'edit_post', $template_id ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to edit this template.', 'decorchi-builder' )
			);
		}

		if ( self::CPT !== get_post_type( $template_id ) ) {
			return new \WP_Error(
				'dcb_missing',
				__( 'Template not found.', 'decorchi-builder' )
			);
		}

		$previous = self::config( $template_id );

		if ( is_array( $previous ) ) {
			update_post_meta( $template_id, self::BACKUP, $previous );
		}

		update_post_meta( $template_id, self::META, $config );

		return true;
	}

	/**
	 * Restore the previous configuration of a template.
	 *
	 * @param int $template_id Template ID.
	 * @return bool|\WP_Error
	 */
	public static function rollback( $template_id ) {
		$template_id = absint( $template_id );

		if ( ! current_user_can( 'edit_post', $template_id ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to edit this template.', 'decorchi-builder' )
			);
		}

		$backup = get_post_meta( $template_id, self::BACKUP, true );

		if ( ! is_array( $backup ) ) {
			return new \WP_Error(
				'dcb_no_backup',
				__( 'There is no previous version to restore.', 'decorchi-builder' )
			);
		}

		$current = self::config( $template_id );

		update_post_meta( $template_id, self::META, $backup );

		if ( is_array( $current ) ) {
			update_post_meta( $template_id, self::BACKUP, $current );
		}

		return true;
	}

	/**
	 * Return all templates.
	 *
	 * @return array Array of WP_Post.
	 */
	public static function all() {
		return get_posts(
			array(
				'post_type'      => self::CPT,
				'post_status'    => 'publish',
				'numberposts'    => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'no_found_rows'  => true,
			)
		);
	}

	/**
	 * Return the active template ID.
	 *
	 * @return int
	 */
	public static function active_id() {
		$id = absint( get_option( self::ACTIVE, 0 ) );

		if ( $id && self::CPT === get_post_type( $id ) ) {
			return $id;
		}

		return 0;
	}

	/**
	 * Mark a template active.
	 *
	 * @param int $template_id Template ID.
	 * @return bool|\WP_Error
	 */
	public static function activate( $template_id ) {
		$template_id = absint( $template_id );

		if ( ! current_user_can( 'edit_pages' ) ) {
			return new \WP_Error(
				'dcb_forbidden',
				__( 'You are not allowed to change the active homepage.', 'decorchi-builder' )
			);
		}

		if ( self::CPT !== get_post_type( $template_id ) ) {
			return new \WP_Error(
				'dcb_missing',
				__( 'Template not found.', 'decorchi-builder' )
			);
		}

		update_option( self::ACTIVE, $template_id, false );

		return true;
	}

	/**
	 * Clear the active template.
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( current_user_can( 'edit_pages' ) ) {
			delete_option( self::ACTIVE );
		}
	}

	/**
	 * Delete a template.
	 *
	 * @param int $template_id Template ID.
	 * @return bool
	 */
	public static function delete( $template_id ) {
		$template_id = absint( $template_id );

		if ( ! current_user_can( 'delete_post', $template_id ) ) {
			return false;
		}

		if ( self::active_id() === $template_id ) {
			self::deactivate();
		}

		return (bool) wp_delete_post( $template_id, true );
	}
}