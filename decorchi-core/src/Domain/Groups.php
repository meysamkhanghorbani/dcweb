<?php
namespace Decorchi\Core\Domain;

use Decorchi\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/** Customer groups (CPT) and the user-profile fields: account type, groups, company. */
class Groups {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'show_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'edit_user_profile', array( __CLASS__, 'user_fields' ) );
		add_action( 'personal_options_update', array( __CLASS__, 'save_user' ) );
		add_action( 'edit_user_profile_update', array( __CLASS__, 'save_user' ) );
		add_filter( 'manage_dc_group_posts_columns', function ( $c ) { $c['dc_members'] = __( 'Members', 'decorchi-core' ); return $c; } );
		add_action( 'manage_dc_group_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function register() {
		register_post_type(
			'dc_group',
			array(
				'labels'          => array( 'name' => __( 'Customer groups', 'decorchi-core' ), 'singular_name' => __( 'Customer group', 'decorchi-core' ), 'add_new_item' => __( 'Add group', 'decorchi-core' ), 'edit_item' => __( 'Edit group', 'decorchi-core' ), 'all_items' => __( 'Customer groups', 'decorchi-core' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'decorchi',
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function column( $col, $post_id ) {
		if ( 'dc_members' === $col ) {
			$n = count( get_users( array( 'meta_key' => 'dc_groups', 'meta_value' => '"' . (int) $post_id . '"', 'meta_compare' => 'LIKE', 'fields' => 'ID', 'number' => 1000 ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
			echo esc_html( number_format_i18n( $n ) );
		}
	}

	public static function user_fields( $user ) {
		if ( ! current_user_can( 'edit_users' ) ) {
			return;
		}
		wp_nonce_field( 'dccore_user', 'dccore_user_nonce' );
		$groups = Helpers::user_groups( $user->ID );
		$type   = in_array( 'dc_partner', (array) $user->roles, true ) ? 'partner' : ( in_array( 'dc_partner_pending', (array) $user->roles, true ) ? 'pending' : 'customer' );
		echo '<h2>' . esc_html__( 'Decorchi', 'decorchi-core' ) . '</h2><table class="form-table" role="presentation"><tbody>';
		echo '<tr><th>' . esc_html__( 'Account type', 'decorchi-core' ) . '</th><td><select name="dc_account_type">';
		foreach ( array( 'customer' => __( 'Customer', 'decorchi-core' ), 'pending' => __( 'Pending partner', 'decorchi-core' ), 'partner' => __( 'Partner', 'decorchi-core' ) ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $type, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><p class="description">' . esc_html__( 'Applies only to customers and partners; staff roles are not changed.', 'decorchi-core' ) . '</p></td></tr>';
		echo '<tr><th>' . esc_html__( 'Groups', 'decorchi-core' ) . '</th><td>';
		Helpers::post_checklist( 'dc_group', 'dc_groups', $groups );
		echo '</td></tr><tr><th>' . esc_html__( 'Company', 'decorchi-core' ) . '</th><td><select name="dc_company">';
		foreach ( Helpers::companies_options() as $id => $l ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( Helpers::user_company( $user->ID ), $id, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr></tbody></table>';
	}

	public static function save_user( $user_id ) {
		if ( ! isset( $_POST['dccore_user_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_user_nonce'] ) ), 'dccore_user' ) || ! current_user_can( 'edit_users' ) ) {
			return;
		}
		update_user_meta( $user_id, 'dc_groups', Helpers::ids( isset( $_POST['dc_groups'] ) ? wp_unslash( $_POST['dc_groups'] ) : array() ) );
		update_user_meta( $user_id, 'dc_company', isset( $_POST['dc_company'] ) ? absint( $_POST['dc_company'] ) : 0 );
		$user = get_userdata( $user_id );
		$type = isset( $_POST['dc_account_type'] ) ? sanitize_key( wp_unslash( $_POST['dc_account_type'] ) ) : '';
		$own  = array_intersect( (array) $user->roles, array( 'customer', 'dc_partner', 'dc_partner_pending' ) );
		if ( $user && $own && count( $user->roles ) === count( $own ) ) {
			$map = array( 'customer' => 'customer', 'pending' => 'dc_partner_pending', 'partner' => 'dc_partner' );
			if ( isset( $map[ $type ] ) && ! in_array( $map[ $type ], (array) $user->roles, true ) ) {
				$user->set_role( $map[ $type ] );
			}
		}
		delete_transient( 'dccore_stats_' . $user_id );
	}
}
