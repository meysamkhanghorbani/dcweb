<?php
namespace Decorchi\Core\Pricing;

use Decorchi\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Discount rules (CPT dc_discount).
 *
 * Rule config: kind (product|cart), label, type (percent|amount|fixed), value, min_cart, priority, start, end,
 * audience {everyone, roles[], groups[], companies[], users[]}, target {all, categories[], tags[], products[], exclude_*}.
 */
class Rules {

	const CPT  = 'dc_discount';
	const META = '_dc_rule';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_action( 'trashed_post', array( __CLASS__, 'bump' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'bump' ) );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array( 'name' => __( 'Discounts', 'decorchi-core' ), 'singular_name' => __( 'Discount rule', 'decorchi-core' ), 'add_new_item' => __( 'Add discount rule', 'decorchi-core' ), 'edit_item' => __( 'Edit discount rule', 'decorchi-core' ), 'all_items' => __( 'Discounts', 'decorchi-core' ) ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'decorchi',
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function bump() {
		update_option( 'dccore_rules_ver', (int) get_option( 'dccore_rules_ver', 1 ) + 1, false );
		if ( function_exists( 'wc_delete_product_transients' ) ) {
			delete_transient( 'wc_var_prices_dccore' );
		}
	}

	public static function defaults() {
		return array(
			'kind' => 'product', 'label' => '', 'type' => 'percent', 'value' => 10, 'min_cart' => 0, 'priority' => 10, 'start' => '', 'end' => '',
			'audience' => array( 'everyone' => false, 'roles' => array(), 'groups' => array(), 'companies' => array(), 'users' => array() ),
			'target'   => array( 'all' => true, 'categories' => array(), 'tags' => array(), 'products' => array(), 'exclude_products' => array(), 'exclude_categories' => array() ),
		);
	}

	private static function date( $v ) {
		$v = sanitize_text_field( (string) $v );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	}

	public static function sanitize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$d   = self::defaults();
		$g   = function ( $a, $k, $def = '' ) { return isset( $a[ $k ] ) ? $a[ $k ] : $def; };
		$aud = isset( $raw['audience'] ) && is_array( $raw['audience'] ) ? $raw['audience'] : array();
		$tgt = isset( $raw['target'] ) && is_array( $raw['target'] ) ? $raw['target'] : array();

		$kind = 'cart' === $g( $raw, 'kind' ) ? 'cart' : 'product';
		$type = in_array( $g( $raw, 'type' ), array( 'percent', 'amount', 'fixed' ), true ) ? $raw['type'] : 'percent';
		if ( 'cart' === $kind && 'fixed' === $type ) {
			$type = 'amount';
		}
		$value = max( 0, Helpers::num( $g( $raw, 'value', 0 ) ) );
		if ( 'percent' === $type ) {
			$value = min( 100, $value );
		}
		return array(
			'kind'     => $kind,
			'label'    => mb_substr( sanitize_text_field( $g( $raw, 'label' ) ), 0, 80 ),
			'type'     => $type,
			'value'    => $value,
			'min_cart' => max( 0, Helpers::num( $g( $raw, 'min_cart', 0 ) ) ),
			'priority' => (int) Helpers::num( $g( $raw, 'priority', 10 ) ),
			'start'    => self::date( $g( $raw, 'start' ) ),
			'end'      => self::date( $g( $raw, 'end' ) ),
			'audience' => array(
				'everyone'  => ! empty( $aud['everyone'] ),
				'roles'     => array_values( array_intersect( array_map( 'sanitize_key', (array) $g( $aud, 'roles', array() ) ), array( 'dc_partner', 'customer', 'dc_partner_pending' ) ) ),
				'groups'    => Helpers::ids( $g( $aud, 'groups', array() ) ),
				'companies' => Helpers::ids( $g( $aud, 'companies', array() ) ),
				'users'     => Helpers::ids( $g( $aud, 'users', array() ) ),
			),
			'target'   => array(
				'all'                => ! empty( $tgt['all'] ),
				'categories'         => Helpers::ids( $g( $tgt, 'categories', array() ) ),
				'tags'               => Helpers::ids( $g( $tgt, 'tags', array() ) ),
				'products'           => Helpers::ids( $g( $tgt, 'products', array() ) ),
				'exclude_products'   => Helpers::ids( $g( $tgt, 'exclude_products', array() ) ),
				'exclude_categories' => Helpers::ids( $g( $tgt, 'exclude_categories', array() ) ),
			),
		);
	}

	public static function load( $post_id ) {
		$raw = get_post_meta( $post_id, self::META, true );
		return self::sanitize( is_string( $raw ) ? json_decode( $raw, true ) : $raw );
	}

