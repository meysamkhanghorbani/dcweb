<?php
namespace Decorchi\Core\Notices;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** In-panel notifications (CPT dc_notice): manual announcements and automatic "new product" notices. */
class Notices {

	const CPT = 'dc_notice';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::CPT, function () { add_meta_box( 'dccore_notice', __( 'Audience and link', 'decorchi-core' ), array( __CLASS__, 'box' ), null, 'side', 'default' ); } );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_action( 'transition_post_status', array( __CLASS__, 'new_product' ), 10, 3 );
		add_action( 'decorchi_header_actions', array( __CLASS__, 'bell' ), 5 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array( 'name' => __( 'Notifications', 'decorchi-core' ), 'singular_name' => __( 'Notification', 'decorchi-core' ), 'add_new_item' => __( 'Add notification', 'decorchi-core' ), 'edit_item' => __( 'Edit notification', 'decorchi-core' ), 'all_items' => __( 'Notifications', 'decorchi-core' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'decorchi',
				'supports'        => array( 'title', 'editor' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function box( $post ) {
		wp_nonce_field( 'dccore_notice', 'dccore_notice_nonce' );
		$aud = get_post_meta( $post->ID, '_dc_aud', true );
		$aud = $aud ? $aud : 'all';
		echo '<p><label>' . esc_html__( 'Audience', 'decorchi-core' ) . '<br><select name="dc_aud" style="width:100%">';
		foreach ( array( 'all' => __( 'All users', 'decorchi-core' ), 'partners' => __( 'Partners', 'decorchi-core' ), 'customers' => __( 'Customers', 'decorchi-core' ) ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $aud, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></label></p><p><label>' . esc_html__( 'Link (optional)', 'decorchi-core' ) . '<br><input type="url" name="dc_url" style="width:100%" value="' . esc_attr( get_post_meta( $post->ID, '_dc_url', true ) ) . '"></label></p>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dccore_notice_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_notice_nonce'] ) ), 'dccore_notice' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$aud = isset( $_POST['dc_aud'] ) ? sanitize_key( wp_unslash( $_POST['dc_aud'] ) ) : 'all';
		update_post_meta( $post_id, '_dc_aud', in_array( $aud, array( 'all', 'partners', 'customers' ), true ) ? $aud : 'all' );
		update_post_meta( $post_id, '_dc_url', isset( $_POST['dc_url'] ) ? esc_url_raw( wp_unslash( $_POST['dc_url'] ) ) : '' );
	}

	/** First publish of a product creates a notice. */
	public static function new_product( $new, $old, $post ) {
		if ( 'product' !== $post->post_type || 'publish' !== $new || 'publish' === $old || ! Settings::get( 'auto_new_products' ) || get_post_meta( $post->ID, '_dc_notified', true ) ) {
			return;
		}
		update_post_meta( $post->ID, '_dc_notified', 1 );
		$id = wp_insert_post(
			array(
				'post_type'    => self::CPT,
				'post_status'  => 'publish',
				'post_title'   => sprintf( /* translators: %s: product name */ __( 'New product: %s', 'decorchi-core' ), $post->post_title ),
				'post_content' => '',
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_dc_aud', 'partners' === Settings::get( 'new_products_audience' ) ? 'partners' : 'all' );
			update_post_meta( $id, '_dc_url', get_permalink( $post->ID ) );
			update_post_meta( $id, '_dc_kind', 'new_product' );
			update_post_meta( $id, '_dc_product', $post->ID );
			do_action( 'dccore_new_product_notice', $id, $post );
		}
	}

	private static function audience_ok( $notice_id, $uid ) {
		$aud = get_post_meta( $notice_id, '_dc_aud', true );
		if ( 'partners' === $aud ) {
			return Helpers::is_partner( $uid );
		}
		if ( 'customers' === $aud ) {
			return ! Helpers::is_partner( $uid );
		}
		return true;
	}

	/** Latest notices visible to a user. */
	public static function for_user( $uid, $limit = 30 ) {
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 60, 'orderby' => 'date', 'order' => 'DESC', 'suppress_filters' => true ) ) as $p ) {
			if ( self::audience_ok( $p->ID, $uid ) ) {
				$out[] = $p;
			}
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	public static function unread_count( $uid ) {
		static $memo = array();
		if ( isset( $memo[ $uid ] ) ) {
			return $memo[ $uid ];
		}
		$seen = (int) get_user_meta( $uid, 'dc_notices_seen', true );
		$n    = 0;
		foreach ( self::for_user( $uid, 30 ) as $p ) {
			if ( strtotime( $p->post_date_gmt . ' UTC' ) > $seen ) {
				++$n;
			}
		}
		$memo[ $uid ] = $n;
		return $n;
	}

	public static function mark_seen( $uid ) {
		update_user_meta( $uid, 'dc_notices_seen', time() );
	}

	public static function bell() {
		if ( ! is_user_logged_in() || ! in_array( 'notices', (array) Settings::get( 'modules' ), true ) ) {
			return;
		}
		$n = self::unread_count( get_current_user_id() );
		printf(
			'<a class="dc-action dc-bell" href="%1$s" aria-label="%2$s"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 17V11a6 6 0 0 1 12 0v6l2 2H4zM10 21h4"/></svg>%3$s</a>',
			esc_url( wc_get_account_endpoint_url( 'dc-notices' ) ),
			esc_attr__( 'Notifications', 'decorchi-core' ),
			$n ? '<span class="dc-cart-count">' . esc_html( $n ) . '</span>' : ''
		);
	}

	public static function routes() {
		register_rest_route(
			'decorchi-core/v1',
			'/notices/seen',
			array(
				'methods'             => 'POST',
				'permission_callback' => 'is_user_logged_in',
				'callback'            => function () {
					self::mark_seen( get_current_user_id() );
					return rest_ensure_response( array( 'ok' => true ) );
				},
			)
		);
	}
}
