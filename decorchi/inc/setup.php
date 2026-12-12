<?php
/**
 * Theme setup: supports, menus, image sizes, translations.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'decorchi', DECORCHI_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 240, 'flex-width' => true, 'flex-height' => true ) );
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'customize-selective-refresh-widgets' );
		add_editor_style( array( 'assets/css/tokens.css', 'assets/css/base.css' ) );

		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 640,
				'single_image_width'    => 1000,
				'product_grid'          => array(
					'default_rows'    => 6,
					'min_rows'        => 1,
					'default_columns' => 4,
					'min_columns'     => 2,
					'max_columns'     => 5,
				),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );

		register_nav_menus(
			array(
				'primary' => __( 'Primary menu', 'decorchi' ),
				'topbar'  => __( 'Top bar menu', 'decorchi' ),
				'mobile'  => __( 'Mobile menu (optional)', 'decorchi' ),
				'footer'  => __( 'Footer menu', 'decorchi' ),
			)
		);

		add_image_size( 'decorchi-card', 720, 720, true );
		add_image_size( 'decorchi-wide', 1400, 700, true );
	}
);

add_action(
	'after_setup_theme',
	function () {
		$GLOBALS['content_width'] = 1200;
	},
	0
);
