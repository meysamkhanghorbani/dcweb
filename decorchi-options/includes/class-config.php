<?php
/**
 * Option group storage, sanitizing and resolving which groups apply to a product.
 *
 * Config shape (JSON in post meta _dcopt_config):
 *  assign: products, categories, tags, exclude_products, exclude_categories (ID arrays)
 *  qty:    enabled, sell_mode (unit|carton|both), pack_size, moq, moq_unit (units|cartons), step,
 *          basis (units|cartons: what a tier "min" counts), tiers[ {min, type(fixed|percent_off|amount_off), value} ]
 *  fields: [ {id,type,label,label_en,help,required,price_type,price,fee_label,taxable,choices[],condition} ]
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Config {

	const CPT          = 'dcopt_group';
	const META         = '_dcopt_config';
	const PRICE_TYPES  = array( 'none', 'unit_flat', 'unit_percent', 'carton_flat', 'order_flat', 'order_percent' );
	const FIELD_TYPES  = array( 'select', 'radio', 'swatch', 'buttons', 'image', 'multi', 'checkbox', 'text', 'textarea', 'file', 'range', 'number' );
	const CHOICE_TYPES = array( 'select', 'radio', 'swatch', 'buttons', 'image', 'multi' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'bump_version' ) );
		add_action( 'trashed_post', array( __CLASS__, 'bump_version' ) );
		add_action( 'untrashed_post', array( __CLASS__, 'bump_version' ) );
	}

	public static function register_cpt() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array(
					'name'          => __( 'Option groups', 'decorchi-options' ),
					'singular_name' => __( 'Option group', 'decorchi-options' ),
					'add_new_item'  => __( 'Add option group', 'decorchi-options' ),
					'edit_item'     => __( 'Edit option group', 'decorchi-options' ),
					'menu_name'     => __( 'Decorchi Options', 'decorchi-options' ),
					'all_items'     => __( 'All option groups', 'decorchi-options' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_icon'       => 'dashicons-forms',
				'menu_position'   => 56,
				'supports'        => array( 'title', 'page-attributes' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function bump_version() {
		update_option( 'dcopt_ver', (int) get_option( 'dcopt_ver', 1 ) + 1, false );
	}

	public static function defaults() {
		return array(
			'assign' => array( 'products' => array(), 'categories' => array(), 'tags' => array(), 'exclude_products' => array(), 'exclude_categories' => array() ),
			'qty'    => array( 'enabled' => false, 'sell_mode' => 'unit', 'pack_size' => 1, 'moq' => 1, 'moq_unit' => 'units', 'step' => 1, 'basis' => 'units', 'tiers' => array() ),
			'fields' => array(),
		);
	}

	/** Persian and Arabic digits to latin. */
	public static function digits( $s ) {
		return strtr(
			(string) $s,
			array(
				'۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
				'٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
				'٫' => '.', '٬' => '', ',' => '',
			)
		);
	}

	public static function num( $v ) {
		return (float) preg_replace( '/[^0-9.\-]/', '', self::digits( $v ) );
	}

	private static function str( $v, $max = 120 ) {
		return mb_substr( sanitize_text_field( (string) $v ), 0, $max );
	}

	private static function g( $arr, $key, $default = '' ) {
		return isset( $arr[ $key ] ) ? $arr[ $key ] : $default;
	}

	private static function price_type( $v ) {
		return in_array( $v, self::PRICE_TYPES, true ) ? $v : 'none';
	}

	private static function uid( $v, $prefix ) {
		$id = sanitize_key( (string) $v );
		return $id ? substr( $id, 0, 24 ) : $prefix . strtolower( wp_generate_password( 6, false ) );
	}

	/** Validate and normalize raw config. Stored data is never trusted blindly. */
	public static function sanitize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$cfg = self::defaults();

		$a = isset( $raw['assign'] ) && is_array( $raw['assign'] ) ? $raw['assign'] : array();
		foreach ( array_keys( $cfg['assign'] ) as $k ) {
			$cfg['assign'][ $k ] = isset( $a[ $k ] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) $a[ $k ] ) ) ) ) : array();
		}

		$q                       = isset( $raw['qty'] ) && is_array( $raw['qty'] ) ? $raw['qty'] : array();
		$cfg['qty']['enabled']   = ! empty( $q['enabled'] );
		$cfg['qty']['sell_mode'] = in_array( self::g( $q, 'sell_mode' ), array( 'unit', 'carton', 'both' ), true ) ? $q['sell_mode'] : 'unit';
		$cfg['qty']['pack_size'] = max( 1, (int) self::num( self::g( $q, 'pack_size', 1 ) ) );
		$cfg['qty']['moq']       = max( 1, (int) self::num( self::g( $q, 'moq', 1 ) ) );
		$cfg['qty']['moq_unit']  = 'cartons' === self::g( $q, 'moq_unit' ) ? 'cartons' : 'units';
		$cfg['qty']['step']      = max( 1, (int) self::num( self::g( $q, 'step', 1 ) ) );
		$cfg['qty']['basis']     = 'cartons' === self::g( $q, 'basis' ) ? 'cartons' : 'units';
		$tiers                   = array();
		foreach ( array_slice( isset( $q['tiers'] ) && is_array( $q['tiers'] ) ? $q['tiers'] : array(), 0, 20 ) as $t ) {
			if ( ! is_array( $t ) ) {
				continue;
			}
			$min = max( 1, (int) self::num( self::g( $t, 'min', 1 ) ) );
			$typ = in_array( self::g( $t, 'type' ), array( 'fixed', 'percent_off', 'amount_off' ), true ) ? $t['type'] : 'percent_off';
			$val = max( 0, self::num( self::g( $t, 'value', 0 ) ) );
			if ( 'percent_off' === $typ ) {
				$val = min( 100, $val );
			}
			$tiers[ $min ] = array( 'min' => $min, 'type' => $typ, 'value' => $val );
		}
		ksort( $tiers );
		$cfg['qty']['tiers'] = array_values( $tiers );

		$fields = array();
		foreach ( array_slice( isset( $raw['fields'] ) && is_array( $raw['fields'] ) ? $raw['fields'] : array(), 0, 30 ) as $f ) {
			if ( ! is_array( $f ) ) {
				continue;
			}
			$type  = in_array( self::g( $f, 'type' ), self::FIELD_TYPES, true ) ? $f['type'] : 'select';
			$field = array(
				'id'         => self::uid( self::g( $f, 'id' ), 'f' ),
				'type'       => $type,
				'label'      => self::str( self::g( $f, 'label' ) ),
				'label_en'   => self::str( self::g( $f, 'label_en' ) ),
				'help'       => self::str( self::g( $f, 'help' ), 240 ),
				'required'   => ! empty( $f['required'] ),
				'price_type' => self::price_type( self::g( $f, 'price_type', 'none' ) ),
				'price'      => max( 0, self::num( self::g( $f, 'price', 0 ) ) ),
				'fee_label'  => self::str( self::g( $f, 'fee_label' ) ),
				'taxable'    => ! isset( $f['taxable'] ) || ! empty( $f['taxable'] ),
				'choices'    => array(),
				'condition'  => null,
				'min'        => self::num( self::g( $f, 'min', 0 ) ),
				'max'        => self::num( self::g( $f, 'max', 100 ) ),
				'step'       => max( 0.0001, self::num( self::g( $f, 'step', 1 ) ) ),
				'unit'       => self::str( self::g( $f, 'unit' ), 20 ),
				'default_value' => self::num( self::g( $f, 'default_value', 0 ) ),
			);
			if ( in_array( $type, self::CHOICE_TYPES, true ) ) {
				foreach ( array_slice( isset( $f['choices'] ) && is_array( $f['choices'] ) ? $f['choices'] : array(), 0, 40 ) as $c ) {
					if ( ! is_array( $c ) ) {
						continue;
					}
					$field['choices'][] = array(
						'id'         => self::uid( self::g( $c, 'id' ), 'c' ),
						'label'      => self::str( self::g( $c, 'label' ) ),
						'label_en'   => self::str( self::g( $c, 'label_en' ) ),
						'price_type' => self::price_type( self::g( $c, 'price_type', 'none' ) ),
						'price'      => max( 0, self::num( self::g( $c, 'price', 0 ) ) ),
						'color'      => (string) sanitize_hex_color( self::g( $c, 'color' ) ),
						'image'      => absint( self::g( $c, 'image', 0 ) ),
						'default'    => ! empty( $c['default'] ),
					);
				}
				$field['price_type'] = 'none';
				$field['price']      = 0;
			}
			if ( ! empty( $f['condition'] ) && is_array( $f['condition'] ) && ! empty( $f['condition']['field'] ) ) {
				$field['condition'] = array(
					'field' => sanitize_key( $f['condition']['field'] ),
					'op'    => in_array( self::g( $f['condition'], 'op' ), array( 'eq', 'neq', 'filled' ), true ) ? $f['condition']['op'] : 'eq',
					'value' => self::str( self::g( $f['condition'], 'value' ) ),
				);
			}
			$fields[] = $field;
		}
		$cfg['fields'] = $fields;
		return $cfg;
	}

	public static function load( $post_id ) {
		$raw = get_post_meta( $post_id, self::META, true );
		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}
		return self::sanitize( $raw );
	}

	public static function save( $post_id, $cfg ) {
		update_post_meta( $post_id, self::META, wp_slash( wp_json_encode( self::sanitize( $cfg ), JSON_UNESCAPED_UNICODE ) ) );
		self::bump_version();
	}

	/**
	 * Groups that apply to a product (menu_order ASC). A group applies when the product, one of its
	 * categories (parents included) or one of its tags is selected and no exclusion matches.
	 */
	public static function groups_for_product( $product_id ) {
		$product_id = (int) $product_id;
		$product    = wc_get_product( $product_id );
		if ( $product && $product->is_type( 'variation' ) ) {
			$product_id = $product->get_parent_id();
		}
		$cats = array_map( 'intval', wc_get_product_cat_ids( $product_id ) );
		$tags = array_map( 'intval', (array) wp_get_post_terms( $product_id, 'product_tag', array( 'fields' => 'ids' ) ) );

		$posts  = get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 100, 'orderby' => 'menu_order title', 'order' => 'ASC', 'suppress_filters' => true ) );
		$groups = array();
		foreach ( $posts as $post ) {
			$cfg = self::load( $post->ID );
			$a   = $cfg['assign'];
			if ( in_array( $product_id, $a['exclude_products'], true ) || array_intersect( $cats, $a['exclude_categories'] ) ) {
				continue;
			}
			if ( in_array( $product_id, $a['products'], true ) || array_intersect( $cats, $a['categories'] ) || array_intersect( $tags, $a['tags'] ) ) {
				$groups[] = array( 'id' => $post->ID, 'cfg' => $cfg );
			}
		}
		return $groups;
	}

	/**
	 * Merged config for a product: first enabled qty block wins; fields are concatenated with unique keys (group_field).
	 */
	public static function merged_for_product( $product_id ) {
		$product_id = (int) $product_id;
		$product    = wc_get_product( $product_id );
		if ( $product && $product->is_type( 'variation' ) ) {
			$product_id = $product->get_parent_id();
		}
		$ck     = 'p' . $product_id . '_v' . (int) get_option( 'dcopt_ver', 1 );
		$cached = wp_cache_get( $ck, 'dcopt' );
		if ( false !== $cached ) {
			return $cached;
		}
		$d       = self::defaults();
		$merged  = array( 'qty' => $d['qty'], 'fields' => array(), 'groups' => array() );
		$qty_set = false;
		foreach ( self::groups_for_product( $product_id ) as $g ) {
			$merged['groups'][] = $g['id'];
			if ( ! $qty_set && $g['cfg']['qty']['enabled'] ) {
				$merged['qty'] = $g['cfg']['qty'];
				$qty_set       = true;
			}
			foreach ( $g['cfg']['fields'] as $f ) {
				$pfx      = $g['id'] . '_';
				$f['key'] = $pfx . $f['id'];
				if ( $f['condition'] ) {
					$f['condition']['key'] = $pfx . $f['condition']['field'];
				}
				$merged['fields'][] = $f;
			}
		}
		$merged = apply_filters( 'dcopt_merged_config', $merged, $product_id );
		wp_cache_set( $ck, $merged, 'dcopt', 300 );
		return $merged;
	}

	public static function has_config( $merged ) {
		return ! empty( $merged['fields'] ) || ! empty( $merged['qty']['enabled'] );
	}
}
