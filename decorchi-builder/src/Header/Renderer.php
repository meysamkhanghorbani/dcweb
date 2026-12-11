<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Server-side header renderer.
 *
 * The theme calls Renderer::has_header() and Renderer::render() from
 * header.php. When no preset applies, the theme keeps its own markup.
 */
class Renderer {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
	}

	/**
	 * Enqueue the header stylesheet only when a preset renders.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( self::has_header() ) {
			wp_enqueue_style( 'dcb-header' );
			wp_enqueue_script( 'dcb-header' );
		}
	}

	/**
	 * Whether a built header should render.
	 *
	 * @return bool
	 */
	public static function has_header() {
		return (bool) Assignments::resolve();
	}

	/**
	 * Render the resolved header.
	 *
	 * @return void
	 */
	public static function render() {
		$preset_id = Assignments::resolve();

		if ( ! $preset_id ) {
			return;
		}

		$layout = Presets::layout( $preset_id );

		if ( ! is_array( $layout ) ) {
			return;
		}

		$settings = isset( $layout['settings'] ) ? $layout['settings'] : array();
		$rows     = isset( $layout['rows'] ) ? $layout['rows'] : array();

		$classes = array( 'dcb-header' );

		if ( ! empty( $settings['sticky'] ) ) {
			$classes[] = 'is-sticky';
		}

		if ( ! empty( $settings['transparent'] ) ) {
			$classes[] = 'is-transparent';
		}

		echo '<header class="' . esc_attr( implode( ' ', $classes ) ) . '" role="banner">';

		foreach ( Presets::rows() as $row ) {
			if ( empty( $settings['rows'][ $row ]['enabled'] ) ) {
				continue;
			}

			self::render_row( $row, isset( $rows[ $row ] ) ? $rows[ $row ] : array() );
		}

		echo '</header>';

		self::render_mobile_drawer( $rows );
	}

	/**
	 * Render one row.
	 *
	 * @param string $row       Row id.
	 * @param array  $row_areas Areas of the row.
	 * @return void
	 */
	private static function render_row( $row, array $row_areas ) {
		echo '<div class="dcb-hrow dcb-hrow--' . esc_attr( $row ) . '"><div class="dcb-hrow__inner">';

		foreach ( Presets::areas() as $area ) {
			$instances = isset( $row_areas[ $area ] ) && is_array( $row_areas[ $area ] )
				? $row_areas[ $area ]
				: array();

			echo '<div class="dcb-harea dcb-harea--' . esc_attr( $area ) . '">';

			foreach ( $instances as $instance ) {
				self::render_element( $instance );
			}

			echo '</div>';
		}

		echo '</div></div>';
	}

	/**
	 * Render one element instance.
	 *
	 * @param array $instance Sanitized element instance.
	 * @return void
	 */
	private static function render_element( array $instance ) {
		$id         = isset( $instance['id'] ) ? $instance['id'] : '';
		$definition = Elements::get( $id );

		if ( ! $definition || ! is_callable( $definition['render'] ) ) {
			return;
		}

		$settings = isset( $instance['settings'] ) ? (array) $instance['settings'] : array();

		echo '<div class="dcb-hel dcb-hel--' . esc_attr( sanitize_html_class( $id ) ) . '">';
		call_user_func( $definition['render'], $settings );
		echo '</div>';
	}

	/**
	 * Render the mobile drawer from the main menu element, if present.
	 *
	 * @param array $rows Rows.
	 * @return void
	 */
	private static function render_mobile_drawer( array $rows ) {
		$menu_settings = null;

		foreach ( $rows as $areas ) {
			if ( ! is_array( $areas ) ) {
				continue;
			}

			foreach ( $areas as $instances ) {
				foreach ( (array) $instances as $instance ) {
					if ( isset( $instance['id'] ) && 'menu' === $instance['id'] ) {
						$menu_settings = isset( $instance['settings'] ) ? $instance['settings'] : array();
						break 3;
					}
				}
			}
		}

		if ( null === $menu_settings ) {
			return;
		}

		echo '<button class="dcb-burger" aria-label="' . esc_attr__( 'Open menu', 'decorchi-builder' ) . '" aria-expanded="false" data-dcb-drawer>';
		echo '<span></span><span></span><span></span></button>';

		echo '<div class="dcb-drawer" id="dcb-drawer" hidden>';
		echo '<div class="dcb-drawer__panel" role="dialog" aria-modal="true">';

		Parts::menu(
			array_merge(
				is_array( $menu_settings ) ? $menu_settings : array(),
				array( 'mobile' => true )
			)
		);

		echo '</div></div>';
	}
}