<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Customer or partner sign-up on the WooCommerce registration form, with optional manual approval. */
class Registration {

	public static function init() {
		add_action( 'woocommerce_register_form', array( __CLASS__, 'fields' ), 20 );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'validate' ), 20 );
		add_action( 'woocommerce_created_customer', array( __CLASS__, 'created' ), 20 );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'pending_notice' ), 1 );
		add_action( 'wp_enqueue_scripts', function () {
			if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
				wp_enqueue_script( 'dccore-register', DCCORE_URL . 'assets/register.js', array(), DCCORE_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			}
		} );
	}

	private static function partner_requested() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return Settings::get( 'partner_registration' ) && isset( $_POST['dc_account_type'] ) && 'partner' === sanitize_key( wp_unslash( $_POST['dc_account_type'] ) );
	}

	public static function fields() {
		$on = Settings::get( 'partner_registration' );
		echo '<div class="dc-reg">';
		if ( $on ) {
			echo '<p class="form-row"><label>' . esc_html__( 'Account type', 'decorchi-core' ) . '</label><span class="dc-reg-types"><label><input type="radio" name="dc_account_type" value="customer" checked> ' . esc_html__( 'Customer', 'decorchi-core' ) . '</label> <label><input type="radio" name="dc_account_type" value="partner"> ' . esc_html__( 'Partner (wholesale / business)', 'decorchi-core' ) . '</label></span></p>';
			echo '<div class="dc-reg-partner" hidden>';
			printf( '<p class="form-row form-row-wide"><label for="dc_company_name">%s <span class="required">*</span></label><input type="text" class="input-text" name="dc_company_name" id="dc_company_name"></p>', esc_html__( 'Company or shop name', 'decorchi-core' ) );
			printf( '<p class="form-row form-row-wide"><label for="dc_phone">%s <span class="required">*</span></label><input type="tel" class="input-text" name="dc_phone" id="dc_phone" inputmode="tel" dir="ltr"></p>', esc_html__( 'Mobile number', 'decorchi-core' ) );
			echo '<p class="form-row form-row-wide"><label for="dc_business">' . esc_html__( 'Business type', 'decorchi-core' ) . '</label><select name="dc_business" id="dc_business">';
			foreach ( array( 'cafe' => __( 'Cafe or restaurant', 'decorchi-core' ), 'shop' => __( 'Decor or gift shop', 'decorchi-core' ), 'corp' => __( 'Corporate gifts', 'decorchi-core' ), 'bakery' => __( 'Bakery or confectionery', 'decorchi-core' ), 'other' => __( 'Other', 'decorchi-core' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</option>';
			}
			echo '</select></p>';
			Domain\PartnerFields::inputs( 0, array( 'dc_city', 'dc_address', 'dc_national_id', 'dc_monthly_volume', 'dc_instagram', 'dc_website' ) );
			echo '</div>';
		}
		echo '<p class="form-row"><label><input type="checkbox" name="dc_pref_email_new" value="1" checked> ' . esc_html__( 'Email me about new products', 'decorchi-core' ) . '</label></p></div>';
	}

	public static function validate( $errors ) {
		if ( self::partner_requested() ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing
			if ( empty( trim( (string) ( isset( $_POST['dc_company_name'] ) ? wp_unslash( $_POST['dc_company_name'] ) : '' ) ) ) ) {
				$errors->add( 'dc_company', __( 'Company or shop name is required for partner accounts.', 'decorchi-core' ) );
			}
			if ( strlen( Helpers::phone( isset( $_POST['dc_phone'] ) ? wp_unslash( $_POST['dc_phone'] ) : '' ) ) < 10 ) {
				$errors->add( 'dc_phone', __( 'A valid mobile number is required for partner accounts.', 'decorchi-core' ) );
			}
			$req = array( 'city' => 'dc_city', 'address' => 'dc_address', 'national_id' => 'dc_national_id', 'monthly_volume' => 'dc_monthly_volume' );
			foreach ( (array) Settings::get( 'partner_required' ) as $r ) {
				if ( isset( $req[ $r ] ) && '' === trim( isset( $_POST[ $req[ $r ] ] ) ? (string) wp_unslash( $_POST[ $req[ $r ] ] ) : '' ) ) {
					$labels = Domain\PartnerFields::public_fields();
					$errors->add( 'dc_req_' . $r, sprintf( 'فیلد «%s» برای ثبت‌نام همکار لازم است.', $labels[ $req[ $r ] ][0] ) );
				}
			}
			// phpcs:enable
		}
		return $errors;
	}

	public static function created( $customer_id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		update_user_meta( $customer_id, 'dc_pref_email_new', isset( $_POST['dc_pref_email_new'] ) ? 1 : 0 );
		if ( ! self::partner_requested() ) {
			return;
		}
		$company = isset( $_POST['dc_company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_company_name'] ) ) : '';
		$phone   = isset( $_POST['dc_phone'] ) ? Helpers::phone( wp_unslash( $_POST['dc_phone'] ) ) : '';
		$biz     = isset( $_POST['dc_business'] ) ? sanitize_key( wp_unslash( $_POST['dc_business'] ) ) : 'other';
		// phpcs:enable
		update_user_meta( $customer_id, 'dc_company_name', $company );
		update_user_meta( $customer_id, 'dc_phone', $phone );
		update_user_meta( $customer_id, 'dc_business', $biz );
		Domain\PartnerFields::save_public( $customer_id, $_POST ); // phpcs:ignore WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		update_user_meta( $customer_id, 'billing_company', $company );
		update_user_meta( $customer_id, 'billing_phone', $phone );
		$user = get_userdata( $customer_id );
		if ( ! $user ) {
			return;
		}
		if ( 'auto' === Settings::get( 'partner_approval' ) ) {
			Admin\Partners::approve( $customer_id );
		} else {
			$user->set_role( 'dc_partner_pending' );
			do_action( 'dccore_partner_requested', $customer_id );
			wp_mail( get_option( 'admin_email' ), __( 'New partner request', 'decorchi-core' ), sprintf( /* translators: 1: company, 2: url */ __( "A new partner request is waiting.\n\nCompany: %1\$s\n\nReview: %2\$s", 'decorchi-core' ), $company, admin_url( 'admin.php?page=decorchi-partners' ) ) );
		}
	}

	public static function pending_notice() {
		if ( Helpers::is_pending() ) {
			echo '<div class="woocommerce-info">' . esc_html__( 'Your partner request is being reviewed. Until then you see regular customer prices.', 'decorchi-core' ) . '</div>';
		}
	}
}
