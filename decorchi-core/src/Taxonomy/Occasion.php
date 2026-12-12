<?php
namespace Decorchi\Core\Taxonomy;

defined( 'ABSPATH' ) || exit;

/**
 * "Occasion" taxonomy for products, with an optional display window.
 *
 * Each occasion (Yalda, Nowruz, Mother's Day) can carry a start and end
 * date. Outside that window the occasion is considered out of season:
 * it is hidden from menus and homepage sources but its archive stays
 * online for SEO. Dates are stored as Y-m-d term meta.
 */
class Occasion {

	const TAX        = 'dc_occasion';
	const META_START = '_dc_occasion_start';
	const META_END   = '_dc_occasion_end';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 8 );

		add_action( self::TAX . '_add_form_fields', array( __CLASS__, 'add_fields' ) );
		add_action( self::TAX . '_edit_form_fields', array( __CLASS__, 'edit_fields' ), 10, 2 );
		add_action( 'created_' . self::TAX, array( __CLASS__, 'save_fields' ) );
		add_action( 'edited_' . self::TAX, array( __CLASS__, 'save_fields' ) );

		add_filter( 'manage_edit-' . self::TAX . '_columns', array( __CLASS__, 'columns' ) );
		add_filter( 'manage_' . self::TAX . '_custom_column', array( __CLASS__, 'column' ), 10, 3 );
	}

	/**
	 * Register the taxonomy.
	 *
	 * @return void
	 */
	public static function register() {
		register_taxonomy(
			self::TAX,
			array( 'product' ),
			array(
				'labels'            => array(
					'name'          => __( 'Occasions', 'decorchi-core' ),
					'singular_name' => __( 'Occasion', 'decorchi-core' ),
					'menu_name'     => __( 'Occasions', 'decorchi-core' ),
					'all_items'     => __( 'All occasions', 'decorchi-core' ),
					'edit_item'     => __( 'Edit occasion', 'decorchi-core' ),
					'add_new_item'  => __( 'Add occasion', 'decorchi-core' ),
				),
				'public'            => true,
				'hierarchical'      => false,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array(
					'slug'       => 'occasion',
					'with_front' => false,
				),
			)
		);
	}

	/**
	 * Validate a Y-m-d date string.
	 *
	 * @param string $value Raw value.
	 * @return string Clean Y-m-d or ''.
	 */
	private static function clean_date( $value ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return '';
		}

		$d = \DateTime::createFromFormat( 'Y-m-d', $value );

		return ( $d && $d->format( 'Y-m-d' ) === $value ) ? $value : '';
	}

	/**
	 * Add-form fields.
	 *
	 * @return void
	 */
	public static function add_fields() {
		wp_nonce_field( 'dc_occasion_meta', 'dc_occasion_nonce' );
		?>
		<div class="form-field">
			<label for="dc_occasion_start"><?php esc_html_e( 'Show from (optional)', 'decorchi-core' ); ?></label>
			<input type="date" name="dc_occasion_start" id="dc_occasion_start" value="">
			<p><?php esc_html_e( 'Leave both dates empty to always show this occasion.', 'decorchi-core' ); ?></p>
		</div>
		<div class="form-field">
			<label for="dc_occasion_end"><?php esc_html_e( 'Show until (optional)', 'decorchi-core' ); ?></label>
			<input type="date" name="dc_occasion_end" id="dc_occasion_end" value="">
		</div>
		<?php
	}

	/**
	 * Edit-form fields.
	 *
	 * @param \WP_Term $term Term.
	 * @return void
	 */
	public static function edit_fields( $term ) {
		$start = get_term_meta( $term->term_id, self::META_START, true );
		$end   = get_term_meta( $term->term_id, self::META_END, true );

		wp_nonce_field( 'dc_occasion_meta', 'dc_occasion_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="dc_occasion_start"><?php esc_html_e( 'Show from', 'decorchi-core' ); ?></label></th>
			<td><input type="date" name="dc_occasion_start" id="dc_occasion_start" value="<?php echo esc_attr( $start ); ?>"></td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="dc_occasion_end"><?php esc_html_e( 'Show until', 'decorchi-core' ); ?></label></th>
			<td>
				<input type="date" name="dc_occasion_end" id="dc_occasion_end" value="<?php echo esc_attr( $end ); ?>">
				<p class="description"><?php esc_html_e( 'Outside this window the occasion is hidden from menus and the homepage, but its page stays online.', 'decorchi-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the date fields.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function save_fields( $term_id ) {
		if (
			! isset( $_POST['dc_occasion_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dc_occasion_nonce'] ) ), 'dc_occasion_meta' ) ||
			! current_user_can( 'manage_product_terms' )
		) {
			return;
		}

		$start = isset( $_POST['dc_occasion_start'] ) ? self::clean_date( wp_unslash( $_POST['dc_occasion_start'] ) ) : '';
		$end   = isset( $_POST['dc_occasion_end'] ) ? self::clean_date( wp_unslash( $_POST['dc_occasion_end'] ) ) : '';

		// If both set and reversed, swap.
		if ( $start && $end && $start > $end ) {
			$tmp   = $start;
			$start = $end;
			$end   = $tmp;
		}

		if ( $start ) {
			update_term_meta( $term_id, self::META_START, $start );
		} else {
			delete_term_meta( $term_id, self::META_START );
		}

		if ( $end ) {
			update_term_meta( $term_id, self::META_END, $end );
		} else {
			delete_term_meta( $term_id, self::META_END );
		}
	}

	/**
	 * Whether an occasion is currently in season.
	 *
	 * @param int $term_id Term ID.
	 * @return bool
	 */
	public static function in_season( $term_id ) {
		$start = get_term_meta( $term_id, self::META_START, true );
		$end   = get_term_meta( $term_id, self::META_END, true );

		if ( ! $start && ! $end ) {
			return true;
		}

		$today = wp_date( 'Y-m-d' );

		if ( $start && $today < $start ) {
			return false;
		}

		if ( $end && $today > $end ) {
			return false;
		}

		return true;
	}

	/**
	 * Return the IDs of occasions currently in season.
	 *
	 * @return array
	 */
	public static function active_ids() {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return array();
		}

		$ids = array();

		foreach ( $terms as $term ) {
			if ( self::in_season( $term->term_id ) ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return $ids;
	}

	/**
	 * Admin column header.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$columns['dc_window'] = __( 'Season', 'decorchi-core' );

		return $columns;
	}

	/**
	 * Admin column content.
	 *
	 * @param string $content Existing content.
	 * @param string $column  Column key.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function column( $content, $column, $term_id ) {
		if ( 'dc_window' !== $column ) {
			return $content;
		}

		$start = get_term_meta( $term_id, self::META_START, true );
		$end   = get_term_meta( $term_id, self::META_END, true );

		if ( ! $start && ! $end ) {
			return esc_html__( 'Always', 'decorchi-core' );
		}

		$label = ( $start ? $start : '…' ) . ' → ' . ( $end ? $end : '…' );
		$state = self::in_season( $term_id )
			? '<span style="color:#0B6B47;font-weight:700"> ● ' . esc_html__( 'in season', 'decorchi-core' ) . '</span>'
			: '<span style="color:#999"> ○ ' . esc_html__( 'off season', 'decorchi-core' ) . '</span>';

		return esc_html( $label ) . $state;
	}
}