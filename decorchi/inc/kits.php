<?php
/**
 * UI kits. A kit is a folder in /kits/{id}/ with kit.php (meta + editable tokens), kit.css, optional kit.js,
 * icons.svg and guide.html. The active kit is stored in the theme mod "decorchi_kit"; token overrides in
 * "decorchi_kit_tokens" (edited in Decorchi > Settings > Appearance and kit).
 *
 * Add a kit: drop a folder in /kits (or a child theme: kits/ in the child), or use the "decorchi_kits" filter.
 * Kit classes use the dk-* prefix and apply to WooCommerce, the user panel and shop elements through kit.css.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/** Registered kits: id => meta array (see kits/aghaz/kit.php). */
function decorchi_kits() {
	static $kits = null;

	if ( null !== $kits ) {
		return $kits;
	}

	$kits = array();
	$dirs = array( DECORCHI_DIR . '/kits' => DECORCHI_URI . '/kits' );

	if ( get_stylesheet_directory() !== get_template_directory() ) {
		$dirs[ get_stylesheet_directory() . '/kits' ] = get_stylesheet_directory_uri() . '/kits';
	}

	foreach ( $dirs as $base => $url ) {
		if ( ! is_dir( $base ) ) {
			continue;
		}

		foreach ( (array) glob( $base . '/*/kit.php' ) as $file ) {
			$meta = include $file;

			if ( ! is_array( $meta ) || empty( $meta['id'] ) ) {
				continue;
			}

			$id          = sanitize_key( $meta['id'] );
			$meta['id']  = $id;
			$meta['dir'] = dirname( $file );
			$meta['url'] = $url . '/' . basename( dirname( $file ) );
			$kits[ $id ] = $meta;
		}
	}

	$kits = apply_filters( 'decorchi_kits', $kits );

	return $kits;
}

/** Active kit id, or "none". */
function decorchi_kit_id() {
	$id   = sanitize_key( (string) get_theme_mod( 'decorchi_kit', 'aghaz' ) );
	$kits = decorchi_kits();

	if ( 'none' === $id ) {
		return 'none';
	}

	return isset( $kits[ $id ] ) ? $id : ( isset( $kits['aghaz'] ) ? 'aghaz' : 'none' );
}

function decorchi_kit_meta( $id = '' ) {
	$id   = $id ? $id : decorchi_kit_id();
	$kits = decorchi_kits();

	return isset( $kits[ $id ] ) ? $kits[ $id ] : array();
}

/** Saved token overrides for a kit (only known keys). */
function decorchi_kit_overrides( $id = '' ) {
	$id   = $id ? $id : decorchi_kit_id();
	$meta = decorchi_kit_meta( $id );
	$all  = get_theme_mod( 'decorchi_kit_tokens', array() );
	$mine = ( is_array( $all ) && isset( $all[ $id ] ) && is_array( $all[ $id ] ) ) ? $all[ $id ] : array();
	$out  = array();

	if ( empty( $meta['tokens'] ) ) {
		return $out;
	}

	foreach ( $meta['tokens'] as $key => $def ) {
		if ( ! isset( $mine[ $key ] ) ) {
			continue;
		}

		$val = decorchi_kit_clean_token( $def, $mine[ $key ] );

		if ( '' !== $val ) {
			$out[ $key ] = $val;
		}
	}

	return $out;
}

/** Validate one token value against its definition. */
function decorchi_kit_clean_token( $def, $value ) {
	$type = isset( $def['type'] ) ? $def['type'] : 'text';

	if ( 'color' === $type ) {
		$c = sanitize_hex_color( (string) $value );
		return $c ? $c : '';
	}

	if ( 'select' === $type ) {
		$value = sanitize_key( (string) $value );
		return isset( $def['options'][ $value ] ) ? $value : '';
	}

	return '';
}

/** Defaults merged with overrides: key => value. */
function decorchi_kit_values( $id = '', $over = null ) {
	$id   = $id ? $id : decorchi_kit_id();
	$meta = decorchi_kit_meta( $id );
	$vals = array();

	if ( empty( $meta['tokens'] ) ) {
		return $vals;
	}

	foreach ( $meta['tokens'] as $key => $def ) {
		$vals[ $key ] = isset( $def['default'] ) ? $def['default'] : '';
	}

	// A preset fills several colors at once; explicit overrides win.
	if ( null === $over ) {
		$over = decorchi_kit_overrides( $id );
	}

	$preset = isset( $over['preset'] ) ? $over['preset'] : ( isset( $vals['preset'] ) ? $vals['preset'] : '' );

	if ( $preset && ! empty( $meta['presets'][ $preset ]['values'] ) ) {
		$vals = array_merge( $vals, $meta['presets'][ $preset ]['values'] );
	}

	return array_merge( $vals, $over );
}

