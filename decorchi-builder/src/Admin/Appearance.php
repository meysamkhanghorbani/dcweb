<?php
namespace Decorchi\Builder\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Appearance settings for the Decorchi theme. Values are stored as theme mods, so the theme works the same
 * with or without this plugin and the Customizer shows the same values.
 */
class Appearance {

	const SLUG = 'decorchi-appearance';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 25 );
		add_action( 'admin_post_dcb_appearance', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', function ( $hook ) {
			if ( false !== strpos( $hook, self::SLUG ) ) {
				wp_enqueue_style( 'wp-color-picker' );
				wp_enqueue_script( 'wp-color-picker' );
				wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".dcb-color").wpColorPicker();});' );
			}
		} );
	}

	public static function menu() {
		$t = __( 'Appearance', 'decorchi-builder' );
		if ( ! empty( $GLOBALS['admin_page_hooks']['decorchi'] ) ) {
			add_submenu_page( 'decorchi', $t, $t, 'manage_options', self::SLUG, array( __CLASS__, 'render' ) );
		} else {
			add_menu_page( $t, __( 'Decorchi', 'decorchi-builder' ), 'manage_options', self::SLUG, array( __CLASS__, 'render' ), 'dashicons-art', 54 );
		}
	}

	public static function tabs() {
		return array( 'style' => __( 'Style', 'decorchi-builder' ), 'colors' => __( 'Colors', 'decorchi-builder' ), 'header' => __( 'Header', 'decorchi-builder' ), 'footer' => __( 'Footer', 'decorchi-builder' ), 'shop' => __( 'Shop', 'decorchi-builder' ), 'product' => __( 'Product page', 'decorchi-builder' ) );
	}

	/** key (theme mod suffix) => tab, type, label, default, options */
	public static function fields() {
		return array(
			'style'                => array( 'style', 'select', __( 'Visual style', 'decorchi-builder' ), 'comic', array( 'comic' => __( 'Line-art comic (bold outlines, hard shadows)', 'decorchi-builder' ), 'clean' => __( 'Clean (soft)', 'decorchi-builder' ) ) ),
			'font_source'          => array( 'style', 'select', __( 'Font source', 'decorchi-builder' ), 'google', array( 'google' => __( 'Google Fonts (Vazirmatn and Outfit, needs access to Google)', 'decorchi-builder' ), 'local' => __( 'Local files in the theme fonts folder', 'decorchi-builder' ), 'system' => __( 'System fonts only', 'decorchi-builder' ) ) ),
			'radius'               => array( 'style', 'select', __( 'Corner roundness', 'decorchi-builder' ), 'md', array( 'sm' => __( 'Small', 'decorchi-builder' ), 'md' => __( 'Medium', 'decorchi-builder' ), 'lg' => __( 'Large', 'decorchi-builder' ) ) ),
			'color_primary'        => array( 'colors', 'color', __( 'Primary (deep green)', 'decorchi-builder' ), '#0B6B47' ),
			'color_accent'         => array( 'colors', 'color', __( 'Accent (mint)', 'decorchi-builder' ), '#30C898' ),
			'color_ink'            => array( 'colors', 'color', __( 'Ink', 'decorchi-builder' ), '#072A1E' ),
			'color_ground'         => array( 'colors', 'color', __( 'Page background (light grey)', 'decorchi-builder' ), '#ECEFF0' ),
			'color_neon'           => array( 'colors', 'color', __( 'Neon (use sparingly)', 'decorchi-builder' ), '#C8FF2E' ),
			'show_topbar'          => array( 'header', 'checkbox', __( 'Show the top bar (phone, WhatsApp, menu)', 'decorchi-builder' ), 1 ),
			'show_search'          => array( 'header', 'checkbox', __( 'Show search', 'decorchi-builder' ), 1 ),
			'show_lang'            => array( 'header', 'checkbox', __( 'Show language switcher', 'decorchi-builder' ), 1 ),
			'sticky_header'        => array( 'header', 'checkbox', __( 'Sticky header', 'decorchi-builder' ), 1 ),
			'footer_text'          => array( 'footer', 'text', __( 'Footer text', 'decorchi-builder' ), '' ),
			'footer_copy'          => array( 'footer', 'text', __( 'Copyright line (empty = automatic)', 'decorchi-builder' ), '' ),
			'shop_columns'         => array( 'shop', 'select', __( 'Product columns (desktop)', 'decorchi-builder' ), '4', array( '2' => '2', '3' => '3', '4' => '4', '5' => '5' ) ),
			'shop_per_page'        => array( 'shop', 'number', __( 'Products per page', 'decorchi-builder' ), 24 ),
			'show_contact_buttons' => array( 'product', 'checkbox', __( 'Show WhatsApp and Telegram order buttons', 'decorchi-builder' ), 1 ),
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = self::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'style'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'style';
		echo '<div class="wrap"><h1>' . esc_html__( 'Decorchi appearance', 'decorchi-builder' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'decorchi-builder' ) . '</p></div>';
		}
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $l ) {
			printf( '<a class="nav-tab%1$s" href="%2$s">%3$s</a>', $k === $tab ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $k ) ), esc_html( $l ) );
		}
		echo '</nav><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcb_appearance"><input type="hidden" name="tab" value="' . esc_attr( $tab ) . '">';
		wp_nonce_field( 'dcb_appearance' );
		echo '<table class="form-table"><tbody>';
		foreach ( self::fields() as $key => $f ) {
			if ( $f[0] !== $tab ) {
				continue;
			}
			$val = get_theme_mod( 'decorchi_' . $key, $f[3] );
			echo '<tr><th>' . esc_html( $f[2] ) . '</th><td>';
			$name = 'f[' . $key . ']';
			if ( 'select' === $f[1] ) {
				echo '<select name="' . esc_attr( $name ) . '">';
				foreach ( $f[4] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
			} elseif ( 'checkbox' === $f[1] ) {
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $val ), true, false ) . '> ' . esc_html__( 'Enabled', 'decorchi-builder' ) . '</label>';
			} elseif ( 'color' === $f[1] ) {
				echo '<input type="text" class="dcb-color" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" data-default-color="' . esc_attr( $f[3] ) . '">';
			} elseif ( 'number' === $f[1] ) {
				echo '<input type="number" min="4" max="60" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			} else {
				echo '<input type="text" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button();
		echo '</form><p class="description">' . esc_html__( 'Page layout is built with Elementor: use the Decorchi widgets and the "Decorchi pattern" control on any section.', 'decorchi-builder' ) . '</p></div>';
	}

	public static function save() {
		check_admin_referer( 'dcb_appearance' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'decorchi-builder' ) );
		}
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : 'style';
		$in  = isset( $_POST['f'] ) && is_array( $_POST['f'] ) ? wp_unslash( $_POST['f'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		foreach ( self::fields() as $key => $f ) {
			if ( $f[0] !== $tab ) {
				continue;
			}
			$v = isset( $in[ $key ] ) ? $in[ $key ] : null;
			switch ( $f[1] ) {
				case 'checkbox':
					$v = empty( $v ) ? 0 : 1;
					break;
				case 'select':
					$v = isset( $f[4][ $v ] ) ? (string) $v : (string) $f[3];
					break;
				case 'color':
					$v = (string) sanitize_hex_color( (string) $v );
					$v = $v ? $v : $f[3];
					break;
				case 'number':
					$v = max( 4, min( 60, (int) $v ) );
					break;
				default:
					$v = mb_substr( sanitize_text_field( (string) $v ), 0, 200 );
			}
			set_theme_mod( 'decorchi_' . $key, $v );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab . '&saved=1' ) );
		exit;
	}
}
