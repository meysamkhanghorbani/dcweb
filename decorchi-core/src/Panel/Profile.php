<?php
namespace Decorchi\Core\Panel;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** User profile: business details, notification preferences and panel appearance. */
class Profile {

	const MODES   = array( 'auto', 'light', 'dark' );
	const ACCENTS = array( 'green', 'ocean', 'ink', 'sunset' );
	const DENS    = array( 'comfortable', 'compact' );

	public static function init() {
		add_action( 'admin_post_dccore_profile', array( __CLASS__, 'save' ) );
	}

	private static function select( $name, $options, $value ) {
		echo '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '">';
		foreach ( $options as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $value, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select>';
	}

	public static function render() {
		$uid  = get_current_user_id();
		$m    = function ( $k, $d = '' ) use ( $uid ) { $v = get_user_meta( $uid, $k, true ); return '' === $v ? $d : $v; };
		$user = get_userdata( $uid );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="woocommerce-message" role="status">' . esc_html__( 'Profile saved.', 'decorchi-core' ) . '</div>';
		}
		echo '<form class="dcp-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dccore_profile">';
		wp_nonce_field( 'dccore_profile', 'dccore_profile_nonce' );
		echo '<div class="dcp-grid"><section class="dcp-card"><h3>' . esc_html__( 'Business details', 'decorchi-core' ) . '</h3>';
		printf( '<p><label for="dc_company_name">%1$s</label><input type="text" name="dc_company_name" id="dc_company_name" value="%2$s"></p>', esc_html__( 'Company or shop name', 'decorchi-core' ), esc_attr( $m( 'dc_company_name' ) ) );
		printf( '<p><label for="dc_job">%1$s</label><input type="text" name="dc_job" id="dc_job" value="%2$s"></p>', esc_html__( 'Job title', 'decorchi-core' ), esc_attr( $m( 'dc_job' ) ) );
		printf( '<p><label for="dc_phone">%1$s</label><input type="tel" name="dc_phone" id="dc_phone" dir="ltr" value="%2$s"></p>', esc_html__( 'Mobile number', 'decorchi-core' ), esc_attr( $m( 'dc_phone' ) ) );
		echo '<p><label for="dc_lang">' . esc_html__( 'Preferred language', 'decorchi-core' ) . '</label>';
		self::select( 'dc_lang', array( 'fa' => 'فارسی', 'en' => 'English', 'ar' => 'العربية' ), $m( 'dc_lang', 'fa' ) );
		echo '</p>';
		\Decorchi\Core\Domain\PartnerFields::inputs( $uid );
		echo '<p class="description">' . esc_html( sprintf( /* translators: %s: email */ __( 'Email and password: use "Account details". Signed in as %s.', 'decorchi-core' ), $user->user_email ) ) . '</p></section>';

		echo '<section class="dcp-card"><h3>' . esc_html__( 'Notifications', 'decorchi-core' ) . '</h3>';
		printf( '<p><label><input type="checkbox" name="dc_pref_email_new" value="1"%1$s> %2$s</label></p>', checked( (int) $m( 'dc_pref_email_new', 0 ), 1, false ), esc_html__( 'Email me about new products', 'decorchi-core' ) );
		printf( '<p><label><input type="checkbox" name="dc_pref_sms_new" value="1"%1$s> %2$s</label></p>', checked( (int) $m( 'dc_pref_sms_new', 0 ), 1, false ), esc_html__( 'SMS about new products (if enabled by the shop)', 'decorchi-core' ) );
		echo '</section>';

		if ( Settings::get( 'appearance' ) ) {
			echo '<section class="dcp-card"><h3>' . esc_html__( 'Panel appearance', 'decorchi-core' ) . '</h3><p><label for="dc_ui_mode">' . esc_html__( 'Mode', 'decorchi-core' ) . '</label>';
			self::select( 'dc_ui_mode', array( 'auto' => __( 'Automatic', 'decorchi-core' ), 'light' => __( 'Light', 'decorchi-core' ), 'dark' => __( 'Dark', 'decorchi-core' ) ), $m( 'dc_ui_mode', 'auto' ) );
			echo '</p><p><label for="dc_ui_accent">' . esc_html__( 'Accent color', 'decorchi-core' ) . '</label>';
			self::select( 'dc_ui_accent', array( 'green' => __( 'Green', 'decorchi-core' ), 'ocean' => __( 'Ocean', 'decorchi-core' ), 'ink' => __( 'Ink', 'decorchi-core' ), 'sunset' => __( 'Sunset', 'decorchi-core' ) ), $m( 'dc_ui_accent', 'green' ) );
			echo '</p><p><label for="dc_ui_density">' . esc_html__( 'Density', 'decorchi-core' ) . '</label>';
			self::select( 'dc_ui_density', array( 'comfortable' => __( 'Comfortable', 'decorchi-core' ), 'compact' => __( 'Compact', 'decorchi-core' ) ), $m( 'dc_ui_density', 'comfortable' ) );
			echo '</p></section>';
		}
		echo '</div><p><button type="submit" class="button alt">' . esc_html__( 'Save profile', 'decorchi-core' ) . '</button></p></form>';
	}

	public static function save() {
		if ( ! is_user_logged_in() || ! isset( $_POST['dccore_profile_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_profile_nonce'] ) ), 'dccore_profile' ) ) {
			wp_die( esc_html__( 'Session expired. Go back and try again.', 'decorchi-core' ) );
		}
		$uid = get_current_user_id();
		$t   = function ( $k, $max = 120 ) { return isset( $_POST[ $k ] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST[ $k ] ) ), 0, $max ) : ''; }; // phpcs:ignore WordPress.Security.NonceVerification
		$phone = isset( $_POST['dc_phone'] ) ? Helpers::phone( wp_unslash( $_POST['dc_phone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		update_user_meta( $uid, 'dc_company_name', $t( 'dc_company_name' ) );
		update_user_meta( $uid, 'dc_job', $t( 'dc_job' ) );
		update_user_meta( $uid, 'dc_phone', $phone );
		update_user_meta( $uid, 'billing_company', $t( 'dc_company_name' ) );
		update_user_meta( $uid, 'billing_phone', $phone );
		\Decorchi\Core\Domain\PartnerFields::save_public( $uid, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		$lang = $t( 'dc_lang', 5 );
		update_user_meta( $uid, 'dc_lang', in_array( $lang, array( 'fa', 'en', 'ar' ), true ) ? $lang : 'fa' );
		update_user_meta( $uid, 'dc_pref_email_new', isset( $_POST['dc_pref_email_new'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		update_user_meta( $uid, 'dc_pref_sms_new', isset( $_POST['dc_pref_sms_new'] ) ? 1 : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( Settings::get( 'appearance' ) ) {
			$mode = $t( 'dc_ui_mode', 10 );
			$acc  = $t( 'dc_ui_accent', 10 );
			$den  = $t( 'dc_ui_density', 14 );
			update_user_meta( $uid, 'dc_ui_mode', in_array( $mode, self::MODES, true ) ? $mode : 'auto' );
			update_user_meta( $uid, 'dc_ui_accent', in_array( $acc, self::ACCENTS, true ) ? $acc : 'green' );
			update_user_meta( $uid, 'dc_ui_density', in_array( $den, self::DENS, true ) ? $den : 'comfortable' );
		}
		wp_safe_redirect( add_query_arg( 'saved', '1', wc_get_account_endpoint_url( 'dc-profile' ) ) );
		exit;
	}
}