/* ---------- color helpers ---------- */

function decorchi_hex_rgb( $hex ) {
	$hex = ltrim( (string) $hex, '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	if ( 6 !== strlen( $hex ) ) {
		return array( 128, 128, 128 );
	}

	return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
}

/** Mix two hex colors. $t is the share of $b (0 to 1). */
function decorchi_hex_mix( $a, $b, $t ) {
	$ra = decorchi_hex_rgb( $a );
	$rb = decorchi_hex_rgb( $b );
	$t  = max( 0, min( 1, (float) $t ) );
	$o  = array();

	for ( $i = 0; $i < 3; $i++ ) {
		$o[] = max( 0, min( 255, (int) round( $ra[ $i ] * ( 1 - $t ) + $rb[ $i ] * $t ) ) );
	}

	return sprintf( '#%02X%02X%02X', $o[0], $o[1], $o[2] );
}

function decorchi_rgba( $hex, $alpha ) {
	$r = decorchi_hex_rgb( $hex );

	return 'rgba(' . $r[0] . ', ' . $r[1] . ', ' . $r[2] . ', ' . round( max( 0, min( 1, (float) $alpha ) ), 3 ) . ')';
}

/**
 * CSS variable declarations for the active kit (overrides applied).
 * Kits can provide their own builder through meta['css_vars'] (callable); the default builder serves Aghaz-style kits.
 */
function decorchi_kit_css_vars( $id = '', $values = null ) {
	$id   = $id ? $id : decorchi_kit_id();
	$meta = decorchi_kit_meta( $id );

	if ( ! $meta ) {
		return '';
	}

	if ( ! empty( $meta['css_vars'] ) && is_callable( $meta['css_vars'] ) ) {
		return (string) call_user_func( $meta['css_vars'], is_array( $values ) ? $values : decorchi_kit_values( $id ), $meta );
	}

	$v = is_array( $values ) ? $values : decorchi_kit_values( $id );

	if ( empty( $v['base'] ) || empty( $v['primary'] ) ) {
		return '';
	}

	$depth_map = array( 'flat' => 0.45, 'normal' => 1, 'deep' => 1.45 );
	$depth     = isset( $depth_map[ $v['depth'] ?? 'normal' ] ) ? $depth_map[ $v['depth'] ?? 'normal' ] : 1;

	$radius_map = array(
		'sharp'   => array( 2, 4, 6, 8, 12 ),
		'default' => array( 4, 8, 12, 16, 24 ),
		'soft'    => array( 6, 12, 18, 24, 32 ),
	);
	$r = isset( $radius_map[ $v['radius'] ?? 'default' ] ) ? $radius_map[ $v['radius'] ?? 'default' ] : $radius_map['default'];

	$dens_map = array( 'compact' => 0.8, 'normal' => 1, 'relaxed' => 1.2 );
	$k        = isset( $dens_map[ $v['density'] ?? 'normal' ] ) ? $dens_map[ $v['density'] ?? 'normal' ] : 1;

	$base    = $v['base'];
	$surface = decorchi_hex_mix( $base, '#FFFFFF', 0.38 );
	$raise   = decorchi_hex_mix( $base, '#FFFFFF', 0.58 );
	$line    = decorchi_hex_mix( $base, '#000000', 0.10 );
	$shade   = decorchi_hex_mix( $base, '#3A2A10', 0.42 );
	$hi      = decorchi_hex_mix( $v['primary'], '#FFFFFF', 0.14 );

	$vars = array(
		'--ag-base'      => $base,
		'--ag-surface'   => $surface,
		'--ag-raise'     => $raise,
		'--ag-line'      => $line,
		'--ag-ink'       => $v['ink'],
		'--ag-primary'   => $v['primary'],
		'--ag-primary-hi' => $hi,
		'--ag-accent'    => $v['accent'],
		'--ag-dark'      => decorchi_rgba( $shade, 0.36 * $depth ),
		'--ag-light'     => 'rgba(255, 255, 255, ' . round( min( 0.95, 0.55 + 0.35 * $depth ), 2 ) . ')',
		'--ag-glow'      => decorchi_rgba( $hi, 0.3 ),
		'--ag-r1'        => $r[0] . 'px',
		'--ag-r2'        => $r[1] . 'px',
		'--ag-r3'        => $r[2] . 'px',
		'--ag-r4'        => $r[3] . 'px',
		'--ag-r5'        => $r[4] . 'px',
		'--ag-sp-controls' => round( 18 * $k ) . 'px',
		'--ag-sp-nav'    => round( 24 * $k ) . 'px',
		'--ag-sp-data'   => round( 24 * $k ) . 'px',
		'--ag-sp-feedback' => round( 8 * $k ) . 'px',
	);

	$out = '';

	foreach ( $vars as $name => $val ) {
		$out .= $name . ':' . $val . ';';
	}

	return $out;
}

