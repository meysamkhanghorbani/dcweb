<?php
namespace Decorchi\Core\Admin;

use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** Top-level "Decorchi" menu and the tabbed settings page. */
class SettingsPage {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	public static function menu() {
		add_menu_page( __( 'Decorchi', 'decorchi-core' ), __( 'Decorchi', 'decorchi-core' ), 'manage_woocommerce', 'decorchi', array( Overview::class, 'render' ), 'dashicons-store', 55 );
		add_submenu_page( 'decorchi', __( 'Overview', 'decorchi-core' ), __( 'Overview', 'decorchi-core' ), 'manage_woocommerce', 'decorchi', array( Overview::class, 'render' ) );
		add_submenu_page( 'decorchi', __( 'Partner requests', 'decorchi-core' ), __( 'Partner requests', 'decorchi-core' ), 'manage_woocommerce', 'decorchi-partners', array( Partners::class, 'render' ) );
		add_submenu_page( 'decorchi', __( 'Settings', 'decorchi-core' ), __( 'Settings', 'decorchi-core' ), 'manage_woocommerce', 'decorchi-settings', array( __CLASS__, 'render' ) );
	}

	public static function register() {
		register_setting( 'dccore', Settings::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( Settings::class, 'sanitize' ) ) );
	}

	public static function assets( $hook ) {
		if ( false === strpos( $hook, 'decorchi' ) && ! in_array( get_post_type(), array( 'dc_discount', 'dc_group', 'dc_company', 'dc_notice' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'dccore-admin', DCCORE_URL . 'assets/admin.css', array(), DCCORE_VERSION );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tabs = Settings::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'general';
		$vals = Settings::all();

		echo '<div class="wrap dcc-wrap"><h1>' . esc_html__( 'Decorchi settings', 'decorchi-core' ) . '</h1>';
		settings_errors();
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $label ) {
			printf( '<a class="nav-tab%1$s" href="%2$s">%3$s</a>', $k === $tab ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=decorchi-settings&tab=' . $k ) ), esc_html( $label ) );
		}
		echo '</nav><form method="post" action="options.php">';
		settings_fields( 'dccore' );
		echo '<input type="hidden" name="' . esc_attr( Settings::OPTION ) . '[_tab]" value="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation"><tbody>';
		foreach ( Settings::fields() as $key => $f ) {
			if ( $f['tab'] !== $tab ) {
				continue;
			}
			$name = Settings::OPTION . '[' . $key . ']';
			$val  = isset( $vals[ $key ] ) ? $vals[ $key ] : $f['default'];
			echo '<tr><th scope="row">' . esc_html( $f['label'] ) . '</th><td>';
			switch ( $f['type'] ) {
				case 'checkbox':
					printf( '<label><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label>', esc_attr( $name ), checked( ! empty( $val ), true, false ), esc_html__( 'Enabled', 'decorchi-core' ) );
					break;
				case 'number':
					printf( '<input type="text" class="small-text" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $val ) );
					break;
				case 'select':
					$opts = isset( $f['options'] ) ? $f['options'] : call_user_func( $f['options_cb'] );
					echo '<select name="' . esc_attr( $name ) . '">';
					foreach ( $opts as $ov => $ol ) {
						echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $val, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
					}
					echo '</select>';
					break;
				case 'multicheck':
					foreach ( $f['options'] as $ov => $ol ) {
						printf( '<label style="display:block"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( $ov ), checked( in_array( $ov, (array) $val, true ), true, false ), esc_html( $ol ) );
					}
					break;
			}
			if ( ! empty( $f['help'] ) ) {
				echo '<p class="description">' . esc_html( $f['help'] ) . '</p>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
		submit_button();
		echo '</form></div>';
	}
}
