<?php
namespace Decorchi\Core\Domain;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Full partner record: business facts the customer can edit, and internal terms only staff can edit.
 * Everything is user meta with the dc_ prefix, so reports, discounts and the panel read the same data.
 */
class PartnerFields {

	public static function init() {
		add_action( 'show_user_profile', array( __CLASS__, 'admin_box' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'admin_box' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'admin_save' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'admin_save' ) );
		add_filter( 'manage_users_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_users_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		add_action( 'dccore_partner_approved', array( __CLASS__, 'stamp_approved' ) );
	}

	public static function volumes() {
		return array(
			''     => '—',
			'lt5'  => 'کمتر از ۵ میلیون تومان',
			'5_20' => '۵ تا ۲۰ میلیون',
			'20_50' => '۲۰ تا ۵۰ میلیون',
			'gt50' => 'بیش از ۵۰ میلیون',
		);
	}

	public static function businesses() {
		return array( 'cafe' => 'کافه و رستوران', 'shop' => 'فروشگاه دکور و هدیه', 'corp' => 'هدیه سازمانی', 'bakery' => 'قنادی و شیرینی', 'other' => 'سایر' );
	}

	public static function terms() {
		return array( 'cash' => 'نقدی', '7' => '۷ روزه', '14' => '۱۴ روزه', '30' => '۳۰ روزه', '60' => '۶۰ روزه' );
	}

	/** Customer-editable fields: key => label, type. */
	public static function public_fields() {
		return array(
			'dc_city'           => array( 'شهر', 'text' ),
			'dc_address'        => array( 'آدرس محل کسب‌وکار', 'text' ),
			'dc_national_id'    => array( 'شناسه یا کد ملی', 'text' ),
			'dc_econ_code'      => array( 'کد اقتصادی', 'text' ),
			'dc_website'        => array( 'وب‌سایت', 'url' ),
			'dc_instagram'      => array( 'اینستاگرام (بدون @)', 'text' ),
			'dc_business'       => array( 'نوع کسب‌وکار', 'businesses' ),
			'dc_monthly_volume' => array( 'حجم خرید ماهانه', 'volumes' ),
		);
	}

	public static function clean( $key, $raw ) {
		$raw = is_scalar( $raw ) ? (string) $raw : '';

		switch ( $key ) {
			case 'dc_website':
				return esc_url_raw( mb_substr( $raw, 0, 200 ) );
			case 'dc_business':
				return array_key_exists( sanitize_key( $raw ), self::businesses() ) ? sanitize_key( $raw ) : 'other';
			case 'dc_monthly_volume':
				return array_key_exists( sanitize_key( $raw ), self::volumes() ) ? sanitize_key( $raw ) : '';
			case 'dc_national_id':
			case 'dc_econ_code':
				return preg_replace( '/[^0-9]/', '', Helpers::digits( $raw ) );
			case 'dc_instagram':
				return preg_replace( '/[^A-Za-z0-9._]/', '', ltrim( $raw, '@' ) );
			default:
				return mb_substr( sanitize_text_field( $raw ), 0, 200 );
		}
	}

	/** Save the customer-editable subset from a request array. */
	public static function save_public( $uid, $src ) {
		foreach ( array_keys( self::public_fields() ) as $k ) {
			if ( isset( $src[ $k ] ) ) {
				update_user_meta( $uid, $k, self::clean( $k, wp_unslash( $src[ $k ] ) ) );
			}
		}
	}

	/** Render the editable inputs (panel profile and registration). */
	public static function inputs( $uid, $only = array() ) {
		foreach ( self::public_fields() as $k => $def ) {
			if ( $only && ! in_array( $k, $only, true ) ) {
				continue;
			}

			$v = $uid ? get_user_meta( $uid, $k, true ) : '';
			echo '<p><label for="' . esc_attr( $k ) . '">' . esc_html( $def[0] ) . '</label>';

			if ( 'businesses' === $def[1] || 'volumes' === $def[1] ) {
				$opts = 'businesses' === $def[1] ? self::businesses() : self::volumes();
				echo '<select name="' . esc_attr( $k ) . '" id="' . esc_attr( $k ) . '">';
				foreach ( $opts as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $v, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
			} else {
				$dir = in_array( $k, array( 'dc_website', 'dc_instagram', 'dc_national_id', 'dc_econ_code' ), true ) ? ' dir="ltr"' : '';
				echo '<input type="' . ( 'url' === $def[1] ? 'url' : 'text' ) . '" name="' . esc_attr( $k ) . '" id="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '"' . $dir . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}

			echo '</p>';
		}
	}

	/** Percentage of useful fields filled (used by the dashboard). */
	public static function completeness( $uid ) {
		$keys = array( 'dc_company_name', 'dc_phone', 'dc_city', 'dc_address', 'dc_business' );

		if ( Helpers::is_partner( $uid ) || Helpers::is_pending( $uid ) ) {
			$keys[] = 'dc_national_id';
			$keys[] = 'dc_monthly_volume';
		}

		$done = 0;

		foreach ( $keys as $k ) {
			if ( '' !== (string) get_user_meta( $uid, $k, true ) ) {
				++$done;
			}
		}

		return (int) round( $done / count( $keys ) * 100 );
	}

	public static function stamp_approved( $uid ) {
		if ( ! get_user_meta( $uid, 'dc_approved_at', true ) ) {
			update_user_meta( $uid, 'dc_approved_at', time() );
		}
	}

	/* ---------- admin ---------- */

	public static function admin_box( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$m = function ( $k ) use ( $user ) { return get_user_meta( $user->ID, $k, true ); };
		wp_nonce_field( 'dccore_partner_fields', 'dccore_pf_nonce' );

		echo '<h2>اطلاعات همکار (دکورچی)</h2><table class="form-table" role="presentation"><tbody>';

		foreach ( self::public_fields() as $k => $def ) {
			echo '<tr><th><label for="' . esc_attr( $k ) . '">' . esc_html( $def[0] ) . '</label></th><td>';
			if ( 'businesses' === $def[1] || 'volumes' === $def[1] ) {
				$opts = 'businesses' === $def[1] ? self::businesses() : self::volumes();
				echo '<select name="' . esc_attr( $k ) . '" id="' . esc_attr( $k ) . '">';
				foreach ( $opts as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) $m( $k ), (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
			} else {
				echo '<input type="text" class="regular-text" name="' . esc_attr( $k ) . '" id="' . esc_attr( $k ) . '" value="' . esc_attr( $m( $k ) ) . '">';
			}
			echo '</td></tr>';
		}

		echo '<tr><th><label for="dc_payment_terms">شرایط پرداخت</label></th><td><select name="dc_payment_terms" id="dc_payment_terms">';
		foreach ( self::terms() as $ov => $ol ) {
			echo '<option value="' . esc_attr( $ov ) . '"' . selected( (string) ( $m( 'dc_payment_terms' ) ? $m( 'dc_payment_terms' ) : 'cash' ), (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
		}
		echo '</select><p class="description">فقط یادداشت داخلی برای فروش؛ پرداخت اعتباری به‌طور خودکار اعمال نمی‌شود.</p></td></tr>';
		echo '<tr><th><label for="dc_credit_limit">سقف اعتبار</label></th><td><input type="text" class="regular-text" name="dc_credit_limit" id="dc_credit_limit" value="' . esc_attr( $m( 'dc_credit_limit' ) ) . '"></td></tr>';
		echo '<tr><th>مسئول حساب (کارشناس فروش)</th><td>';
		wp_dropdown_users( array( 'name' => 'dc_manager', 'selected' => (int) $m( 'dc_manager' ), 'show_option_none' => '—', 'capability' => 'manage_woocommerce' ) );
		echo '</td></tr>';
		echo '<tr><th><label for="dc_partner_note">یادداشت داخلی</label></th><td><textarea name="dc_partner_note" id="dc_partner_note" rows="3" class="large-text">' . esc_textarea( $m( 'dc_partner_note' ) ) . '</textarea></td></tr>';

		$ap = (int) $m( 'dc_approved_at' );
		if ( $ap ) {
			echo '<tr><th>تاریخ تأیید</th><td>' . esc_html( wp_date( get_option( 'date_format' ), $ap ) ) . '</td></tr>';
		}

		echo '</tbody></table>';
	}

	public static function admin_save( $uid ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['dccore_pf_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_pf_nonce'] ) ), 'dccore_partner_fields' ) ) {
			return;
		}

		self::save_public( $uid, $_POST ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- cleaned per key.

		$terms = isset( $_POST['dc_payment_terms'] ) ? sanitize_key( wp_unslash( $_POST['dc_payment_terms'] ) ) : 'cash';
		update_user_meta( $uid, 'dc_payment_terms', array_key_exists( $terms, self::terms() ) ? $terms : 'cash' );
		update_user_meta( $uid, 'dc_credit_limit', isset( $_POST['dc_credit_limit'] ) ? Helpers::num( wp_unslash( $_POST['dc_credit_limit'] ) ) : 0 );
		update_user_meta( $uid, 'dc_manager', isset( $_POST['dc_manager'] ) ? absint( $_POST['dc_manager'] ) : 0 );
		update_user_meta( $uid, 'dc_partner_note', isset( $_POST['dc_partner_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dc_partner_note'] ) ) : '' );
	}

	public static function columns( $cols ) {
		$cols['dc_company'] = 'شرکت / فروشگاه';
		$cols['dc_city']    = 'شهر';
		return $cols;
	}

	public static function column( $out, $col, $uid ) {
		if ( 'dc_company' === $col ) {
			$n = get_user_meta( $uid, 'dc_company_name', true );
			$c = Helpers::user_company( $uid );
			return esc_html( trim( $n . ( $c ? ' · ' . get_the_title( $c ) : '' ) ) );
		}
		if ( 'dc_city' === $col ) {
			return esc_html( get_user_meta( $uid, 'dc_city', true ) );
		}
		return $out;
	}
}