	/** All published rules (cached per request and by version). */
	public static function all() {
		static $local = array();
		$ver = (int) get_option( 'dccore_rules_ver', 1 );
		if ( isset( $local[ $ver ] ) ) {
			return $local[ $ver ];
		}
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 200, 'suppress_filters' => true ) ) as $p ) {
			$cfg          = self::load( $p->ID );
			$cfg['id']    = $p->ID;
			$cfg['label'] = $cfg['label'] ? $cfg['label'] : $p->post_title;
			$out[]        = $cfg;
		}
		usort( $out, function ( $a, $b ) { return $a['priority'] <=> $b['priority']; } );
		$local[ $ver ] = $out;
		return $out;
	}

	public static function in_schedule( $r ) {
		$today = wp_date( 'Y-m-d' );
		return ( ! $r['start'] || $today >= $r['start'] ) && ( ! $r['end'] || $today <= $r['end'] );
	}

	public static function matches_user( $r, $uid ) {
		$a = $r['audience'];
		if ( $a['everyone'] ) {
			return true;
		}
		if ( ! $uid ) {
			return false;
		}
		$user = get_userdata( $uid );
		if ( $user && array_intersect( (array) $user->roles, $a['roles'] ) ) {
			return true;
		}
		return in_array( (int) $uid, $a['users'], true )
			|| (bool) array_intersect( Helpers::user_groups( $uid ), $a['groups'] )
			|| ( Helpers::user_company( $uid ) && in_array( Helpers::user_company( $uid ), $a['companies'], true ) );
	}

	/** Active rules for a user, optionally filtered by kind. */
	public static function for_user( $uid, $kind = '' ) {
		$out = array();
		foreach ( self::all() as $r ) {
			if ( ( ! $kind || $kind === $r['kind'] ) && self::in_schedule( $r ) && self::matches_user( $r, $uid ) ) {
				$out[] = $r;
			}
		}
		return $out;
	}

	public static function matches_product( $r, $product_id ) {
		$t = $r['target'];
		if ( in_array( $product_id, $t['exclude_products'], true ) ) {
			return false;
		}
		$cats = array_map( 'intval', wc_get_product_cat_ids( $product_id ) );
		if ( $t['exclude_categories'] && array_intersect( $cats, $t['exclude_categories'] ) ) {
			return false;
		}
		if ( $t['all'] ) {
			return true;
		}
		if ( in_array( $product_id, $t['products'], true ) || array_intersect( $cats, $t['categories'] ) ) {
			return true;
		}
		if ( $t['tags'] ) {
			$tags = array_map( 'intval', (array) wp_get_post_terms( $product_id, 'product_tag', array( 'fields' => 'ids' ) ) );
			return (bool) array_intersect( $tags, $t['tags'] );
		}
		return false;
	}

	/** Short human description for the user panel. */
	public static function describe( $r ) {
		$val = 'percent' === $r['type'] ? rtrim( rtrim( number_format( $r['value'], 2 ), '0' ), '.' ) . '%' : wp_strip_all_tags( wc_price( $r['value'] ) );
		if ( 'cart' === $r['kind'] ) {
			/* translators: 1: discount value, 2: minimum cart total */
			return $r['min_cart'] > 0 ? sprintf( __( '%1$s off your cart over %2$s', 'decorchi-core' ), $val, wp_strip_all_tags( wc_price( $r['min_cart'] ) ) ) : sprintf( __( '%s off your cart', 'decorchi-core' ), $val );
		}
		if ( 'fixed' === $r['type'] ) {
			/* translators: %s: price */
			return sprintf( __( 'Fixed price %s per unit', 'decorchi-core' ), $val );
		}
		/* translators: %s: discount value */
		return sprintf( __( '%s off prices', 'decorchi-core' ), $val );
	}

	/* ---------- admin ---------- */

	public static function boxes() {
		add_meta_box( 'dccore_rule', __( 'Discount rule', 'decorchi-core' ), array( __CLASS__, 'box' ), null, 'normal', 'high' );
	}

	public static function box( $post ) {
		wp_nonce_field( 'dccore_rule', 'dccore_rule_nonce' );
		$r = self::load( $post->ID );
		$a = $r['audience'];
		$t = $r['target'];
		echo '<h3>' . esc_html__( '1. What', 'decorchi-core' ) . '</h3><table class="form-table"><tbody>';
		echo '<tr><th>' . esc_html__( 'Rule type', 'decorchi-core' ) . '</th><td><select name="rule[kind]"><option value="product"' . selected( $r['kind'], 'product', false ) . '>' . esc_html__( 'Product price discount', 'decorchi-core' ) . '</option><option value="cart"' . selected( $r['kind'], 'cart', false ) . '>' . esc_html__( 'Cart discount (when cart reaches an amount)', 'decorchi-core' ) . '</option></select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Label shown to buyers', 'decorchi-core' ) . '</th><td><input type="text" class="regular-text" name="rule[label]" value="' . esc_attr( $r['label'] ) . '"></td></tr>';
		echo '<tr><th>' . esc_html__( 'Discount', 'decorchi-core' ) . '</th><td><select name="rule[type]"><option value="percent"' . selected( $r['type'], 'percent', false ) . '>' . esc_html__( 'Percent off', 'decorchi-core' ) . '</option><option value="amount"' . selected( $r['type'], 'amount', false ) . '>' . esc_html__( 'Amount off', 'decorchi-core' ) . '</option><option value="fixed"' . selected( $r['type'], 'fixed', false ) . '>' . esc_html__( 'Fixed unit price (product rules)', 'decorchi-core' ) . '</option></select> <input type="text" class="small-text" name="rule[value]" value="' . esc_attr( $r['value'] ) . '"></td></tr>';
		echo '<tr><th>' . esc_html__( 'Minimum cart total (cart rules)', 'decorchi-core' ) . '</th><td><input type="text" class="small-text" name="rule[min_cart]" value="' . esc_attr( $r['min_cart'] ) . '"></td></tr>';
		echo '<tr><th>' . esc_html__( 'Schedule', 'decorchi-core' ) . '</th><td><input type="date" name="rule[start]" value="' . esc_attr( $r['start'] ) . '"> &rarr; <input type="date" name="rule[end]" value="' . esc_attr( $r['end'] ) . '"></td></tr>';
		echo '<tr><th>' . esc_html__( 'Priority', 'decorchi-core' ) . '</th><td><input type="text" class="small-text" name="rule[priority]" value="' . esc_attr( $r['priority'] ) . '"> <span class="description">' . esc_html__( 'Lower runs first.', 'decorchi-core' ) . '</span></td></tr></tbody></table>';

		echo '<h3>' . esc_html__( '2. Who', 'decorchi-core' ) . '</h3><label><input type="checkbox" name="rule[audience][everyone]" value="1"' . checked( $a['everyone'], true, false ) . '> <b>' . esc_html__( 'Everyone (including guests)', 'decorchi-core' ) . '</b></label><div class="dcc-cols"><div><h4>' . esc_html__( 'Roles', 'decorchi-core' ) . '</h4>';
		foreach ( array( 'dc_partner' => __( 'Partners', 'decorchi-core' ), 'customer' => __( 'Customers', 'decorchi-core' ) ) as $k => $l ) {
			echo '<label style="display:block"><input type="checkbox" name="rule[audience][roles][]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $a['roles'], true ), true, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		echo '<h4>' . esc_html__( 'Groups', 'decorchi-core' ) . '</h4>';
		Helpers::post_checklist( 'dc_group', 'rule[audience][groups]', $a['groups'] );
		echo '</div><div><h4>' . esc_html__( 'Companies', 'decorchi-core' ) . '</h4>';
		Helpers::post_checklist( 'dc_company', 'rule[audience][companies]', $a['companies'] );
		echo '<h4>' . esc_html__( 'Specific users (personal discount)', 'decorchi-core' ) . '</h4>';
		Helpers::customer_select( 'rule[audience][users]', $a['users'], true );
		echo '</div></div>';

		echo '<h3>' . esc_html__( '3. Which products (product rules)', 'decorchi-core' ) . '</h3><label><input type="checkbox" name="rule[target][all]" value="1"' . checked( $t['all'], true, false ) . '> <b>' . esc_html__( 'All products', 'decorchi-core' ) . '</b></label><div class="dcc-cols"><div><h4>' . esc_html__( 'Categories', 'decorchi-core' ) . '</h4>';
		Helpers::term_checklist( 'product_cat', 'rule[target][categories]', $t['categories'] );
		echo '<h4>' . esc_html__( 'Exclude categories', 'decorchi-core' ) . '</h4>';
		Helpers::term_checklist( 'product_cat', 'rule[target][exclude_categories]', $t['exclude_categories'] );
		echo '</div><div><h4>' . esc_html__( 'Tags', 'decorchi-core' ) . '</h4>';
		Helpers::term_checklist( 'product_tag', 'rule[target][tags]', $t['tags'] );
		echo '<h4>' . esc_html__( 'Specific products', 'decorchi-core' ) . '</h4>';
		Helpers::product_select( 'rule[target][products]', $t['products'] );
		echo '<h4>' . esc_html__( 'Exclude products', 'decorchi-core' ) . '</h4>';
		Helpers::product_select( 'rule[target][exclude_products]', $t['exclude_products'] );
		echo '</div></div>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dccore_rule_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_rule_nonce'] ) ), 'dccore_rule' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['rule'] ) && is_array( $_POST['rule'] ) ? wp_unslash( $_POST['rule'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta( $post_id, self::META, wp_slash( wp_json_encode( self::sanitize( $raw ), JSON_UNESCAPED_UNICODE ) ) );
		self::bump();
	}
}
