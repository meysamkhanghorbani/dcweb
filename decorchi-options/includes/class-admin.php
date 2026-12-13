<?php
/**
 * Admin: option group editor (assignment, quantity and tiers, fields builder).
 *
 * @package DecorchiOptions
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Options_Admin {

	public static function init() {
		add_action( 'add_meta_boxes_' . Decorchi_Options_Config::CPT, array( __CLASS__, 'metaboxes' ) );
		add_action( 'save_post_' . Decorchi_Options_Config::CPT, array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . Decorchi_Options_Config::CPT . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . Decorchi_Options_Config::CPT . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	private static function is_screen() {
		$s = get_current_screen();
		return $s && Decorchi_Options_Config::CPT === $s->post_type;
	}

	public static function assets() {
		if ( ! self::is_screen() ) {
			return;
		}
		wp_enqueue_style( 'dcopt-admin', DCOPT_URL . 'assets/admin.css', array(), DCOPT_VERSION );
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_media();
		wp_enqueue_style( 'woocommerce_admin_styles' );
		wp_enqueue_script( 'dcopt-admin', DCOPT_URL . 'assets/admin.js', array( 'jquery' ), DCOPT_VERSION, true );
		wp_localize_script(
			'dcopt-admin',
			'dcoptAdmin',
			array(
				'i18n'       => array(
					'addField' => __( 'Add field', 'decorchi-options' ), 'addChoice' => __( 'Add choice', 'decorchi-options' ), 'addTier' => __( 'Add tier', 'decorchi-options' ),
					'remove' => __( 'Remove', 'decorchi-options' ), 'up' => __( 'Up', 'decorchi-options' ), 'down' => __( 'Down', 'decorchi-options' ),
					'type' => __( 'Type', 'decorchi-options' ), 'label' => __( 'Label', 'decorchi-options' ), 'labelEn' => __( 'English label', 'decorchi-options' ),
					'help' => __( 'Help text', 'decorchi-options' ), 'required' => __( 'Required', 'decorchi-options' ), 'priceType' => __( 'Price type', 'decorchi-options' ),
					'price' => __( 'Price', 'decorchi-options' ), 'feeLabel' => __( 'Fee name in cart (optional)', 'decorchi-options' ), 'taxable' => __( 'Taxable', 'decorchi-options' ),
					'choices' => __( 'Choices', 'decorchi-options' ), 'color' => __( 'Color', 'decorchi-options' ), 'default' => __( 'Default', 'decorchi-options' ),
					'condition' => __( 'Show only if', 'decorchi-options' ), 'always' => __( 'Always show', 'decorchi-options' ), 'is' => __( 'is', 'decorchi-options' ),
					'isNot' => __( 'is not', 'decorchi-options' ), 'filled' => __( 'is filled', 'decorchi-options' ),
					'min' => __( 'From (quantity)', 'decorchi-options' ), 'tierType' => __( 'Price rule', 'decorchi-options' ), 'value' => __( 'Value', 'decorchi-options' ),
					'image' => __( 'Image ID', 'decorchi-options' ), 'pick' => __( 'Choose image', 'decorchi-options' ), 'minV' => __( 'Minimum', 'decorchi-options' ), 'maxV' => __( 'Maximum', 'decorchi-options' ), 'stepV' => __( 'Step', 'decorchi-options' ), 'unitV' => __( 'Unit label (e.g. cm)', 'decorchi-options' ), 'defV' => __( 'Default value', 'decorchi-options' ),
				),
				'fieldTypes' => array(
					'select' => __( 'Dropdown', 'decorchi-options' ), 'radio' => __( 'Radio buttons', 'decorchi-options' ), 'swatch' => __( 'Color swatches', 'decorchi-options' ),
					'multi' => __( 'Checkbox list', 'decorchi-options' ), 'checkbox' => __( 'Single checkbox (add-on)', 'decorchi-options' ), 'text' => __( 'Text', 'decorchi-options' ),
					'textarea' => __( 'Text area', 'decorchi-options' ), 'file' => __( 'File upload (logo)', 'decorchi-options' ),
					'buttons' => __( 'Button group', 'decorchi-options' ), 'image' => __( 'Image choice', 'decorchi-options' ), 'range' => __( 'Slider (knob)', 'decorchi-options' ), 'number' => __( 'Number input', 'decorchi-options' ),
				),
				'priceTypes' => array(
					'none' => __( 'No price', 'decorchi-options' ), 'unit_flat' => __( 'Add per unit', 'decorchi-options' ), 'unit_percent' => __( 'Add % per unit', 'decorchi-options' ),
					'carton_flat' => __( 'Add per carton', 'decorchi-options' ), 'order_flat' => __( 'One-time fee', 'decorchi-options' ), 'order_percent' => __( '% of order (fee)', 'decorchi-options' ),
				),
				'tierTypes'  => array(
					'percent_off' => __( 'Percent off', 'decorchi-options' ), 'amount_off' => __( 'Amount off per unit', 'decorchi-options' ), 'fixed' => __( 'Fixed unit price', 'decorchi-options' ),
				),
			)
		);
	}

	public static function metaboxes() {
		add_meta_box( 'dcopt_assign', __( '1. Apply to', 'decorchi-options' ), array( __CLASS__, 'box_assign' ), null, 'normal', 'high' );
		add_meta_box( 'dcopt_qty', __( '2. Quantity, cartons and tiered pricing', 'decorchi-options' ), array( __CLASS__, 'box_qty' ), null, 'normal', 'default' );
		add_meta_box( 'dcopt_fields', __( '3. Fields and extra fees', 'decorchi-options' ), array( __CLASS__, 'box_fields' ), null, 'normal', 'default' );
	}

	private static function term_checklist( $taxonomy, $name, $selected ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p>' . esc_html__( 'None yet.', 'decorchi-options' ) . '</p>';
			return;
		}
		echo '<div class="dcopt-terms">';
		foreach ( $terms as $t ) {
			printf( '<label><input type="checkbox" name="%1$s[]" value="%2$d"%3$s> %4$s</label>', esc_attr( $name ), (int) $t->term_id, checked( in_array( (int) $t->term_id, $selected, true ), true, false ), esc_html( $t->name ) );
		}
		echo '</div>';
	}

	private static function product_select( $name, $ids ) {
		echo '<select class="wc-product-search" multiple="multiple" style="width:100%" name="' . esc_attr( $name ) . '[]" data-placeholder="' . esc_attr__( 'Search products...', 'decorchi-options' ) . '" data-action="woocommerce_json_search_products_and_variations">';
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				echo '<option value="' . esc_attr( $id ) . '" selected="selected">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</option>';
			}
		}
		echo '</select>';
	}

	public static function box_assign( $post ) {
		wp_nonce_field( 'dcopt_save', 'dcopt_nonce' );
		$cfg = Decorchi_Options_Config::load( $post->ID );
		$a   = $cfg['assign'];
		echo '<p class="description">' . esc_html__( 'The group applies to a product if it is in a selected category (sub-categories included), has a selected tag, or is picked below.', 'decorchi-options' ) . '</p>';
		echo '<div class="dcopt-cols"><div><h4>' . esc_html__( 'Categories', 'decorchi-options' ) . '</h4>';
		self::term_checklist( 'product_cat', 'dcopt_assign_categories', $a['categories'] );
		echo '</div><div><h4>' . esc_html__( 'Tags', 'decorchi-options' ) . '</h4>';
		self::term_checklist( 'product_tag', 'dcopt_assign_tags', $a['tags'] );
		echo '</div></div><h4>' . esc_html__( 'Specific products', 'decorchi-options' ) . '</h4>';
		self::product_select( 'dcopt_assign_products', $a['products'] );
		echo '<h4>' . esc_html__( 'Exclude products', 'decorchi-options' ) . '</h4>';
		self::product_select( 'dcopt_assign_exclude_products', $a['exclude_products'] );
		echo '<h4>' . esc_html__( 'Exclude categories', 'decorchi-options' ) . '</h4>';
		self::term_checklist( 'product_cat', 'dcopt_assign_exclude_categories', $a['exclude_categories'] );
		echo '<p class="description">' . esc_html__( 'Order: lower "Order" value runs first. If several groups apply, their fields are combined and the first group with quantity rules enabled wins.', 'decorchi-options' ) . '</p>';
	}

	public static function box_qty( $post ) {
		$q = Decorchi_Options_Config::load( $post->ID )['qty'];
		echo '<label><input type="checkbox" name="dcopt_qty[enabled]" value="1"' . checked( $q['enabled'], true, false ) . '> <b>' . esc_html__( 'Enable quantity rules for this group', 'decorchi-options' ) . '</b></label>';
		echo '<table class="form-table dcopt-qty-table"><tbody>';
		echo '<tr><th>' . esc_html__( 'Sell by', 'decorchi-options' ) . '</th><td><select name="dcopt_qty[sell_mode]">';
		foreach ( array( 'unit' => __( 'Units only', 'decorchi-options' ), 'carton' => __( 'Cartons only', 'decorchi-options' ), 'both' => __( 'Units or cartons (buyer chooses)', 'decorchi-options' ) ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $q['sell_mode'], $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Units per carton', 'decorchi-options' ) . '</th><td><input type="text" name="dcopt_qty[pack_size]" value="' . esc_attr( $q['pack_size'] ) . '" class="small-text"></td></tr>';
		echo '<tr><th>' . esc_html__( 'Minimum order', 'decorchi-options' ) . '</th><td><input type="text" name="dcopt_qty[moq]" value="' . esc_attr( $q['moq'] ) . '" class="small-text"> <select name="dcopt_qty[moq_unit]"><option value="units"' . selected( $q['moq_unit'], 'units', false ) . '>' . esc_html__( 'units', 'decorchi-options' ) . '</option><option value="cartons"' . selected( $q['moq_unit'], 'cartons', false ) . '>' . esc_html__( 'cartons', 'decorchi-options' ) . '</option></select></td></tr>';
		echo '<tr><th>' . esc_html__( 'Step', 'decorchi-options' ) . '</th><td><input type="text" name="dcopt_qty[step]" value="' . esc_attr( $q['step'] ) . '" class="small-text"> <span class="description">' . esc_html__( 'In cartons when selling by cartons only, otherwise in units.', 'decorchi-options' ) . '</span></td></tr>';
		echo '<tr><th>' . esc_html__( 'Tier "from" counts', 'decorchi-options' ) . '</th><td><label><input type="radio" name="dcopt_qty[basis]" value="units"' . checked( $q['basis'], 'units', false ) . '> ' . esc_html__( 'Total units', 'decorchi-options' ) . '</label> &nbsp; <label><input type="radio" name="dcopt_qty[basis]" value="cartons"' . checked( $q['basis'], 'cartons', false ) . '> ' . esc_html__( 'Whole cartons', 'decorchi-options' ) . '</label></td></tr>';
		echo '</tbody></table>';
		echo '<h4>' . esc_html__( 'Price tiers', 'decorchi-options' ) . '</h4><div id="dcopt-tiers"></div>';
		echo '<textarea id="dcopt-tiers-json" name="dcopt_tiers_json" hidden>' . esc_textarea( wp_json_encode( $q['tiers'] ) ) . '</textarea>';
	}

	public static function box_fields( $post ) {
		$cfg = Decorchi_Options_Config::load( $post->ID );
		echo '<p class="description">' . esc_html__( 'Add the fields buyers will see. Every priced choice or field can add a per-unit amount, a per-carton amount or a named one-time fee (for example "Logo setup").', 'decorchi-options' ) . '</p>';
		echo '<div id="dcopt-fields"></div>';
		echo '<textarea id="dcopt-fields-json" name="dcopt_fields_json" hidden>' . esc_textarea( wp_json_encode( $cfg['fields'], JSON_UNESCAPED_UNICODE ) ) . '</textarea>';
	}

	private static function ids( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save().
		return isset( $_POST[ $key ] ) ? array_map( 'absint', (array) wp_unslash( $_POST[ $key ] ) ) : array();
	}

	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['dcopt_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcopt_nonce'] ) ), 'dcopt_save' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$qty    = isset( $_POST['dcopt_qty'] ) && is_array( $_POST['dcopt_qty'] ) ? wp_unslash( $_POST['dcopt_qty'] ) : array();
		$tiers  = isset( $_POST['dcopt_tiers_json'] ) ? json_decode( wp_unslash( $_POST['dcopt_tiers_json'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Config::sanitize().
		$fields = isset( $_POST['dcopt_fields_json'] ) ? json_decode( wp_unslash( $_POST['dcopt_fields_json'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$qty['tiers'] = is_array( $tiers ) ? $tiers : array();
		Decorchi_Options_Config::save(
			$post_id,
			array(
				'assign' => array(
					'products'           => self::ids( 'dcopt_assign_products' ),
					'categories'         => self::ids( 'dcopt_assign_categories' ),
					'tags'               => self::ids( 'dcopt_assign_tags' ),
					'exclude_products'   => self::ids( 'dcopt_assign_exclude_products' ),
					'exclude_categories' => self::ids( 'dcopt_assign_exclude_categories' ),
				),
				'qty'    => $qty,
				'fields' => is_array( $fields ) ? $fields : array(),
			)
		);
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['dcopt_apply']  = __( 'Applies to', 'decorchi-options' );
				$new['dcopt_fields'] = __( 'Fields', 'decorchi-options' );
			}
		}
		return $new;
	}

	public static function column( $col, $post_id ) {
		$cfg = Decorchi_Options_Config::load( $post_id );
		if ( 'dcopt_apply' === $col ) {
			$names = array();
			foreach ( $cfg['assign']['categories'] as $id ) {
				$t = get_term( $id, 'product_cat' );
				if ( $t && ! is_wp_error( $t ) ) {
					$names[] = $t->name;
				}
			}
			foreach ( $cfg['assign']['tags'] as $id ) {
				$t = get_term( $id, 'product_tag' );
				if ( $t && ! is_wp_error( $t ) ) {
					$names[] = '#' . $t->name;
				}
			}
			if ( $cfg['assign']['products'] ) {
				/* translators: %d: number of products */
				$names[] = sprintf( _n( '%d product', '%d products', count( $cfg['assign']['products'] ), 'decorchi-options' ), count( $cfg['assign']['products'] ) );
			}
			echo esc_html( $names ? implode( '، ', $names ) : '—' );
		} elseif ( 'dcopt_fields' === $col ) {
			echo esc_html( count( $cfg['fields'] ) . ( $cfg['qty']['enabled'] ? ' + ' . __( 'qty rules', 'decorchi-options' ) : '' ) );
		}
	}
}
