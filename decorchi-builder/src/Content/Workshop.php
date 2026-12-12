<?php
namespace Decorchi\Builder\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Workshop diary post type.
 *
 * A lightweight, image-first content type for daily workshop notes:
 * production steps, behind the scenes, packing and preparation.
 *
 * It lives in the plugin so entries survive a theme change.
 */
class Workshop {

	const CPT = 'dc_workshop';
	const TAX = 'dc_workshop_stage';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_filter( 'manage_' . self::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/**
	 * Register the post type and its stage taxonomy.
	 *
	 * @return void
	 */
	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'       => array(
					'name'          => __( 'Workshop', 'decorchi-builder' ),
					'singular_name' => __( 'Workshop note', 'decorchi-builder' ),
					'add_new_item'  => __( 'Add workshop note', 'decorchi-builder' ),
					'edit_item'     => __( 'Edit workshop note', 'decorchi-builder' ),
					'menu_name'     => __( 'Workshop', 'decorchi-builder' ),
				),
				'public'       => true,
				'has_archive'  => true,
				'rewrite'      => array(
					'slug'       => 'workshop',
					'with_front' => false,
				),
				'menu_icon'    => 'dashicons-hammer',
				'show_in_menu' => class_exists( '\Decorchi\Core\Plugin' ) ? 'decorchi' : true,
				'show_in_rest' => true,
				'supports'     => array(
					'title',
					'editor',
					'thumbnail',
					'excerpt',
					'revisions',
				),
			)
		);

		register_taxonomy(
			self::TAX,
			self::CPT,
			array(
				'labels'            => array(
					'name'          => __( 'Stages', 'decorchi-builder' ),
					'singular_name' => __( 'Stage', 'decorchi-builder' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array(
					'slug'       => 'workshop-stage',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Add a thumbnail column to the admin list.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$out = array();

		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$out['dcw_thumb'] = __( 'Image', 'decorchi-builder' );
			}

			$out[ $key ] = $label;
		}

		return $out;
	}

	/**
	 * Render the thumbnail column.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public static function column( $column, $post_id ) {
		if ( 'dcw_thumb' !== $column ) {
			return;
		}

		if ( has_post_thumbnail( $post_id ) ) {
			echo get_the_post_thumbnail(
				$post_id,
				array( 60, 60 ),
				array( 'style' => 'border-radius:8px;object-fit:cover' )
			);
		} else {
			echo '&mdash;';
		}
	}
}