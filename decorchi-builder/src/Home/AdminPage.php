<?php
namespace Decorchi\Builder\Home;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screen to manage, import, export, activate and roll back
 * homepage templates.
 */
class AdminPage {

	const SLUG   = 'dcb-homepages';
	const ACTION = 'dcb_home_action';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_post_dcb_home_export', array( __CLASS__, 'export' ) );
	}

	/**
	 * Add the admin menu item.
	 *
	 * @return void
	 */
	public static function menu() {
		$parent = class_exists( '\Decorchi\Core\Plugin' ) ? 'decorchi' : 'themes.php';

		add_submenu_page(
			$parent,
			__( 'Homepages', 'decorchi-builder' ),
			__( 'Homepages', 'decorchi-builder' ),
			'edit_pages',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Build an action URL.
	 *
	 * @param string $do          Sub-action.
	 * @param int    $template_id  Template ID.
	 * @return string
	 */
	private static function action_url( $do, $template_id = 0 ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action'   => self::ACTION,
					'do'       => $do,
					'template' => absint( $template_id ),
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);
	}

	/**
	 * Render the admin screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'decorchi-builder' ) );
		}

		$templates = Templates::all();
		$active_id = Templates::active_id();

		$notice = isset( $_GET['dcb_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['dcb_notice'] ) ) : '';

		echo '<div class="wrap"><h1>' . esc_html__( 'Homepages', 'decorchi-builder' ) . '</h1>';

		if ( $notice ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		echo '<h2>' . esc_html__( 'Import a homepage', 'decorchi-builder' ) . '</h2>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		echo '<input type="hidden" name="do" value="import">';
		wp_nonce_field( self::ACTION );
		echo '<p><input type="text" name="tpl_name" class="regular-text" placeholder="' . esc_attr__( 'Optional name', 'decorchi-builder' ) . '"></p>';
		echo '<p><input type="file" name="tpl_file" accept=".json,application/json" required></p>';
		echo '<p><label><input type="checkbox" name="activate" value="1"> ' . esc_html__( 'Activate after import', 'decorchi-builder' ) . '</label></p>';
		echo '<p><button class="button button-primary">' . esc_html__( 'Import', 'decorchi-builder' ) . '</button></p>';
		echo '</form>';

		echo '<hr><h2>' . esc_html__( 'Your homepages', 'decorchi-builder' ) . '</h2>';

		if ( ! $templates ) {
			echo '<p>' . esc_html__( 'No homepage templates yet. Import one above or build a page with Elementor or WPBakery and assign it as the site front page.', 'decorchi-builder' ) . '</p>';
			echo '</div>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'Name', 'decorchi-builder' ) . '</th>';
		echo '<th>' . esc_html__( 'Sections', 'decorchi-builder' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'decorchi-builder' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'decorchi-builder' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $templates as $tpl ) {
			$config = Templates::config( $tpl->ID );
			$count  = is_array( $config ) && isset( $config['sections'] ) ? count( $config['sections'] ) : 0;
			$active = ( $active_id === (int) $tpl->ID );
			$backup = (bool) get_post_meta( $tpl->ID, Templates::BACKUP, true );

			echo '<tr>';
			echo '<td><strong>' . esc_html( get_the_title( $tpl ) ) . '</strong></td>';
			echo '<td>' . esc_html( number_format_i18n( $count ) ) . '</td>';
			echo '<td>' . ( $active ? '<span style="color:#0B6B47;font-weight:700">' . esc_html__( 'Active', 'decorchi-builder' ) . '</span>' : '&mdash;' ) . '</td>';
			echo '<td>';

			if ( ! $active ) {
				echo '<a class="button button-primary" href="' . esc_url( self::action_url( 'activate', $tpl->ID ) ) . '">' . esc_html__( 'Activate', 'decorchi-builder' ) . '</a> ';
			} else {
				echo '<a class="button" href="' . esc_url( self::action_url( 'deactivate', $tpl->ID ) ) . '">' . esc_html__( 'Deactivate', 'decorchi-builder' ) . '</a> ';
			}

			echo '<a class="button" href="' . esc_url(
				wp_nonce_url(
					add_query_arg(
						array(
							'action'   => 'dcb_home_export',
							'template' => $tpl->ID,
						),
						admin_url( 'admin-post.php' )
					),
					'dcb_home_export'
				)
			) . '">' . esc_html__( 'Export', 'decorchi-builder' ) . '</a> ';

			if ( $backup ) {
				echo '<a class="button" href="' . esc_url( self::action_url( 'rollback', $tpl->ID ) ) . '">' . esc_html__( 'Restore previous', 'decorchi-builder' ) . '</a> ';
			}

			echo '<a class="button button-link-delete" href="' . esc_url( self::action_url( 'delete', $tpl->ID ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Delete this homepage template?', 'decorchi-builder' ) ) . '\')">' . esc_html__( 'Delete', 'decorchi-builder' ) . '</a>';

			echo '</td></tr>';
		}

		echo '</tbody></table>';
		echo '<p class="description">' . esc_html__( 'The active template is shown on the site front page only when the front page is not set to a specific Elementor or WPBakery page.', 'decorchi-builder' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Redirect helper with a notice.
	 *
	 * @param string $message Notice message.
	 * @return void
	 */
	private static function redirect( $message ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::SLUG,
					'dcb_notice' => rawurlencode( $message ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle form and link actions.
	 *
	 * @return void
	 */
	public static function handle() {
		if (
			! current_user_can( 'edit_pages' ) ||
			! isset( $_REQUEST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), self::ACTION )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-builder' ) );
		}

		$do          = isset( $_REQUEST['do'] ) ? sanitize_key( wp_unslash( $_REQUEST['do'] ) ) : '';
		$template_id = isset( $_REQUEST['template'] ) ? absint( $_REQUEST['template'] ) : 0;

		switch ( $do ) {
			case 'import':
				self::do_import();
				break;

			case 'activate':
				$r = Templates::activate( $template_id );
				self::redirect(
					is_wp_error( $r )
						? $r->get_error_message()
						: __( 'Homepage activated.', 'decorchi-builder' )
				);
				break;

			case 'deactivate':
				Templates::deactivate();
				self::redirect( __( 'Homepage deactivated.', 'decorchi-builder' ) );
				break;

			case 'rollback':
				$r = Templates::rollback( $template_id );
				self::redirect(
					is_wp_error( $r )
						? $r->get_error_message()
						: __( 'Previous version restored.', 'decorchi-builder' )
				);
				break;

			case 'delete':
				Templates::delete( $template_id );
				self::redirect( __( 'Template deleted.', 'decorchi-builder' ) );
				break;

			default:
				self::redirect( __( 'Unknown action.', 'decorchi-builder' ) );
		}
	}

	/**
	 * Process an uploaded JSON file.
	 *
	 * @return void
	 */
	private static function do_import() {
		if (
			empty( $_FILES['tpl_file']['tmp_name'] ) ||
			! is_uploaded_file( $_FILES['tpl_file']['tmp_name'] )
		) {
			self::redirect( __( 'No file was uploaded.', 'decorchi-builder' ) );
		}

		$size = isset( $_FILES['tpl_file']['size'] ) ? (int) $_FILES['tpl_file']['size'] : 0;

		if ( $size <= 0 || $size > ImportExport::MAX_BYTES ) {
			self::redirect( __( 'The file is empty or too large.', 'decorchi-builder' ) );
		}

		$name = isset( $_FILES['tpl_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['tpl_file']['name'] ) ) : '';

		if ( 'json' !== strtolower( pathinfo( $name, PATHINFO_EXTENSION ) ) ) {
			self::redirect( __( 'Please upload a .json file.', 'decorchi-builder' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$json = file_get_contents( $_FILES['tpl_file']['tmp_name'] );

		$tpl_name = isset( $_POST['tpl_name'] ) ? sanitize_text_field( wp_unslash( $_POST['tpl_name'] ) ) : '';

		$result = ImportExport::import_as_template( (string) $json, $tpl_name );

		if ( is_wp_error( $result ) ) {
			self::redirect( $result->get_error_message() );
		}

		if ( ! empty( $_POST['activate'] ) ) {
			Templates::activate( $result['template_id'] );
		}

		$message = __( 'Homepage imported.', 'decorchi-builder' );

		if ( ! empty( $result['skipped'] ) ) {
			$message .= ' ' . sprintf(
				/* translators: %d: number of skipped sections */
				_n( '%d section was skipped.', '%d sections were skipped.', count( $result['skipped'] ), 'decorchi-builder' ),
				count( $result['skipped'] )
			);
		}

		self::redirect( $message );
	}

	/**
	 * Export a template as a JSON download.
	 *
	 * @return void
	 */
	public static function export() {
		if (
			! current_user_can( 'edit_pages' ) ||
			! isset( $_GET['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dcb_home_export' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-builder' ) );
		}

		$template_id = isset( $_GET['template'] ) ? absint( $_GET['template'] ) : 0;
		$json        = ImportExport::export( $template_id );

		if ( is_wp_error( $json ) ) {
			wp_die( esc_html( $json->get_error_message() ) );
		}

		$slug = sanitize_title( get_the_title( $template_id ) );
		$slug = $slug ? $slug : 'homepage';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="decorchi-' . $slug . '.json"' );
		header( 'Content-Length: ' . strlen( $json ) );

		echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}
}