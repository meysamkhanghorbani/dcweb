<?php
/**
 * Decorchi skins, palettes and component kits.
 *
 * @package Decorchi
 */

defined( 'ABSPATH' ) || exit;

/** Skin ID => public label. */
function decorchi_skins() {
	return apply_filters(
		'decorchi_skins',
		array(
			'classic' => 'کلاسیک',
			'atelier' => 'آتلیه',
		)
	);
}

/** Palette format: label, primary, accent, ink, ground, surface, soft. */
function decorchi_palettes() {
	return apply_filters(
		'decorchi_palettes',
		array(
			'decorchi'     => array( 'سبز دکورچی', '#0B6B47', '#A75B30', '#051F20', '#F6F4EF', '#FFFFFF', '#DAF1DE' ),
			'pomegranate' => array( 'انار و گردو', '#6E1F24', '#B98A55', '#2A1A16', '#EDE4DA', '#FAF6F1', '#E2D3C3' ),
			'forest'      => array( 'جنگل', '#2F4A2C', '#93A872', '#17231A', '#E9EAE2', '#FAFAF6', '#DDE1D1' ),
			'lapis'       => array( 'لاجورد', '#1E3F73', '#C59A4A', '#111B2E', '#E6E9EE', '#F9FAFC', '#D6DCE7' ),
			'graphite'    => array( 'گرافیت و مرجان', '#C2412F', '#8C8F93', '#1C1D20', '#E4E4E2', '#F8F8F7', '#D7D7D4' ),
		)
	);
}

/**
 * Register future kits with decorchi_kits.
 * A non-legacy kit loads assets/css/kits/{id}.css from the child or parent theme.
 */
function decorchi_kits() {
	return apply_filters(
		'decorchi_kits',
		array(
			'legacy'   => 'ظاهر قبلی قالب',
			'workshop' => 'کارگاه دکورچی',
		)
	);
}

function decorchi_design_choice( $value, $choices, $default ) {
	if ( ! is_string( $value ) || sanitize_key( $value ) !== $value ) {
		return $default;
	}

	return is_array( $choices ) && array_key_exists( $value, $choices )
		? $value
		: $default;
}

function decorchi_skin() {
	return decorchi_design_choice(
		get_theme_mod( 'decorchi_skin', 'classic' ),
		decorchi_skins(),
		'classic'
	);
}

function decorchi_active_kit() {
	return decorchi_design_choice(
		get_theme_mod( 'decorchi_kit', 'legacy' ),
		decorchi_kits(),
		'legacy'
	);
}

add_action(
	'customize_register',
	function ( $customizer ) {
		$section = 'decorchi_skin_section';

		$customizer->add_section(
			$section,
			array(
				'title'       => 'کیت، اسکین و پالت',
				'description' => 'کیت ظاهر اجزا را عوض می‌کند؛ اسکین نحوه نمایش صفحه‌ها را. انتخاب آن‌ها محتوای صفحه اصلی را تغییر نمی‌دهد.',
				'panel'       => 'decorchi',
				'priority'    => 1,
			)
		);

		$fields = array(
			'kit'       => array( 'کیت اجزا', 'legacy', decorchi_kits() ),
			'skin'      => array( 'اسکین صفحه‌ها', 'classic', decorchi_skins() ),
			'palette'   => array( 'پالت آتلیه یا کیت فعال', 'pomegranate', wp_list_pluck( decorchi_palettes(), 0 ) ),
			'skin_home' => array(
				'استفاده از خانه اسکین وقتی صفحه‌ساز و JSON فعال نیستند',
				'1',
				array( '1' => 'بله', '0' => 'خیر' ),
			),
		);

		foreach ( $fields as $key => $field ) {
			$id      = 'decorchi_' . $key;
			$default = $field[1];
			$choices = $field[2];

			$customizer->add_setting(
				$id,
				array(
					'type'              => 'theme_mod',
					'default'           => $default,
					'capability'        => 'edit_theme_options',
					'sanitize_callback' => static function ( $value ) use ( $choices, $default ) {
						return decorchi_design_choice( $value, $choices, $default );
					},
				)
			);

			$customizer->add_control(
				$id,
				array(
					'label'   => $field[0],
					'section' => $section,
					'type'    => 'select',
					'choices' => $choices,
				)
			);
		}
	}
);

/* One entry point from the existing Builder appearance screen. No new admin menu. */
add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();

		if (
			! $screen ||
			! preg_match( '/(?:^|_page_)decorchi-appearance$/', $screen->id ) ||
			! current_user_can( 'edit_theme_options' )
		) {
			return;
		}

		$url = add_query_arg(
			'autofocus[section]',
			'decorchi_skin_section',
			admin_url( 'customize.php' )
		);

		printf(
			'<div class="notice notice-info inline"><p><strong>%s</strong> <a href="%s">%s</a></p></div>',
			esc_html( 'طراحی دکورچی:' ),
			esc_url( $url ),
			esc_html( 'انتخاب کیت، اسکین و پالت با پیش‌نمایش زنده' )
		);
	}
);

