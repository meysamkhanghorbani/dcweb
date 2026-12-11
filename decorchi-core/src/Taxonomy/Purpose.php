<?php
namespace Decorchi\Core\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * "Purpose / audience" taxonomy for products.
 *
 * A cross-cutting layer next to product_cat: home décor, gift,
 * corporate gift, office. A product keeps one product category (its type)
 * and any number of purposes. English slugs, Persian labels.
 */
class Purpose {

	const TAX = 'dc_purpose';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 8 );
	}

	/**
	 * Register the taxonomy.
	 *
	 * @return void
	 */
	public static function register() {
		register_taxonomy(
			self::TAX,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'              => __( 'Purposes', 'decorchi-core' ),
					'singular_name'     => __( 'Purpose', 'decorchi-core' ),
					'menu_name'         => __( 'Purposes', 'decorchi-core' ),
					'all_items'         => __( 'All purposes', 'decorchi-core' ),
					'edit_item'         => __( 'Edit purpose', 'decorchi-core' ),
					'add_new_item'      => __( 'Add purpose', 'decorchi-core' ),
					'search_items'      => __( 'Search purposes', 'decorchi-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'show_in_menu'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'         => 'purpose',
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);
	}
}