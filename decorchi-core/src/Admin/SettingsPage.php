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
		add_action( 'admin_enqueue_scripts', array( KitSettings::class, 'assets' ) );
		KitSettings::init();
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
		if ( false === strpos( $hook, 'decorchi' ) && ! in_array( get_post_type(), array( 'dc_discount', 'dc_group', 'dc_company', 'dc_notice', 'dc_request', 'dc_slide' ), true ) ) {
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
		echo '</nav>';

		if ( 'kit' === $tab ) {
			KitSettings::render();
			echo '</div>';
			return;
		}

		if ( 'access' === $tab ) {
			self::roles_overview();
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'dccore' );
		echo '<input type="hidden" name="' . esc_attr( Settings::OPTION ) . '[_tab]" value="' . esc_attr( $tab ) . '"><table class="form-table" role="presentation"><tbody>';
		foreach ( Settings::fields() as $key => $f ) {
			if ( $f['tab'] !== $tab ) {
				continue;
			}
			$name = Settings::OPTION . '[' . $key . ']';
			$val  = isset( $vals[ $key ] ) ? $vals[ $key ] : $f['default'];
			if ( 'matrix' === $f['type'] ) {
				echo '<tr><td colspan="2"><h2>' . esc_html( $f['label'] ) . '</h2>';
				self::matrix( $name );
				echo '</td></tr>';
				continue;
			}
			echo '<tr><th scope="row">' . esc_html( $f['label'] ) . '</th><td>';
			switch ( $f['type'] ) {
				case 'checkbox':
					printf( '<label><input type="checkbox" name="%1$s" value="1"%2$s> %3$s</label>', esc_attr( $name ), checked( ! empty( $val ), true, false ), esc_html__( 'Enabled', 'decorchi-core' ) );
					break;
				case 'number':
					printf( '<input type="text" class="small-text" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $val ) );
					break;
				case 'text':
					printf( '<input type="text" class="regular-text" name="%1$s" value="%2$s">', esc_attr( $name ), esc_attr( $val ) );
					break;
				case 'textarea':
					printf( '<textarea class="large-text" rows="4" name="%1$s">%2$s</textarea>', esc_attr( $name ), esc_textarea( $val ) );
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

	/** Role cards: who is who and what each can do. */
	private static function roles_overview() {
		$counts = count_users();
		$roles  = isset( $counts['avail_roles'] ) ? $counts['avail_roles'] : array();
		$info   = array(
			'guest'          => array( 0, 'قیمت عادی. می‌تواند ثبت‌نام کند و استعلام بدهد. هیچ قیمت همکاری نمی‌بیند.' ),
			'customer'       => array( isset( $roles['customer'] ) ? (int) $roles['customer'] : 0, 'قیمت عادی و تخفیف‌های عمومی/شخصی. پنل سفارش، آمار و پیشنهاد دارد.' ),
			'pending'        => array( isset( $roles['dc_partner_pending'] ) ? (int) $roles['dc_partner_pending'] : 0, 'درخواست همکاری داده؛ تا تأیید قیمت عادی می‌بیند و پورسانت ندارد.' ),
			'partner'        => array( isset( $roles['dc_partner'] ) ? (int) $roles['dc_partner'] : 0, 'قیمت همکار، تخفیف گروه/شرکت، پورسانت و پیش‌فاکتور (طبق جدول پایین). به پیشخوان وردپرس دسترسی ندارد.' ),
			'company_owner'  => array( 0, 'شرکت دارد و مالک آن است: آمار و سفارش اعضا، تأیید عضو جدید. (هم‌زمان همکار یا مشتری است.)' ),
			'company_member' => array( 0, 'عضو شرکت است؛ قیمت و تخفیف شرکت را می‌گیرد ولی فقط سفارش خودش را می‌بیند.' ),
		);
		echo '<h2>نقش‌های سایت</h2><div class="dcc-roles">';
		foreach ( \Decorchi\Core\Domain\Access::audiences() as $k => $label ) {
			echo '<div class="dcc-role"><h3>' . esc_html( $label ) . '</h3>' . ( $info[ $k ][0] ? '<b>' . esc_html( number_format_i18n( $info[ $k ][0] ) ) . '</b> کاربر' : '' ) . '<p>' . esc_html( $info[ $k ][1] ) . '</p></div>';
		}
		echo '</div>';
	}

	/** Feature x audience checkbox table. */
	private static function matrix( $name ) {
		$aud = \Decorchi\Core\Domain\Access::audiences();
		echo '<table class="dcc-matrix"><thead><tr><th>امکان</th>';
		foreach ( $aud as $label ) {
			echo '<th>' . esc_html( $label ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( \Decorchi\Core\Domain\Access::features() as $fk => $f ) {
			$locked  = ! empty( $f['locked'] );
			$allowed = \Decorchi\Core\Domain\Access::allowed_audiences( $fk );
			echo '<tr' . ( $locked ? ' class="is-locked"' : '' ) . '><td><b>' . esc_html( $f['label'] ) . '</b>' . ( ! empty( $f['help'] ) ? '<small>' . esc_html( $f['help'] ) . '</small>' : '' ) . '</td>';
			foreach ( $aud as $ak => $al ) {
				printf( '<td><input type="checkbox" name="%1$s[%2$s][]" value="%3$s"%4$s%5$s aria-label="%6$s"></td>', esc_attr( $name ), esc_attr( $fk ), esc_attr( $ak ), checked( in_array( $ak, $allowed, true ), true, false ), $locked ? ' disabled' : '', esc_attr( $al ) );
			}
			echo '</tr>';
		}
		echo '</tbody></table><p class="description">ستون «مدیر شرکت» و «عضو شرکت» فقط وقتی ماژول شرکت‌ها روشن باشد معنی دارند. مدیران فروشگاه همیشه دسترسی کامل دارند.</p>';
	}
}
