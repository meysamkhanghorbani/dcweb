<?php
/**
 * Customizer: brand colors (become CSS variables), contact, social, hero, footer, layout.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

function decorchi_color_defaults() {
	return array(
		'primary' => '#0B6B47',
		'accent'  => '#30C898',
		'ink'     => '#072A1E',
		'ground'  => '#ECEFF0',
		'neon'    => '#C8FF2E',
	);
}

add_action(
	'customize_register',
	function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_panel( 'decorchi', array( 'title' => __( 'Decorchi', 'decorchi' ), 'priority' => 30 ) );

		$wp_customize->add_section( 'decorchi_colors', array( 'title' => __( 'Brand colors', 'decorchi' ), 'panel' => 'decorchi' ) );
		$labels = array(
			'primary' => __( 'Primary (deep green)', 'decorchi' ),
			'accent'  => __( 'Accent (mint)', 'decorchi' ),
			'ink'     => __( 'Ink (text and dark areas)', 'decorchi' ),
			'ground'  => __( 'Ground (page background)', 'decorchi' ),
			'neon'    => __( 'Neon (use sparingly)', 'decorchi' ),
		);
		foreach ( decorchi_color_defaults() as $key => $default ) {
			$wp_customize->add_setting( 'decorchi_color_' . $key, array( 'default' => $default, 'sanitize_callback' => 'sanitize_hex_color' ) );
			$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'decorchi_color_' . $key, array( 'label' => $labels[ $key ], 'section' => 'decorchi_colors' ) ) );
		}

		$groups = array(
			'decorchi_contact' => array(
				__( 'Contact', 'decorchi' ),
				array(
					'phone'    => array( __( 'Phone', 'decorchi' ), 'sanitize_text_field' ),
					'whatsapp' => array( __( 'WhatsApp number (digits, with country code)', 'decorchi' ), 'sanitize_text_field' ),
					'telegram' => array( __( 'Telegram username', 'decorchi' ), 'sanitize_text_field' ),
					'address'  => array( __( 'Address', 'decorchi' ), 'sanitize_text_field' ),
				),
			),
			'decorchi_social'  => array(
				__( 'Social links', 'decorchi' ),
				array(
					'social_instagram' => array( __( 'Instagram URL', 'decorchi' ), 'esc_url_raw' ),
					'social_telegram'  => array( __( 'Telegram URL', 'decorchi' ), 'esc_url_raw' ),
					'social_eitaa'     => array( __( 'Eitaa URL', 'decorchi' ), 'esc_url_raw' ),
					'social_bale'      => array( __( 'Bale URL', 'decorchi' ), 'esc_url_raw' ),
				),
			),
			'decorchi_home'    => array(
				__( 'Home page (default layout)', 'decorchi' ),
				array(
					'hero_title'   => array( __( 'Hero title', 'decorchi' ), 'sanitize_text_field' ),
					'hero_text'    => array( __( 'Hero text', 'decorchi' ), 'sanitize_text_field' ),
					'hero_cta'     => array( __( 'Hero button text', 'decorchi' ), 'sanitize_text_field' ),
					'hero_cta_url' => array( __( 'Hero button URL', 'decorchi' ), 'esc_url_raw' ),
				),
			),
			'decorchi_footer'  => array(
				__( 'Footer', 'decorchi' ),
				array(
					'footer_text'      => array( __( 'Footer text', 'decorchi' ), 'sanitize_text_field' ),
					'footer_shortcode' => array( __( 'Footer shortcode (e.g. newsletter form)', 'decorchi' ), 'sanitize_text_field' ),
				),
			),
		);
		foreach ( $groups as $section => $def ) {
			$wp_customize->add_section( $section, array( 'title' => $def[0], 'panel' => 'decorchi' ) );
			foreach ( $def[1] as $key => $f ) {
				$wp_customize->add_setting( 'decorchi_' . $key, array( 'default' => '', 'sanitize_callback' => $f[1] ) );
				$wp_customize->add_control( 'decorchi_' . $key, array( 'label' => $f[0], 'section' => $section, 'type' => 'text' ) );
			}
		}

		$wp_customize->add_section( 'decorchi_layout', array( 'title' => __( 'Layout', 'decorchi' ), 'panel' => 'decorchi' ) );
		$wp_customize->add_setting( 'decorchi_sticky_header', array( 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
		$wp_customize->add_control( 'decorchi_sticky_header', array( 'label' => __( 'Sticky header', 'decorchi' ), 'section' => 'decorchi_layout', 'type' => 'checkbox' ) );
	}
);

add_action(
	'wp_head',
	function () {
		$map = array(
			'primary' => '--dc-primary',
			'accent'  => '--dc-accent',
			'ink'     => '--dc-ink',
			'ground'  => '--dc-ground',
			'neon'    => '--dc-neon',
		);
		$css = '';
		foreach ( $map as $key => $var ) {
			$color = sanitize_hex_color( (string) get_theme_mod( 'decorchi_color_' . $key, '' ) );
			if ( $color ) {
				$css .= $var . ':' . $color . ';';
			}
		}
		if ( $css ) {
			echo '<style id="decorchi-vars">:root{' . $css . '}</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	},
	5
);
