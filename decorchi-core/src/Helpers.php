<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Small shared helpers. */
class Helpers {

	public static function user_has_role( $user_id, $role ) {
		$u = $user_id ? get_userdata( $user_id ) : false;
		return $u && in_array( $role, (array) $u->roles, true );
	}

	public static function is_partner( $user_id = 0 ) {
		return self::user_has_role( $user_id ? $user_id : get_current_user_id(), 'dc_partner' );
	}

	public static function is_pending( $user_id = 0 ) {
		return self::user_has_role( $user_id ? $user_id : get_current_user_id(), 'dc_partner_pending' );
	}

	/** @return int[] */
	public static function user_groups( $user_id ) {
		return array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, 'dc_groups', true ) ) ) );
	}

	public static function user_company( $user_id ) {
		return (int) get_user_meta( $user_id, 'dc_company', true );
	}

	/** @return int[] user IDs that belong to a company. */
	public static function company_members( $company_id ) {
		$ids = get_users( array( 'meta_key' => 'dc_company', 'meta_value' => (int) $company_id, 'fields' => 'ID', 'number' => 500 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		return array_map( 'intval', $ids );
	}

	public static function is_company_owner( $user_id ) {
		$cid = self::user_company( $user_id );
		return $cid && (int) get_post_meta( $cid, '_dc_owner', true ) === (int) $user_id;
	}

	public static function digits( $s ) {
		return strtr( (string) $s, array( '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '', ',' => '' ) );
	}

	public static function num( $v ) {
		return (float) preg_replace( '/[^0-9.\-]/', '', self::digits( $v ) );
	}

	public static function phone( $v ) {
		$d = preg_replace( '/[^0-9+]/', '', self::digits( $v ) );
		return substr( $d, 0, 20 );
	}

	public static function ids( $arr ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $arr ) ) ) );
	}

	/** Render a template; themes can override it at decorchi-core/<name>.php. */
	public static function view( $name, $vars = array() ) {
		$file = locate_template( 'decorchi-core/' . $name . '.php' );
		if ( ! $file ) {
			$file = DCCORE_DIR . 'templates/' . $name . '.php';
		}
		if ( is_readable( $file ) ) {
			extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
			include $file;
		}
	}

	public static function groups_options() {
		$out = array( 0 => __( 'None', 'decorchi-core' ) );
		foreach ( get_posts( array( 'post_type' => 'dc_group', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	public static function companies_options() {
		$out = array( 0 => __( 'None', 'decorchi-core' ) );
		foreach ( get_posts( array( 'post_type' => 'dc_company', 'post_status' => 'publish', 'numberposts' => 500, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	public static function term_checklist( $taxonomy, $name, $selected ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p>' . esc_html__( 'None yet.', 'decorchi-core' ) . '</p>';
			return;
		}
		echo '<div class="dcc-terms">';
		foreach ( $terms as $t ) {
			printf( '<label><input type="checkbox" name="%1$s[]" value="%2$d"%3$s> %4$s</label>', esc_attr( $name ), (int) $t->term_id, checked( in_array( (int) $t->term_id, $selected, true ), true, false ), esc_html( $t->name ) );
		}
		echo '</div>';
	}

	public static function post_checklist( $post_type, $name, $selected ) {
		$posts = get_posts( array( 'post_type' => $post_type, 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( ! $posts ) {
			echo '<p>' . esc_html__( 'None yet.', 'decorchi-core' ) . '</p>';
			return;
		}
		echo '<div class="dcc-terms">';
		foreach ( $posts as $p ) {
			printf( '<label><input type="checkbox" name="%1$s[]" value="%2$d"%3$s> %4$s</label>', esc_attr( $name ), (int) $p->ID, checked( in_array( (int) $p->ID, $selected, true ), true, false ), esc_html( $p->post_title ) );
		}
		echo '</div>';
	}

	public static function product_select( $name, $ids, $placeholder = '' ) {
		echo '<select class="wc-product-search" multiple="multiple" style="width:100%" name="' . esc_attr( $name ) . '[]" data-placeholder="' . esc_attr( $placeholder ? $placeholder : __( 'Search products...', 'decorchi-core' ) ) . '" data-action="woocommerce_json_search_products_and_variations">';
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				echo '<option value="' . esc_attr( $id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
			}
		}
		echo '</select>';
	}

	public static function customer_select( $name, $ids, $multiple = true ) {
		echo '<select class="wc-customer-search" ' . ( $multiple ? 'multiple="multiple"' : '' ) . ' style="width:100%" name="' . esc_attr( $name ) . ( $multiple ? '[]' : '' ) . '" data-placeholder="' . esc_attr__( 'Search customers...', 'decorchi-core' ) . '" data-allow_clear="true" data-action="woocommerce_json_search_customers">';
		foreach ( (array) $ids as $id ) {
			$u = $id ? get_userdata( $id ) : false;
			if ( $u ) {
				echo '<option value="' . esc_attr( $id ) . '" selected="selected">' . esc_html( $u->display_name . ' (#' . $id . ' - ' . $u->user_email . ')' ) . '</option>';
			}
		}
		echo '</select>';
	}
}
