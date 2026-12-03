<?php
namespace Decorchi\Core\Domain;

use Decorchi\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/** Companies and organizations (CPT). Members are assigned from the user profile; the owner can see company orders. */
class Companies {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_dc_company', array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_dc_company', array( __CLASS__, 'save' ) );
		add_filter( 'manage_dc_company_posts_columns', function ( $c ) { $c['dc_members'] = __( 'Members', 'decorchi-core' ); return $c; } );
		add_action( 'manage_dc_company_posts_custom_column', function ( $col, $id ) { if ( 'dc_members' === $col ) { echo esc_html( number_format_i18n( count( Helpers::company_members( $id ) ) ) ); } }, 10, 2 );
	}

	public static function register() {
		register_post_type(
			'dc_company',
			array(
				'labels'          => array( 'name' => __( 'Companies', 'decorchi-core' ), 'singular_name' => __( 'Company', 'decorchi-core' ), 'add_new_item' => __( 'Add company', 'decorchi-core' ), 'edit_item' => __( 'Edit company', 'decorchi-core' ), 'all_items' => __( 'Companies', 'decorchi-core' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'decorchi',
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function boxes() {
		add_meta_box( 'dccore_company', __( 'Company details', 'decorchi-core' ), array( __CLASS__, 'box' ), null, 'normal', 'high' );
	}

	public static function box( $post ) {
		wp_nonce_field( 'dccore_company', 'dccore_company_nonce' );
		$f = array( '_dc_phone' => __( 'Phone', 'decorchi-core' ), '_dc_tax' => __( 'Registration / tax ID (optional)', 'decorchi-core' ), '_dc_address' => __( 'Address', 'decorchi-core' ) );
		echo '<table class="form-table"><tbody><tr><th>' . esc_html__( 'Owner (company admin)', 'decorchi-core' ) . '</th><td>';
		Helpers::customer_select( 'dc_owner', array( (int) get_post_meta( $post->ID, '_dc_owner', true ) ), false );
		echo '<p class="description">' . esc_html__( 'The owner can see orders and statistics of all company members in their panel.', 'decorchi-core' ) . '</p></td></tr>';
		foreach ( $f as $k => $l ) {
			echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="text" class="regular-text" name="' . esc_attr( ltrim( $k, '_' ) ) . '" value="' . esc_attr( get_post_meta( $post->ID, $k, true ) ) . '"></td></tr>';
		}
		echo '</tbody></table>';
		$members = Helpers::company_members( $post->ID );
		echo '<h4>' . esc_html__( 'Members', 'decorchi-core' ) . '</h4>';
		if ( $members ) {
			echo '<ul>';
			foreach ( $members as $id ) {
				$u = get_userdata( $id );
				if ( $u ) {
					echo '<li><a href="' . esc_url( get_edit_user_link( $id ) ) . '">' . esc_html( $u->display_name ) . '</a></li>';
				}
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No members yet. Assign the company on each user profile.', 'decorchi-core' ) . '</p>';
		}
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dccore_company_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_company_nonce'] ) ), 'dccore_company' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_dc_owner', isset( $_POST['dc_owner'] ) ? absint( $_POST['dc_owner'] ) : 0 );
		update_post_meta( $post_id, '_dc_phone', isset( $_POST['dc_phone'] ) ? Helpers::phone( wp_unslash( $_POST['dc_phone'] ) ) : '' );
		update_post_meta( $post_id, '_dc_tax', isset( $_POST['dc_tax'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_tax'] ) ) : '' );
		update_post_meta( $post_id, '_dc_address', isset( $_POST['dc_address'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_address'] ) ) : '' );
	}
}
