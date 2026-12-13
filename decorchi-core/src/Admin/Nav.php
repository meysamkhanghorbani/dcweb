<?php
namespace Decorchi\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * One navigation bar across every Decorchi screen (own pages, custom post types and the pages
 * of the other Decorchi plugins). It is built from the registered submenu of "decorchi", so
 * it always matches what is installed and what the current user may open.
 */
class Nav {

	const POST_TYPES = array( 'dc_discount', 'dc_group', 'dc_company', 'dc_notice', 'dc_request', 'dc_slide' );

	public static function init() {
		add_action( 'in_admin_header', array( __CLASS__, 'render' ), 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
	}

	public static function is_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( $page && ( 0 === strpos( $page, 'decorchi' ) || 0 === strpos( $page, 'dc-' ) || 0 === strpos( $page, 'dcc' ) ) ) {
			return true;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && ! empty( $screen->post_type ) && in_array( $screen->post_type, self::POST_TYPES, true );
	}

	public static function body_class( $classes ) {
		return self::is_screen() ? $classes . ' dcc-has-nav' : $classes;
	}

	public static function assets() {
		if ( self::is_screen() ) {
			wp_enqueue_style( 'dccore-admin', DCCORE_URL . 'assets/admin.css', array(), DCCORE_VERSION );
		}
	}

	/** @return array list of array( label, url, slug ). */
	public static function items() {
		global $submenu;

		$out = array();

		if ( empty( $submenu['decorchi'] ) ) {
			return $out;
		}

		foreach ( $submenu['decorchi'] as $row ) {
			if ( empty( $row[0] ) || empty( $row[2] ) || ( ! empty( $row[1] ) && ! current_user_can( $row[1] ) ) ) {
				continue;
			}

			$slug = $row[2];
			$url  = false !== strpos( $slug, '.php' ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . $slug );
			$out[] = array( wp_strip_all_tags( $row[0] ), $url, $slug );
		}

		return $out;
	}

	public static function render() {
		if ( ! self::is_screen() ) {
			return;
		}

		$items = self::items();

		if ( ! $items ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$pt   = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';
		// phpcs:enable

		if ( ! $pt ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			$pt     = $screen && ! empty( $screen->post_type ) ? $screen->post_type : '';
		}

		echo '<nav class="dcc-nav" aria-label="' . esc_attr__( 'Decorchi', 'decorchi-core' ) . '"><span class="dcc-nav__brand">دکورچی</span>';

		foreach ( $items as $it ) {
			$on = ( $page && $page === $it[2] ) || ( $pt && false !== strpos( $it[2], 'post_type=' . $pt ) );
			echo '<a class="dcc-nav__a' . ( $on ? ' is-on' : '' ) . '" href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>';
		}

		echo '</nav>';
	}
}
