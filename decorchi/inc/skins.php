<?php
/** Skin registry. New skin: add skins/{id}/ (skin.css, optional skin.js, home.php) and register it with the decorchi_skins filter. */
defined( 'ABSPATH' ) || exit;

function decorchi_skins() {
	return apply_filters( 'decorchi_skins', array( 'classic' => 'کلاسیک (ظاهر فعلی)', 'atelier' => 'آتلیه (جدید)' ) );
}
function decorchi_skin() {
	$s = get_theme_mod( 'decorchi_skin', 'classic' );
	return array_key_exists( $s, decorchi_skins() ) ? $s : 'classic';
}
function decorchi_palettes() {
	// label, primary, accent, ink, ground, surface, soft.
	return apply_filters( 'decorchi_palettes', array(
		'pomegranate' => array( 'انار و گردو', '#6E1F24', '#B98A55', '#2A1A16', '#EDE4DA', '#FAF6F1', '#E2D3C3' ),
		'forest'      => array( 'جنگل', '#2F4A2C', '#93A872', '#17231A', '#E9EAE2', '#FAFAF6', '#DDE1D1' ),
		'lapis'       => array( 'لاجورد', '#1E3F73', '#C59A4A', '#111B2E', '#E6E9EE', '#F9FAFC', '#D6DCE7' ),
		'graphite'    => array( 'گرافیت و مرجان', '#C2412F', '#8C8F93', '#1C1D20', '#E4E4E2', '#F8F8F7', '#D7D7D4' ),
	) );
}
add_action( 'customize_register', function ( $c ) {
	$c->add_section( 'decorchi_skin_section', array( 'title' => 'اسکین و پالت', 'panel' => 'decorchi', 'priority' => 1 ) );
	$fields = array(
		'skin'      => array( 'اسکین', 'classic', decorchi_skins() ),
		'palette'   => array( 'پالت اسکین جدید', 'pomegranate', wp_list_pluck( decorchi_palettes(), 0 ) ),
		'skin_home' => array( 'صفحهٔ اصلی از اسکین', '1', array( '1' => 'بله', '0' => 'خیر (المنتور / سازنده)' ) ),
	);
	foreach ( $fields as $k => $f ) {
		$c->add_setting( 'decorchi_' . $k, array( 'default' => $f[1], 'sanitize_callback' => 'sanitize_key' ) );
		$c->add_control( 'decorchi_' . $k, array( 'label' => $f[0], 'section' => 'decorchi_skin_section', 'type' => 'select', 'choices' => $f[2] ) );
	}
} );
add_filter( 'body_class', function ( $classes ) {
	$s = decorchi_skin();
	if ( 'classic' !== $s ) {
		$classes   = array_diff( $classes, array( 'dc-style-comic' ) );
		$classes[] = 'dc-skin-' . $s;
	}
	return $classes;
}, 20 );
add_action( 'wp_enqueue_scripts', function () {
	$s = decorchi_skin();
	if ( 'classic' === $s ) {
		return;
	}
	wp_dequeue_style( 'decorchi-comic' );
	$base = '/skins/' . $s . '/';
	wp_enqueue_style( 'decorchi-skin', DECORCHI_URI . $base . 'skin.css', array( 'decorchi-style' ), DECORCHI_VERSION );
	if ( is_readable( DECORCHI_DIR . $base . 'skin.js' ) ) {
		wp_enqueue_script( 'decorchi-skin', DECORCHI_URI . $base . 'skin.js', array( 'jquery' ), DECORCHI_VERSION, true );
	}
	$all  = decorchi_palettes();
	$p    = $all[ get_theme_mod( 'decorchi_palette', 'pomegranate' ) ] ?? reset( $all );
	$vars = "--dc-primary:$p[1];--dc-accent:$p[2];--dc-ink:$p[3];--dc-forest:$p[3];--dc-pine:$p[3];--dc-moss:$p[1];--dc-ground:$p[4];--dc-surface:$p[5];--dc-soft:$p[6];--dc-line:$p[6];";
	// Colors the owner changed by hand win over the palette.
	foreach ( decorchi_color_defaults() as $k => $default ) {
		$c = sanitize_hex_color( (string) get_theme_mod( 'decorchi_color_' . $k, '' ) );
		if ( $c && strcasecmp( $c, $default ) ) {
			$vars .= "--dc-$k:$c;";
		}
	}
	wp_add_inline_style( 'decorchi-skin', 'body.dc-skin-' . $s . '{' . $vars . '}' );
}, 30 );
add_filter( 'template_include', function ( $template ) {
	$home = DECORCHI_DIR . '/skins/' . decorchi_skin() . '/home.php';
	return is_front_page() && get_theme_mod( 'decorchi_skin_home', '1' ) && is_readable( $home ) ? $home : $template;
}, 20 );
