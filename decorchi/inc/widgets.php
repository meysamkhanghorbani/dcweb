<?php
/**
 * Widget areas.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'widgets_init',
	function () {
		$base  = array(
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		);
		$areas = array(
			'shop-filters' => __( 'Shop filters', 'decorchi' ),
			'blog-sidebar' => __( 'Blog sidebar', 'decorchi' ),
			'footer-1'     => __( 'Footer column 1', 'decorchi' ),
			'footer-2'     => __( 'Footer column 2', 'decorchi' ),
			'footer-3'     => __( 'Footer column 3', 'decorchi' ),
		);
		foreach ( $areas as $id => $name ) {
			register_sidebar( array_merge( $base, array( 'id' => $id, 'name' => $name ) ) );
		}
	}
);
