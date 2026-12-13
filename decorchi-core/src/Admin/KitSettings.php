<?php
namespace Decorchi\Core\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * "Appearance and kit" tab: pick the UI kit, edit its tokens with a live preview of every
 * component, reset to defaults. Values are stored as theme mods (decorchi_kit, decorchi_kit_tokens)
 * so the theme reads them without depending on this plugin.
 */
class KitSettings {

	const ACTION = 'dccore_kit_save';

	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'save' ) );
		add_action( 'wp_ajax_dccore_kit_vars', array( __CLASS__, 'ajax_vars' ) );
	}

	private static function ready() {
		return function_exists( 'decorchi_kits' ) && function_exists( 'decorchi_kit_id' );
	}

	public static function url( $extra = array() ) {
		return add_query_arg( array_merge( array( 'page' => 'decorchi-settings', 'tab' => 'kit' ), $extra ), admin_url( 'admin.php' ) );
	}

	public static function render() {
		if ( ! self::ready() ) {
			echo '<div class="notice notice-warning inline"><p>برای استفاده از کیت‌ها، تم «دکورچی» (نسخه ۰.۶ به بالا) باید فعال باشد.</p></div>';
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>کیت ذخیره شد. پیش‌نمایش پایین همان ظاهر سایت است.</p></div>';
		}

		$kits   = decorchi_kits();
		$active = decorchi_kit_id();
		$edit   = isset( $_GET['kit'] ) ? sanitize_key( wp_unslash( $_GET['kit'] ) ) : $active; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit   = isset( $kits[ $edit ] ) ? $edit : ( isset( $kits[ $active ] ) ? $active : '' );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="dcc-kit-form"><input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION, '_dcc_kit_nonce' );

		echo '<h2>کیت فعال سایت</h2><p class="description">کیت همه عناصر ظاهری را یک‌جا تعیین می‌کند: دکمه، فیلد، چک‌باکس، سوییچ، اسلایدر مقدار، تب، جدول، کارت، نشان، مودال، اعلان، نوار پیشرفت، حالت خالی و آیکن‌ها. این‌ها روی فروشگاه، ووکامرس و پنل کاربر اعمال می‌شوند.</p><div class="dcc-kits">';

		$choices = array( 'none' => array( 'name' => 'بدون کیت', 'description' => 'ظاهر قدیمی تم (مناسب برای بررسی یا بازگشت).' ) ) + $kits;

		foreach ( $choices as $id => $meta ) {
			echo '<label class="dcc-kitcard' . ( $id === $active ? ' is-on' : '' ) . '"><span><input type="radio" name="kit" value="' . esc_attr( $id ) . '"' . checked( $id, $active, false ) . '> <strong>' . esc_html( isset( $meta['name'] ) ? $meta['name'] : $id ) . '</strong>' . ( isset( $meta['version'] ) ? ' <small>v' . esc_html( $meta['version'] ) . '</small>' : '' ) . '</span><p>' . esc_html( isset( $meta['description'] ) ? $meta['description'] : '' ) . '</p>';

			if ( 'none' !== $id && $id !== $edit ) {
				echo '<a href="' . esc_url( self::url( array( 'kit' => $id ) ) ) . '">ویرایش توکن‌ها</a>';
			}

			echo '</label>';
		}

		echo '</div>';

		if ( ! $edit ) {
			echo '<p>' . esc_html( 'هیچ کیتی در تم پیدا نشد.' ) . '</p>';
			submit_button( 'ذخیره' );
			echo '</form>';
			return;
		}

		$meta = $kits[ $edit ];
		$vals = decorchi_kit_values( $edit );

		echo '<input type="hidden" name="edit_kit" value="' . esc_attr( $edit ) . '">';
		echo '<h2>توکن‌های کیت «' . esc_html( $meta['name'] ) . '»</h2><p class="description">پالت آماده رنگ‌ها را یک‌جا عوض می‌کند؛ هر رنگی که خودتان انتخاب کنید روی پالت اولویت دارد. سایه‌ها، لایه‌ها و ارتفاع‌ها از روی همین رنگ‌ها ساخته می‌شوند.</p><div class="dcc-tokens">';

		foreach ( (array) $meta['tokens'] as $key => $def ) {
			$val = isset( $vals[ $key ] ) ? $vals[ $key ] : '';
			echo '<label>' . esc_html( $def['label'] );

			if ( 'color' === $def['type'] ) {
				echo '<input type="color" name="tokens[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '">';
			} else {
				echo '<select name="tokens[' . esc_attr( $key ) . ']">';

				foreach ( $def['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( $val, $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}

				echo '</select>';
			}

			echo '</label>';
		}

		echo '</div><p class="submit">';
		submit_button( 'ذخیره کیت', 'primary', 'submit', false );
		echo ' ';
		submit_button( 'بازگردانی توکن‌ها به پیش‌فرض', 'secondary', 'reset', false );
		echo '</p></form>';

		$vars = function_exists( 'decorchi_kit_css_vars' ) ? decorchi_kit_css_vars( $edit ) : '';

		echo '<h2>پیش‌نمایش زنده همه عناصر</h2><div class="dcc-preview"><div id="dcc-kit-preview" class="dk-scope" style="' . esc_attr( $vars ) . '">';
		echo decorchi_kit_guide_html( $edit ); // phpcs:ignore WordPress.Security.EscapeOutput -- trusted theme file.
		echo '</div></div>';
	}

	/** Load kit CSS in the admin only on the kit tab. */
	public static function assets( $hook ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( false === strpos( $hook, 'decorchi-settings' ) || ! isset( $_GET['tab'] ) || 'kit' !== sanitize_key( wp_unslash( $_GET['tab'] ) ) || ! self::ready() ) {
			return;
		}

		$kits = decorchi_kits();
		$id   = isset( $_GET['kit'] ) ? sanitize_key( wp_unslash( $_GET['kit'] ) ) : decorchi_kit_id(); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! isset( $kits[ $id ] ) ) {
			$id = decorchi_kit_id();
		}

		if ( ! isset( $kits[ $id ] ) ) {
			return;
		}

		wp_enqueue_style( 'dccore-kit-fonts', get_template_directory_uri() . '/assets/css/fonts-local.css', array(), DCCORE_VERSION );
		wp_enqueue_style( 'dccore-kit-preview', $kits[ $id ]['url'] . '/kit.css', array( 'dccore-kit-fonts' ), DCCORE_VERSION );
		wp_enqueue_script( 'dccore-kit-preview', $kits[ $id ]['url'] . '/kit.js', array(), DCCORE_VERSION, true );
		wp_enqueue_script( 'dccore-kit-admin', DCCORE_URL . 'assets/kit-admin.js', array( 'jquery' ), DCCORE_VERSION, true );
		wp_localize_script(
			'dccore-kit-admin',
			'dccKit',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'dccore_kit_vars' ),
				'kit'   => $id,
			)
		);
	}

	/** Live preview: variables for the posted (unsaved) tokens. */
	public static function ajax_vars() {
		check_ajax_referer( 'dccore_kit_vars', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) || ! self::ready() ) {
			wp_send_json_error();
		}

		$id   = isset( $_POST['kit'] ) ? sanitize_key( wp_unslash( $_POST['kit'] ) ) : '';
		$kits = decorchi_kits();

		if ( ! isset( $kits[ $id ] ) ) {
			wp_send_json_error();
		}

		$over = self::clean_tokens( $id, isset( $_POST['tokens'] ) ? (array) wp_unslash( $_POST['tokens'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		wp_send_json_success( array( 'vars' => decorchi_kit_css_vars( $id, decorchi_kit_values( $id, $over ) ) ) );
	}

	private static function clean_tokens( $id, $raw ) {
		$kits = decorchi_kits();
		$out  = array();

		if ( empty( $kits[ $id ]['tokens'] ) ) {
			return $out;
		}

		foreach ( $kits[ $id ]['tokens'] as $key => $def ) {
			if ( ! isset( $raw[ $key ] ) ) {
				continue;
			}

			$v = decorchi_kit_clean_token( $def, is_scalar( $raw[ $key ] ) ? $raw[ $key ] : '' );

			if ( '' !== $v ) {
				$out[ $key ] = $v;
			}
		}

		return $out;
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_dcc_kit_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_dcc_kit_nonce'] ) ), self::ACTION ) ) {
			wp_die( esc_html__( 'Not allowed.', 'decorchi-core' ) );
		}

		if ( ! self::ready() ) {
			wp_safe_redirect( self::url() );
			exit;
		}

		$kits = decorchi_kits();
		$kit  = isset( $_POST['kit'] ) ? sanitize_key( wp_unslash( $_POST['kit'] ) ) : 'aghaz';
		$kit  = ( 'none' === $kit || isset( $kits[ $kit ] ) ) ? $kit : 'aghaz';
		$edit = isset( $_POST['edit_kit'] ) ? sanitize_key( wp_unslash( $_POST['edit_kit'] ) ) : '';

		set_theme_mod( 'decorchi_kit', $kit );

		if ( $edit && isset( $kits[ $edit ] ) ) {
			$all = get_theme_mod( 'decorchi_kit_tokens', array() );
			$all = is_array( $all ) ? $all : array();

			if ( isset( $_POST['reset'] ) ) {
				unset( $all[ $edit ] );
			} else {
				$all[ $edit ] = self::clean_tokens( $edit, isset( $_POST['tokens'] ) ? (array) wp_unslash( $_POST['tokens'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			}

			set_theme_mod( 'decorchi_kit_tokens', $all );
		}

		wp_safe_redirect( self::url( array( 'updated' => 1, 'kit' => $edit ? $edit : $kit ) ) );
		exit;
	}
}
