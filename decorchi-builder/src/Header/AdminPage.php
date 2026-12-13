<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens to build, assign, import and export header presets.
 *
 * The editor stores the whole layout as one JSON field, so saving is a
 * single nonce-protected POST. All data is re-sanitized server side by
 * Presets::sanitize_layout().
 */
class AdminPage {

	const SLUG   = 'dcb-headers';
	const ACTION = 'dcb_header_action';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 32 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_dcb_header_export', array( __CLASS__, 'export' ) );
	}

	/**
	 * Register the menu.
	 *
	 * @return void
	 */
	public static function menu() {
		$parent = class_exists( '\Decorchi\Core\Plugin' ) ? 'decorchi' : 'themes.php';

		add_submenu_page(
			$parent,
			__( 'Headers', 'decorchi-builder' ),
			__( 'Headers', 'decorchi-builder' ),
			'edit_theme_options',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Load editor assets only on this screen.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}

		wp_enqueue_style(
			'dcb-header-admin',
			DCB_URL . 'assets/header-admin.css',
			array(),
			DCB_VERSION
		);

		wp_enqueue_script(
			'dcb-header-admin',
			DCB_URL . 'assets/header-admin.js',
			array( 'wp-i18n' ),
			DCB_VERSION,
			true
		);

		$elements = array();

		foreach ( Elements::all() as $id => $def ) {
			$elements[ $id ] = array(
				'label'    => isset( $def['label'] ) ? $def['label'] : $id,
				'settings' => isset( $def['settings'] ) ? array_keys( (array) $def['settings'] ) : array(),
			);
		}

		wp_localize_script(
			'dcb-header-admin',
			'DCB_HEADER',
			array(
				'elements' => $elements,
				'rows'     => Presets::rows(),
				'areas'    => Presets::areas(),
				'i18n'     => array(
					'remove'  => __( 'Remove', 'decorchi-builder' ),
					'confirm' => __( 'Remove this element?', 'decorchi-builder' ),
				),
			)
		);
	}

	/**
	 * Build a nonce-protected action URL.
	 *
	 * @param string $do        Sub-action.
	 * @param int    $preset_id Preset ID.
	 * @return string
	 */
	private static function url( $do, $preset_id = 0 ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'do'     => $do,
					'preset' => absint( $preset_id ),
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * Render the admin screen (list, editor or assignment).
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'decorchi-builder' ) );
		}

		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice  = isset( $_GET['dcb_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['dcb_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap dcb-header-admin">';
		echo '<h1>' . esc_html__( 'Headers', 'decorchi-builder' ) . '</h1>';

		if ( $notice ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		if ( $edit_id && Presets::CPT === get_post_type( $edit_id ) ) {
			self::render_editor( $edit_id );
		} else {
			self::render_list();
			self::render_assignments();
		}

		echo '</div>';
	}

	/**
	 * Render the preset list and create/import forms.
	 *
	 * @return void
	 */
	private static function render_list() {
		$presets = Presets::all();

		echo '<h2>' . esc_html__( 'Your headers', 'decorchi-builder' ) . '</h2>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="do" value="create">';
		wp_nonce_field( self::ACTION );
		echo '<input type="text" name="name" class="regular-text" placeholder="' . esc_attr__( 'New header name', 'decorchi-builder' ) . '"> ';
		echo '<button class="button button-primary">' . esc_html__( 'Create header', 'decorchi-builder' ) . '</button>';
		echo '</form>';

		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="do" value="import">';
		wp_nonce_field( self::ACTION );
		echo '<input type="file" name="preset_file" accept=".json,application/json" required> ';
		echo '<button class="button">' . esc_html__( 'Import header', 'decorchi-builder' ) . '</button>';
		echo '</form>';

		if ( ! $presets ) {
			echo '<p>' . esc_html__( 'No headers yet. Create one above.', 'decorchi-builder' ) . '</p>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Name', 'decorchi-builder' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'decorchi-builder' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $presets as $preset ) {
			echo '<tr>';
			echo '<td><strong>' . esc_html( get_the_title( $preset ) ) . '</strong></td>';
			echo '<td>';
			echo '<a class="button button-primary" href="' . esc_url( add_query_arg( array( 'page' => self::SLUG, 'edit' => $preset->ID ), admin_url( 'admin.php' ) ) ) . '">' . esc_html__( 'Edit', 'decorchi-builder' ) . '</a> ';
			echo '<a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'dcb_header_export', 'preset' => $preset->ID ), admin_url( 'admin-post.php' ) ), 'dcb_header_export' ) ) . '">' . esc_html__( 'Export', 'decorchi-builder' ) . '</a> ';
			echo '<a class="button button-link-delete" href="' . esc_url( self::url( 'delete', $preset->ID ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this header?', 'decorchi-builder' ) ) . '\')">' . esc_html__( 'Delete', 'decorchi-builder' ) . '</a>';
			echo '</td></tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render the visual editor for one preset.
	 *
	 * @param int $preset_id Preset ID.
	 * @return void
	 */
	private static function render_editor( $preset_id ) {
		$layout = Presets::layout( $preset_id );

		if ( ! is_array( $layout ) ) {
			$layout = Presets::starter_layout();
		}

		$back = add_query_arg( array( 'page' => self::SLUG ), admin_url( 'admin.php' ) );

		echo '<p><a href="' . esc_url( $back ) . '">&larr; ' . esc_html__( 'Back to headers', 'decorchi-builder' ) . '</a></p>';
		echo '<h2>' . esc_html( get_the_title( $preset_id ) ) . '</h2>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dcb-editor">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="do" value="save">';
		echo '<input type="hidden" name="preset" value="' . esc_attr( $preset_id ) . '">';
		wp_nonce_field( self::ACTION );

		echo '<input type="hidden" name="layout" id="dcb-layout-json" value="' . esc_attr( wp_json_encode( $layout ) ) . '">';

		echo '<div class="dcb-ed">';

		echo '<div class="dcb-ed__palette"><h3>' . esc_html__( 'Elements', 'decorchi-builder' ) . '</h3><div class="dcb-palette" id="dcb-palette"></div>';
		echo '<p class="description">' . esc_html__( 'Drag an element into a header area.', 'decorchi-builder' ) . '</p></div>';

		echo '<div class="dcb-ed__canvas">';

		$settings = isset( $layout['settings'] ) ? $layout['settings'] : array();

		echo '<div class="dcb-ed__opts">';
		echo '<label><input type="checkbox" id="dcb-sticky"' . checked( ! empty( $settings['sticky'] ), true, false ) . '> ' . esc_html__( 'Sticky header', 'decorchi-builder' ) . '</label>';
		echo '<label><input type="checkbox" id="dcb-transparent"' . checked( ! empty( $settings['transparent'] ), true, false ) . '> ' . esc_html__( 'Transparent on front page', 'decorchi-builder' ) . '</label>';
		echo '</div>';

		$labels = array(
			'topbar' => __( 'Top bar', 'decorchi-builder' ),
			'main'   => __( 'Main row', 'decorchi-builder' ),
			'bottom' => __( 'Bottom row', 'decorchi-builder' ),
		);

		foreach ( Presets::rows() as $row ) {
			$enabled = ! empty( $settings['rows'][ $row ]['enabled'] );

			echo '<div class="dcb-row" data-row="' . esc_attr( $row ) . '">';
			echo '<div class="dcb-row__head"><label><input type="checkbox" class="dcb-row-enable"' . checked( $enabled, true, false ) . '> ' . esc_html( $labels[ $row ] ) . '</label></div>';
			echo '<div class="dcb-row__areas">';

			foreach ( Presets::areas() as $area ) {
				echo '<div class="dcb-area" data-row="' . esc_attr( $row ) . '" data-area="' . esc_attr( $area ) . '"><span class="dcb-area__name">' . esc_html( $area ) . '</span></div>';
			}

			echo '</div></div>';
		}

		echo '</div></div>';

		echo '<p class="submit"><button class="button button-primary button-hero">' . esc_html__( 'Save header', 'decorchi-builder' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * Render the assignment rules form.
	 *
	 * @return void
	 */
	private static function render_assignments() {
		$presets = Presets::all();

		if ( ! $presets ) {
			return;
		}

		$rules = Assignments::rules();

		$options = static function ( $selected ) use ( $presets ) {
			$html = '<option value="0">' . esc_html__( 'None', 'decorchi-builder' ) . '</option>';

			foreach ( $presets as $preset ) {
				$html .= '<option value="' . esc_attr( $preset->ID ) . '"' . selected( (int) $selected, (int) $preset->ID, false ) . '>' . esc_html( get_the_title( $preset ) ) . '</option>';
			}

			return $html;
		};

		echo '<hr><h2>' . esc_html__( 'Where each header appears', 'decorchi-builder' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="do" value="assign">';
		wp_nonce_field( self::ACTION );

		echo '<table class="form-table"><tbody>';

		echo '<tr><th>' . esc_html__( 'Whole site (default)', 'decorchi-builder' ) . '</th><td><select name="rules[default]">' . $options( $rules['default'] ) . '</select></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		$contexts = array(
			'front'    => __( 'Front page', 'decorchi-builder' ),
			'shop'     => __( 'Shop and categories', 'decorchi-builder' ),
			'product'  => __( 'Product page', 'decorchi-builder' ),
			'cart'     => __( 'Cart', 'decorchi-builder' ),
			'checkout' => __( 'Checkout', 'decorchi-builder' ),
			'account'  => __( 'Account', 'decorchi-builder' ),
			'blog'     => __( 'Blog', 'decorchi-builder' ),
		);

		foreach ( $contexts as $key => $label ) {
			$current = isset( $rules['contexts'][ $key ] ) ? $rules['contexts'][ $key ] : 0;
			echo '<tr><th>' . esc_html( $label ) . '</th><td><select name="rules[contexts][' . esc_attr( $key ) . ']">' . $options( $current ) . '</select></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '<tr><th colspan="2"><strong>' . esc_html__( 'By user role', 'decorchi-builder' ) . '</strong></th></tr>';

		$roles = array(
			'dc_partner' => __( 'Partner', 'decorchi-builder' ),
			'customer'   => __( 'Customer', 'decorchi-builder' ),
		);

		foreach ( $roles as $role => $label ) {
			if ( ! get_role( $role ) ) {
				continue;
			}

			$current = isset( $rules['roles'][ $role ] ) ? $rules['roles'][ $role ] : 0;
			echo '<tr><th>' . esc_html( $label ) . '</th><td><select name="rules[roles][' . esc_attr( $role ) . ']">' . $options( $current ) . '</select></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}

		echo '</tbody></table>';
		echo '<p class="submit"><button class="button button-primary">' . esc_html__( 'Save assignments', 'decorchi-builder' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * Redirect back with a notice.
	 *
	 * @param string $message Notice.
	 * @param int    $edit_id Optional preset to edit.
	 * @return void
	 */
	private static function redirect( $message, $edit_id = 0 ) {
		$args = array(
			'page'       => self::SLUG,
			'dcb_notice' => rawurlencode( $message ),
		);

		if ( $edit_id ) {
			$args['edit'] = absint( $edit_id );
		}

		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Handle all header actions.
	 *
	 * @return void
	 */
	public static function handle() {
		if (
			! current_user_can( 'edit_theme_options' ) ||
			! isset( $_REQUEST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), self::ACTION )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-builder' ) );
		}

		$do        = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
		$preset_id = isset( $_REQUEST['preset'] ) ? absint( $_REQUEST['preset'] ) : 0;

		switch ( $do ) {
			case 'create':
				$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
				$id   = Presets::create( $name );
				self::redirect(
					is_wp_error( $id ) ? $id->get_error_message() : __( 'Header created.', 'decorchi-builder' ),
					is_wp_error( $id ) ? 0 : $id
				);
				break;

			case 'save':
				$raw    = isset( $_POST['layout'] ) ? wp_unslash( $_POST['layout'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$layout = json_decode( (string) $raw, true );

				if ( ! is_array( $layout ) ) {
					self::redirect( __( 'The layout could not be read.', 'decorchi-builder' ), $preset_id );
				}

				$result = Presets::save_layout( $preset_id, $layout );
				self::redirect(
					is_wp_error( $result ) ? $result->get_error_message() : __( 'Header saved.', 'decorchi-builder' ),
					$preset_id
				);
				break;

			case 'assign':
				$rules = isset( $_POST['rules'] ) && is_array( $_POST['rules'] )
					? wp_unslash( $_POST['rules'] ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					: array();

				Assignments::save( $rules );
				self::redirect( __( 'Assignments saved.', 'decorchi-builder' ) );
				break;

			case 'import':
				self::do_import();
				break;

			case 'delete':
				Presets::delete( $preset_id );
				self::redirect( __( 'Header deleted.', 'decorchi-builder' ) );
				break;

			default:
				self::redirect( __( 'Unknown action.', 'decorchi-builder' ) );
		}
	}

	/**
	 * Import a preset from an uploaded JSON file.
	 *
	 * @return void
	 */
	private static function do_import() {
		if (
			empty( $_FILES['preset_file']['tmp_name'] ) ||
			! is_uploaded_file( $_FILES['preset_file']['tmp_name'] )
		) {
			self::redirect( __( 'No file was uploaded.', 'decorchi-builder' ) );
		}

		$size = isset( $_FILES['preset_file']['size'] ) ? (int) $_FILES['preset_file']['size'] : 0;

		if ( $size <= 0 || $size > 262144 ) {
			self::redirect( __( 'The file is empty or too large.', 'decorchi-builder' ) );
		}

		$name = isset( $_FILES['preset_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['preset_file']['name'] ) ) : '';

		if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			self::redirect( __( 'Please upload a .json file.', 'decorchi-builder' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$json = file_get_contents( $_FILES['preset_file']['tmp_name'] );
		$data = json_decode( (string) $json, true );

		if ( ! is_array( $data ) ) {
			self::redirect( __( 'The file is not valid JSON.', 'decorchi-builder' ) );
		}

		$title  = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : __( 'Imported header', 'decorchi-builder' );
		$layout = isset( $data['layout'] ) && is_array( $data['layout'] ) ? $data['layout'] : $data;

		$id = Presets::create( $title, $layout );

		self::redirect(
			is_wp_error( $id ) ? $id->get_error_message() : __( 'Header imported.', 'decorchi-builder' ),
			is_wp_error( $id ) ? 0 : $id
		);
	}

	/**
	 * Export a preset as JSON download.
	 *
	 * @return void
	 */
	public static function export() {
		if (
			! current_user_can( 'edit_theme_options' ) ||
			! isset( $_GET['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dcb_header_export' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-builder' ) );
		}

		$preset_id = isset( $_GET['preset'] ) ? absint( $_GET['preset'] ) : 0;
		$layout    = Presets::layout( $preset_id );

		if ( ! is_array( $layout ) ) {
			wp_die( esc_html__( 'Header not found.', 'decorchi-builder' ) );
		}

		$payload = array(
			'schema' => 'decorchi.header.v1',
			'name'   => get_the_title( $preset_id ),
			'layout' => $layout,
		);

		$json = wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$slug = sanitize_title( get_the_title( $preset_id ) );
		$slug = $slug ? $slug : 'header';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="decorchi-header-' . $slug . '.json"' );
		header( 'Content-Length: ' . strlen( $json ) );

		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}
}