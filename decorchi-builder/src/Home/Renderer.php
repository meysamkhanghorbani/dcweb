<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Server-side renderer for Decorchi homepage configurations.
 *
 * The renderer receives already-sanitized section data. It does not know
 * whether the section came from JSON, Elementor or WPBakery.
 */
class Renderer {

	/**
	 * Prevent recursive rendering.
	 *
	 * @var bool
	 */
	private static $rendering = false;

	/**
	 * Register public renderer hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode(
			'decorchi_home',
			array( __CLASS__, 'shortcode' )
		);

		add_action(
			'dcb_render_home_config',
			array( __CLASS__, 'render' ),
			10,
			2
		);
	}

	/**
	 * Render a full homepage configuration.
	 *
	 * Expected structure:
	 *
	 * array(
	 *     'schema'   => 'decorchi.home.v1',
	 *     'name'     => 'Winter homepage',
	 *     'sections' => array(...)
	 * )
	 *
	 * @param array $config  Homepage configuration.
	 * @param array $context Optional rendering context.
	 * @return string
	 */
	public static function render( $config, $context = array() ) {
		if ( self::$rendering || ! is_array( $config ) ) {
			return '';
		}

		if (
			empty( $config['schema'] ) ||
			Registry::SCHEMA !== $config['schema']
		) {
			return '';
		}

		$sections = isset( $config['sections'] ) && is_array( $config['sections'] )
			? $config['sections']
			: array();

		if ( ! $sections ) {
			return '';
		}

		$context = wp_parse_args(
			is_array( $context ) ? $context : array(),
			array(
				'source'      => 'template',
				'template_id' => 0,
				'preview'     => false,
			)
		);

		self::$rendering = true;

		$output = '';

		foreach ( $sections as $position => $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}

			$clean = Registry::sanitize_section( $section );

			if ( is_wp_error( $clean ) || empty( $clean['enabled'] ) ) {
				continue;
			}

			$output .= self::render_section(
				$clean,
				array_merge(
					$context,
					array(
						'position' => (int) $position,
					)
				)
			);
		}

		self::$rendering = false;

		if ( '' === $output ) {
			return '';
		}

		$name = isset( $config['name'] )
			? sanitize_text_field( $config['name'] )
			: '';

		return sprintf(
			'<div class="dcb-home" data-dcb-schema="%1$s"%2$s>%3$s</div>',
			esc_attr( Registry::SCHEMA ),
			$name ? ' data-dcb-template="' . esc_attr( $name ) . '"' : '',
			$output
		);
	}

	/**
	 * Render one sanitized section.
	 *
	 * @param array $section Sanitized section instance.
	 * @param array $context Rendering context.
	 * @return string
	 */
	public static function render_section( array $section, array $context = array() ) {
		$definition = Registry::get( $section['type'] );

		if (
			! $definition ||
			! is_callable( $definition['render'] )
		) {
			return '';
		}

		self::enqueue_assets( $definition );

		$classes = array(
			'dcb-section',
			'dcb-section--' . sanitize_html_class( $section['type'] ),
		);

		/**
		 * Filters wrapper classes for one homepage section.
		 *
		 * @param array $classes    Wrapper classes.
		 * @param array $section    Section instance.
		 * @param array $definition Section definition.
		 * @param array $context    Render context.
		 */
		$classes = apply_filters(
			'dcb_home_section_classes',
			$classes,
			$section,
			$definition,
			$context
		);

		$classes = array_values(
			array_unique(
				array_filter(
					array_map( 'sanitize_html_class', (array) $classes )
				)
			)
		);

		ob_start();

		call_user_func(
			$definition['render'],
			$section['data'],
			$context,
			$section
		);

		$content = ob_get_clean();

		if ( '' === trim( $content ) ) {
			return '';
		}

		$html = sprintf(
			'<section id="%1$s" class="%2$s" data-dcb-section="%3$s">%4$s</section>',
			esc_attr( 'dcb-' . $section['id'] ),
			esc_attr( implode( ' ', $classes ) ),
			esc_attr( $section['type'] ),
			$content
		);

		/**
		 * Filters the final HTML of a homepage section.
		 *
		 * @param string $html       Section HTML.
		 * @param array  $section    Section instance.
		 * @param array  $definition Section definition.
		 * @param array  $context    Render context.
		 */
		return (string) apply_filters(
			'dcb_home_section_html',
			$html,
			$section,
			$definition,
			$context
		);
	}

	/**
	 * Enqueue assets declared by a section definition.
	 *
	 * Only registered handles can be loaded. Imported JSON cannot inject URLs.
	 *
	 * @param array $definition Section definition.
	 * @return void
	 */
	private static function enqueue_assets( array $definition ) {
		if ( empty( $definition['assets'] ) || ! is_array( $definition['assets'] ) ) {
			return;
		}

		$styles = isset( $definition['assets']['styles'] )
			? (array) $definition['assets']['styles']
			: array();

		$scripts = isset( $definition['assets']['scripts'] )
			? (array) $definition['assets']['scripts']
			: array();

		foreach ( $styles as $handle ) {
			$handle = sanitize_key( $handle );

			if ( $handle && wp_style_is( $handle, 'registered' ) ) {
				wp_enqueue_style( $handle );
			}
		}

		foreach ( $scripts as $handle ) {
			$handle = sanitize_key( $handle );

			if ( $handle && wp_script_is( $handle, 'registered' ) ) {
				wp_enqueue_script( $handle );
			}
		}
	}

	/**
	 * Shortcode renderer.
	 *
	 * This shortcode becomes useful after the template manager is added:
	 *
	 * [decorchi_home]
	 * [decorchi_home id="123"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'decorchi_home'
		);

		$template_id = absint( $atts['id'] );

		if ( ! $template_id ) {
			$template_id = absint(
				get_option( 'dcb_active_home_template', 0 )
			);
		}

		if ( ! $template_id ) {
			return '';
		}

		$config = get_post_meta(
			$template_id,
			'_dcb_home_config',
			true
		);

		if ( ! is_array( $config ) ) {
			return '';
		}

		return self::render(
			$config,
			array(
				'source'      => 'shortcode',
				'template_id' => $template_id,
			)
		);
	}
}