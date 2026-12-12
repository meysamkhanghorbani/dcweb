<?php
namespace Decorchi\Builder;

defined( 'ABSPATH' ) || exit;

/**
 * Product collections (taxonomy dc_collection): Best price, Best seller, New, Ready to ship, Limited.
 * Assign them on the product edit screen; show them anywhere with the Product Carousel widget.
 * Each collection can show a badge on product cards.
 */
class Collections {

	const TAX = 'dc_collection';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'seed' ), 20 );
		add_action( self::TAX . '_add_form_fields', array( __CLASS__, 'add_fields' ) );
		add_action( self::TAX . '_edit_form_fields', array( __CLASS__, 'edit_fields' ) );
		add_action( 'created_' . self::TAX, array( __CLASS__, 'save' ) );
		add_action( 'edited_' . self::TAX, array( __CLASS__, 'save' ) );
		add_action( 'decorchi_product_card_badges', array( __CLASS__, 'badges' ) );
	}

	public static function register() {
		register_taxonomy(
			self::TAX,
			'product',
			array(
				'labels'            => array( 'name' => __( 'Collections', 'decorchi-builder' ), 'singular_name' => __( 'Collection', 'decorchi-builder' ), 'add_new_item' => __( 'Add collection', 'decorchi-builder' ), 'edit_item' => __( 'Edit collection', 'decorchi-builder' ), 'menu_name' => __( 'Collections', 'decorchi-builder' ) ),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'hierarchical'      => false,
				'rewrite'           => false,
			)
		);
	}

	public static function defaults() {
		return array(
			'best-price' => array( __( 'Best price', 'decorchi-builder' ), 'neon' ),
			'bestseller' => array( __( 'Best seller', 'decorchi-builder' ), 'ink' ),
			'new'        => array( __( 'New', 'decorchi-builder' ), 'aqua' ),
			'ready'      => array( __( 'Ready to ship', 'decorchi-builder' ), 'neon' ),
			'limited'    => array( __( 'Limited', 'decorchi-builder' ), 'sale' ),
		);
	}

	public static function seed() {
		if ( get_option( 'dcb_seeded' ) || ! taxonomy_exists( self::TAX ) ) {
			return;
		}
		foreach ( self::defaults() as $slug => $d ) {
			if ( ! term_exists( $slug, self::TAX ) ) {
				$t = wp_insert_term( $d[0], self::TAX, array( 'slug' => $slug ) );
				if ( ! is_wp_error( $t ) ) {
					update_term_meta( $t['term_id'], '_dcb_badge', $d[0] );
					update_term_meta( $t['term_id'], '_dcb_color', $d[1] );
					update_term_meta( $t['term_id'], '_dcb_show', 'best-price' === $slug || 'ready' === $slug || 'new' === $slug ? 1 : 0 );
				}
			}
		}
		update_option( 'dcb_seeded', 1, false );
	}

	public static function colors() {
		return array( 'neon' => __( 'Neon', 'decorchi-builder' ), 'ink' => __( 'Ink', 'decorchi-builder' ), 'aqua' => __( 'Mint', 'decorchi-builder' ), 'sale' => __( 'Alert', 'decorchi-builder' ) );
	}

	private static function fields( $badge, $color, $show ) {
		return array(
			array( __( 'Badge text', 'decorchi-builder' ), '<input type="text" name="dcb_badge" value="' . esc_attr( $badge ) . '">' ),
			array( __( 'Badge color', 'decorchi-builder' ), self::select( $color ) ),
			array( __( 'Show badge on product cards', 'decorchi-builder' ), '<label><input type="checkbox" name="dcb_show" value="1"' . checked( $show, 1, false ) . '> ' . esc_html__( 'Yes', 'decorchi-builder' ) . '</label>' ),
		);
	}

	private static function select( $color ) {
		$o = '<select name="dcb_color">';
		foreach ( self::colors() as $k => $l ) {
			$o .= '<option value="' . esc_attr( $k ) . '"' . selected( $color, $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		return $o . '</select>';
	}

	public static function add_fields() {
		wp_nonce_field( 'dcb_collection', 'dcb_collection_nonce' );
		foreach ( self::fields( '', 'neon', 0 ) as $f ) {
			echo '<div class="form-field"><label>' . esc_html( $f[0] ) . '</label>' . $f[1] . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built above with escaping.
		}
	}

	public static function edit_fields( $term ) {
		wp_nonce_field( 'dcb_collection', 'dcb_collection_nonce' );
		foreach ( self::fields( get_term_meta( $term->term_id, '_dcb_badge', true ), get_term_meta( $term->term_id, '_dcb_color', true ), (int) get_term_meta( $term->term_id, '_dcb_show', true ) ) as $f ) {
			echo '<tr class="form-field"><th>' . esc_html( $f[0] ) . '</th><td>' . $f[1] . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public static function save( $term_id ) {
		if ( ! isset( $_POST['dcb_collection_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcb_collection_nonce'] ) ), 'dcb_collection' ) || ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		$c = isset( $_POST['dcb_color'] ) ? sanitize_key( wp_unslash( $_POST['dcb_color'] ) ) : 'neon';
		update_term_meta( $term_id, '_dcb_badge', isset( $_POST['dcb_badge'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['dcb_badge'] ) ), 0, 30 ) : '' );
		update_term_meta( $term_id, '_dcb_color', isset( self::colors()[ $c ] ) ? $c : 'neon' );
		update_term_meta( $term_id, '_dcb_show', isset( $_POST['dcb_show'] ) ? 1 : 0 );
	}

	/** Badge(s) on product cards (theme hook). At most two. */
	public static function badges( $product ) {
		if ( ! $product ) {
			return;
		}
		$terms = get_the_terms( $product->get_id(), self::TAX );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return;
		}
		$n = 0;
		foreach ( $terms as $t ) {
			if ( $n >= 2 || ! get_term_meta( $t->term_id, '_dcb_show', true ) ) {
				continue;
			}
			$label = get_term_meta( $t->term_id, '_dcb_badge', true );
			$color = get_term_meta( $t->term_id, '_dcb_color', true );
			if ( $label ) {
				echo '<span class="dc-badge dcb-badge dcb-badge--' . esc_attr( $color ? $color : 'neon' ) . '">' . esc_html( $label ) . '</span>';
				++$n;
			}
		}
	}

	/** Options for widget selects: slug => name. */
	public static function options() {
		$out   = array();
		$terms = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => false ) );
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $t ) {
				$out[ $t->slug ] = $t->name;
			}
		}
		return $out;
	}
}