add_filter(
	'body_class',
	function ( $classes ) {
		$skin = decorchi_skin();
		$kit  = decorchi_active_kit();

		if ( 'classic' !== $skin || 'legacy' !== $kit ) {
			$classes = array_diff( $classes, array( 'dc-style-comic' ) );
		}
		if ( 'classic' !== $skin ) {
			$classes[] = 'dc-skin-' . $skin;
		}
		if ( 'legacy' !== $kit ) {
			$classes[] = 'dc-kit-' . $kit;
		}

		return array_values( array_unique( $classes ) );
	},
	20
);

add_action(
	'wp_enqueue_scripts',
	function () {
		$skin = decorchi_skin();
		$kit  = decorchi_active_kit();

		if ( 'classic' === $skin && 'legacy' === $kit ) {
			return;
		}

		/*
		 * enqueue.php adds comic.css as a dependency of decorchi-style.
		 * Dequeuing comic alone does not remove that dependency.
		 */
		$styles = wp_styles();
		if ( isset( $styles->registered['decorchi-style'] ) ) {
			$style       = $styles->registered['decorchi-style'];
			$style->deps = array_values( array_diff( $style->deps, array( 'decorchi-comic' ) ) );
		}
		wp_dequeue_style( 'decorchi-comic' );

		$last = 'decorchi-style';

		if ( 'classic' !== $skin ) {
			$css = 'skins/' . $skin . '/skin.css';
			$js  = 'skins/' . $skin . '/skin.js';

			if ( is_readable( get_theme_file_path( $css ) ) ) {
				wp_enqueue_style(
					'decorchi-skin',
					get_theme_file_uri( $css ),
					array( $last ),
					(string) filemtime( get_theme_file_path( $css ) )
				);
				$last = 'decorchi-skin';
			}
			if ( is_readable( get_theme_file_path( $js ) ) ) {
				wp_enqueue_script(
					'decorchi-skin',
					get_theme_file_uri( $js ),
					array( 'jquery' ),
					(string) filemtime( get_theme_file_path( $js ) ),
					true
				);
			}
		}

		if ( 'legacy' !== $kit ) {
			$css = 'assets/css/kits/' . $kit . '.css';
			if ( is_readable( get_theme_file_path( $css ) ) ) {
				wp_enqueue_style(
					'decorchi-kit',
					get_theme_file_uri( $css ),
					array( $last ),
					(string) filemtime( get_theme_file_path( $css ) )
				);
				$last = 'decorchi-kit';
			}
		}

		$palettes = decorchi_palettes();
		$id       = decorchi_design_choice(
			get_theme_mod( 'decorchi_palette', 'pomegranate' ),
			$palettes,
			'pomegranate'
		);
		if ( empty( $palettes[ $id ] ) || ! is_array( $palettes[ $id ] ) ) {
			return;
		}

		$palette = $palettes[ $id ];
		$vars    = '';
		$map     = array(
			'primary' => 1, 'accent' => 2, 'ink' => 3,
			'forest'  => 3, 'pine' => 3, 'moss' => 1,
			'ground'  => 4, 'surface' => 5, 'soft' => 6, 'line' => 6,
		);
		foreach ( $map as $name => $index ) {
			$color = isset( $palette[ $index ] ) && is_string( $palette[ $index ] )
				? sanitize_hex_color( $palette[ $index ] )
				: '';
			if ( $color ) {
				$vars .= '--dc-' . $name . ':' . $color . ';';
			}
		}

		/* Preserve the existing contract: explicit non-default colour overrides win. */
		if ( function_exists( 'decorchi_color_defaults' ) ) {
			foreach ( decorchi_color_defaults() as $name => $default ) {
				$value = get_theme_mod( 'decorchi_color_' . $name, '' );
				$color = is_string( $value ) ? sanitize_hex_color( $value ) : '';
				if ( $color && 0 !== strcasecmp( $color, (string) $default ) ) {
					$vars .= '--dc-' . sanitize_key( $name ) . ':' . $color . ';';
				}
			}
		}

		$selector = 'legacy' !== $kit ? 'body.dc-kit-' . $kit : 'body.dc-skin-' . $skin;
		wp_add_inline_style( $last, $selector . '{' . $vars . '}' );
	},
	30
);

add_filter(
	'template_include',
	function ( $template ) {
		if ( ! is_front_page() || ! get_theme_mod( 'decorchi_skin_home', '1' ) ) {
			return $template;
		}

		$builder = '\Decorchi\Builder\Home\FrontPage';
		if (
			is_callable( array( $builder, 'front_is_builder_page' ) ) &&
			$builder::front_is_builder_page()
		) {
			return $template;
		}
		if ( is_callable( array( $builder, 'has_template' ) ) && $builder::has_template() ) {
			return $template;
		}

		/* If Builder is disabled, do not hide an explicitly assigned static page. */
		if ( ! class_exists( $builder ) && 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
			return $template;
		}

		$home = get_theme_file_path( 'skins/' . decorchi_skin() . '/home.php' );
		return is_readable( $home ) ? $home : $template;
	},
	20
);