/* ---------- loading ---------- */

add_filter(
	'body_class',
	function ( $classes ) {
		$id = decorchi_kit_id();

		if ( 'none' !== $id ) {
			$classes[] = 'dc-kit';
			$classes[] = 'dc-kit-' . sanitize_html_class( $id );
		}

		return $classes;
	},
	30
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$id   = decorchi_kit_id();
		$meta = decorchi_kit_meta( $id );

		if ( 'none' === $id || ! $meta ) {
			return;
		}

		$deps = array( 'decorchi-style' );

		if ( wp_style_is( 'decorchi-skin', 'registered' ) ) {
			$deps[] = 'decorchi-skin';
		}

		wp_enqueue_style( 'decorchi-kit', $meta['url'] . '/kit.css', $deps, DECORCHI_VERSION . '.' . ( isset( $meta['version'] ) ? $meta['version'] : '1' ) );

		$vars = decorchi_kit_css_vars( $id );

		if ( $vars ) {
			wp_add_inline_style( 'decorchi-kit', 'body.dc-kit-' . $id . ',.dk-scope{' . $vars . '}' );
		}

		if ( is_readable( $meta['dir'] . '/kit.js' ) ) {
			wp_enqueue_script( 'decorchi-kit', $meta['url'] . '/kit.js', array(), DECORCHI_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	},
	40
);

/** Print the icon sprite once, right after <body>. */
function decorchi_kit_sprite() {
	static $done = false;

	if ( $done ) {
		return;
	}

	$meta = decorchi_kit_meta();

	if ( ! $meta || ! is_readable( $meta['dir'] . '/icons.svg' ) ) {
		return;
	}

	$done = true;
	echo file_get_contents( $meta['dir'] . '/icons.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput -- trusted theme file.
}
add_action( 'wp_body_open', 'decorchi_kit_sprite', 1 );
add_action( 'wp_footer', 'decorchi_kit_sprite', 1 );

/** Kit icon (sprite symbol). Sizes: s 16, m 20, l 24. Stroke weight 2. */
function decorchi_kit_icon( $name, $size = 'm', $extra_class = '' ) {
	$name  = sanitize_key( $name );
	$class = 'dk-ico' . ( 's' === $size ? ' dk-ico--s' : ( 'l' === $size ? ' dk-ico--l' : '' ) ) . ( $extra_class ? ' ' . sanitize_html_class( $extra_class ) : '' );

	return '<svg class="' . esc_attr( $class ) . '" aria-hidden="true" focusable="false"><use href="#dk-i-' . esc_attr( $name ) . '"></use></svg>';
}

/** Style guide markup of a kit (all components), for the settings page. */
function decorchi_kit_guide_html( $id = '' ) {
	$meta = decorchi_kit_meta( $id );

	if ( ! $meta || ! is_readable( $meta['dir'] . '/guide.html' ) ) {
		return '';
	}

	$sprite = is_readable( $meta['dir'] . '/icons.svg' ) ? file_get_contents( $meta['dir'] . '/icons.svg' ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions

	return $sprite . file_get_contents( $meta['dir'] . '/guide.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
}

/** Customizer: simple kit switch (the full editor is in Decorchi > Settings). */
add_action(
	'customize_register',
	function ( $c ) {
		$choices = array( 'none' => 'بدون کیت' );

		foreach ( decorchi_kits() as $id => $m ) {
			$choices[ $id ] = isset( $m['name'] ) ? $m['name'] : $id;
		}

		$c->add_section( 'decorchi_kit_section', array( 'title' => 'کیت رابط کاربری', 'panel' => 'decorchi', 'priority' => 2 ) );
		$c->add_setting( 'decorchi_kit', array( 'default' => 'aghaz', 'sanitize_callback' => 'sanitize_key' ) );
		$c->add_control( 'decorchi_kit', array( 'label' => 'کیت فعال', 'section' => 'decorchi_kit_section', 'type' => 'select', 'choices' => $choices ) );
	}
);
