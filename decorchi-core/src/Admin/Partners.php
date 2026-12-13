<?php
namespace Decorchi\Core\Admin;

use Decorchi\Core\Settings;
use Decorchi\Core\Domain;

defined( 'ABSPATH' ) || exit;

/** Approve or reject partner registration requests. */
class Partners {

	public static function init() {
		add_action( 'admin_post_dccore_partner', array( __CLASS__, 'handle' ) );
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$users = get_users( array( 'role' => 'dc_partner_pending', 'orderby' => 'registered', 'order' => 'DESC', 'number' => 100 ) );
		echo '<div class="wrap dcc-wrap"><h1>' . esc_html__( 'Partner requests', 'decorchi-core' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( isset( $_GET['done'] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Done.', 'decorchi-core' ) . '</p></div>';
		}
		if ( ! $users ) {
			echo '<p>' . esc_html__( 'No pending requests.', 'decorchi-core' ) . '</p></div>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Name', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Company', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Phone', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Business', 'decorchi-core' ) . '</th><th>شهر / حجم ماهانه</th><th>' . esc_html__( 'Registered', 'decorchi-core' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $users as $u ) {
			$link = function ( $do ) use ( $u ) {
				return wp_nonce_url( admin_url( 'admin-post.php?action=dccore_partner&do=' . $do . '&user=' . $u->ID ), 'dccore_partner_' . $u->ID );
			};
			echo '<tr><td>' . esc_html( $u->display_name ) . '<br><small>' . esc_html( $u->user_email ) . '</small></td><td>' . esc_html( get_user_meta( $u->ID, 'dc_company_name', true ) ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'dc_phone', true ) ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'dc_business', true ) ) . '</td><td>' . esc_html( get_user_meta( $u->ID, 'dc_city', true ) . ' ' . ( Domain\PartnerFields::volumes()[ get_user_meta( $u->ID, 'dc_monthly_volume', true ) ] ?? '' ) ) . '</td><td>' . esc_html( mysql2date( get_option( 'date_format' ), $u->user_registered ) ) . '</td><td><a class="button button-primary" href="' . esc_url( $link( 'approve' ) ) . '">' . esc_html__( 'Approve', 'decorchi-core' ) . '</a> <a class="button" href="' . esc_url( $link( 'reject' ) ) . '">' . esc_html__( 'Reject', 'decorchi-core' ) . '</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	public static function handle() {
		$uid = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
		check_admin_referer( 'dccore_partner_' . $uid );
		if ( ! current_user_can( 'manage_woocommerce' ) || ! $uid ) {
			wp_die( esc_html__( 'Not allowed.', 'decorchi-core' ) );
		}
		$do   = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$user = get_userdata( $uid );
		if ( $user && in_array( 'dc_partner_pending', (array) $user->roles, true ) ) {
			if ( 'approve' === $do ) {
				self::approve( $uid );
			} elseif ( 'reject' === $do ) {
				$user->set_role( 'customer' );
				wp_mail( $user->user_email, __( 'Your partner request', 'decorchi-core' ), __( 'Your partner request could not be approved at this time. Your regular customer account stays active.', 'decorchi-core' ) );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=decorchi-partners&done=1' ) );
		exit;
	}

	/** Shared by manual and automatic approval. */
	public static function approve( $uid ) {
		$user = get_userdata( $uid );
		if ( ! $user ) {
			return;
		}
		$user->set_role( 'dc_partner' );
		$g = (int) Settings::get( 'partner_default_group' );
		if ( $g && ! get_user_meta( $uid, 'dc_groups', true ) ) {
			update_user_meta( $uid, 'dc_groups', array( $g ) );
		}
		do_action( 'dccore_partner_approved', $uid );
		wp_mail(
			$user->user_email,
			__( 'Your partner account is approved', 'decorchi-core' ),
			sprintf( /* translators: %s: account URL */ __( "Welcome! Your partner account is active. Partner prices are now shown when you sign in.\n\n%s", 'decorchi-core' ), wc_get_page_permalink( 'myaccount' ) )
		);
	}
}
