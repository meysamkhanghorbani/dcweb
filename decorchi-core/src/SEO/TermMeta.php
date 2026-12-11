<?php
namespace Decorchi\Core\SEO;

defined( 'ABSPATH' ) || exit;

/**
 * SEO fields for product archive taxonomies.
 *
 * Applies to:
 * - product_cat
 * - dc_purpose
 * - dc_occasion
 *
 * These fields turn archive pages into real landing pages:
 * intro, long body, FAQ, CTA and related internal links.
 */
class TermMeta {

	const META_INTRO       = '_dc_seo_intro';
	const META_BODY        = '_dc_seo_body';
	const META_FAQ         = '_dc_seo_faq';
	const META_CTA_LABEL   = '_dc_seo_cta_label';
	const META_CTA_URL     = '_dc_seo_cta_url';
	const META_RELATED     = '_dc_seo_related_terms';
	const META_INDEX       = '_dc_seo_index';

	/**
	 * Taxonomies supported by this SEO layer.
	 *
	 * @return array
	 */
	public static function taxonomies() {
		return array(
			'product_cat',
			'dc_purpose',
			'dc_occasion',
		);
	}

	/**
	 * Register admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		foreach ( self::taxonomies() as $tax ) {
			add_action( $tax . '_add_form_fields', array( __CLASS__, 'add_fields' ) );
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'edit_fields' ), 20, 2 );
			add_action( 'created_' . $tax, array( __CLASS__, 'save_fields' ) );
			add_action( 'edited_' . $tax, array( __CLASS__, 'save_fields' ) );

			add_filter( 'manage_edit-' . $tax . '_columns', array( __CLASS__, 'columns' ) );
			add_filter( 'manage_' . $tax . '_custom_column', array( __CLASS__, 'column' ), 10, 3 );
		}
	}

	/**
	 * Add-form fields.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return void
	 */
	public static function add_fields( $taxonomy ) {
		wp_nonce_field( 'dc_seo_term_meta', 'dc_seo_term_nonce' );
		?>
		<div class="form-field">
			<label for="dc_seo_intro"><?php esc_html_e( 'SEO intro text', 'decorchi-core' ); ?></label>
			<textarea name="dc_seo_intro" id="dc_seo_intro" rows="3"></textarea>
			<p><?php esc_html_e( 'Short text shown above the product grid. Keep it useful and concise.', 'decorchi-core' ); ?></p>
		</div>

		<div class="form-field">
			<label for="dc_seo_body"><?php esc_html_e( 'SEO body text', 'decorchi-core' ); ?></label>
			<textarea name="dc_seo_body" id="dc_seo_body" rows="6"></textarea>
			<p><?php esc_html_e( 'Longer guide shown below the product grid.', 'decorchi-core' ); ?></p>
		</div>

		<div class="form-field">
			<label for="dc_seo_faq"><?php esc_html_e( 'FAQ', 'decorchi-core' ); ?></label>
			<textarea name="dc_seo_faq" id="dc_seo_faq" rows="6" placeholder="<?php echo esc_attr( "سؤال اول؟\nپاسخ اول\n\nسؤال دوم؟\nپاسخ دوم" ); ?>"></textarea>
			<p><?php esc_html_e( 'Write each question and answer as two lines. Separate pairs with one empty line.', 'decorchi-core' ); ?></p>
		</div>

		<div class="form-field">
			<label for="dc_seo_cta_label"><?php esc_html_e( 'CTA label', 'decorchi-core' ); ?></label>
			<input type="text" name="dc_seo_cta_label" id="dc_seo_cta_label" value="">
		</div>

		<div class="form-field">
			<label for="dc_seo_cta_url"><?php esc_html_e( 'CTA URL', 'decorchi-core' ); ?></label>
			<input type="text" name="dc_seo_cta_url" id="dc_seo_cta_url" value="">
		</div>

		<div class="form-field">
			<label for="dc_seo_related_terms"><?php esc_html_e( 'Related term IDs', 'decorchi-core' ); ?></label>
			<input type="text" name="dc_seo_related_terms" id="dc_seo_related_terms" value="" placeholder="12, 18, 24">
			<p><?php esc_html_e( 'Comma-separated term IDs for internal links.', 'decorchi-core' ); ?></p>
		</div>

		<div class="form-field">
			<label for="dc_seo_index"><?php esc_html_e( 'Indexing', 'decorchi-core' ); ?></label>
			<select name="dc_seo_index" id="dc_seo_index">
				<option value="index"><?php esc_html_e( 'Index this archive', 'decorchi-core' ); ?></option>
				<option value="noindex"><?php esc_html_e( 'Noindex this archive', 'decorchi-core' ); ?></option>
			</select>
		</div>
		<?php
	}

	/**
	 * Edit-form fields.
	 *
	 * @param \WP_Term $term     Term object.
	 * @param string   $taxonomy Taxonomy.
	 * @return void
	 */
	public static function edit_fields( $term, $taxonomy ) {
		unset( $taxonomy );

		$intro     = get_term_meta( $term->term_id, self::META_INTRO, true );
		$body      = get_term_meta( $term->term_id, self::META_BODY, true );
		$faq       = get_term_meta( $term->term_id, self::META_FAQ, true );
		$cta_label = get_term_meta( $term->term_id, self::META_CTA_LABEL, true );
		$cta_url   = get_term_meta( $term->term_id, self::META_CTA_URL, true );
		$related   = get_term_meta( $term->term_id, self::META_RELATED, true );
		$index     = get_term_meta( $term->term_id, self::META_INDEX, true );
		$index     = $index ? $index : 'index';

		wp_nonce_field( 'dc_seo_term_meta', 'dc_seo_term_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="dc_seo_intro"><?php esc_html_e( 'SEO intro text', 'decorchi-core' ); ?></label></th>
			<td>
				<textarea name="dc_seo_intro" id="dc_seo_intro" rows="3" class="large-text"><?php echo esc_textarea( $intro ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Shown above the product grid.', 'decorchi-core' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_body"><?php esc_html_e( 'SEO body text', 'decorchi-core' ); ?></label></th>
			<td>
				<textarea name="dc_seo_body" id="dc_seo_body" rows="7" class="large-text"><?php echo esc_textarea( $body ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Shown below the product grid as helpful buying guidance.', 'decorchi-core' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_faq"><?php esc_html_e( 'FAQ', 'decorchi-core' ); ?></label></th>
			<td>
				<textarea name="dc_seo_faq" id="dc_seo_faq" rows="8" class="large-text" placeholder="<?php echo esc_attr( "سؤال اول؟\nپاسخ اول\n\nسؤال دوم؟\nپاسخ دوم" ); ?>"><?php echo esc_textarea( $faq ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Each pair: question line, answer line. Separate pairs with one empty line.', 'decorchi-core' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_cta_label"><?php esc_html_e( 'CTA label', 'decorchi-core' ); ?></label></th>
			<td><input type="text" name="dc_seo_cta_label" id="dc_seo_cta_label" value="<?php echo esc_attr( $cta_label ); ?>" class="regular-text"></td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_cta_url"><?php esc_html_e( 'CTA URL', 'decorchi-core' ); ?></label></th>
			<td><input type="text" name="dc_seo_cta_url" id="dc_seo_cta_url" value="<?php echo esc_attr( $cta_url ); ?>" class="regular-text ltr"></td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_related_terms"><?php esc_html_e( 'Related term IDs', 'decorchi-core' ); ?></label></th>
			<td>
				<input type="text" name="dc_seo_related_terms" id="dc_seo_related_terms" value="<?php echo esc_attr( $related ); ?>" class="regular-text ltr" placeholder="12, 18, 24">
				<p class="description"><?php esc_html_e( 'Comma-separated term IDs. Used for internal links.', 'decorchi-core' ); ?></p>
			</td>
		</tr>

		<tr class="form-field">
			<th scope="row"><label for="dc_seo_index"><?php esc_html_e( 'Indexing', 'decorchi-core' ); ?></label></th>
			<td>
				<select name="dc_seo_index" id="dc_seo_index">
					<option value="index" <?php selected( $index, 'index' ); ?>><?php esc_html_e( 'Index this archive', 'decorchi-core' ); ?></option>
					<option value="noindex" <?php selected( $index, 'noindex' ); ?>><?php esc_html_e( 'Noindex this archive', 'decorchi-core' ); ?></option>
				</select>
				<p class="description"><?php esc_html_e( 'Use noindex for weak, temporary or duplicate archives.', 'decorchi-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save fields.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function save_fields( $term_id ) {
		if (
			! isset( $_POST['dc_seo_term_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dc_seo_term_nonce'] ) ), 'dc_seo_term_meta' ) ||
			! current_user_can( 'manage_product_terms' )
		) {
			return;
		}

		$intro     = isset( $_POST['dc_seo_intro'] ) ? wp_kses_post( wp_unslash( $_POST['dc_seo_intro'] ) ) : '';
		$body      = isset( $_POST['dc_seo_body'] ) ? wp_kses_post( wp_unslash( $_POST['dc_seo_body'] ) ) : '';
		$faq       = isset( $_POST['dc_seo_faq'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dc_seo_faq'] ) ) : '';
		$cta_label = isset( $_POST['dc_seo_cta_label'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_seo_cta_label'] ) ) : '';
		$cta_url   = isset( $_POST['dc_seo_cta_url'] ) ? esc_url_raw( wp_unslash( $_POST['dc_seo_cta_url'] ) ) : '';
		$related   = isset( $_POST['dc_seo_related_terms'] ) ? self::clean_related( wp_unslash( $_POST['dc_seo_related_terms'] ) ) : '';
		$index     = isset( $_POST['dc_seo_index'] ) ? sanitize_key( wp_unslash( $_POST['dc_seo_index'] ) ) : 'index';

		self::update_or_delete( $term_id, self::META_INTRO, $intro );
		self::update_or_delete( $term_id, self::META_BODY, $body );
		self::update_or_delete( $term_id, self::META_FAQ, $faq );
		self::update_or_delete( $term_id, self::META_CTA_LABEL, $cta_label );
		self::update_or_delete( $term_id, self::META_CTA_URL, $cta_url );
		self::update_or_delete( $term_id, self::META_RELATED, $related );

		if ( 'noindex' === $index ) {
			update_term_meta( $term_id, self::META_INDEX, 'noindex' );
		} else {
			delete_term_meta( $term_id, self::META_INDEX );
		}
	}

	/**
	 * Update non-empty meta, delete empty.
	 *
	 * @param int    $term_id Term ID.
	 * @param string $key     Meta key.
	 * @param string $value   Value.
	 * @return void
	 */
	private static function update_or_delete( $term_id, $key, $value ) {
		if ( '' !== trim( (string) $value ) ) {
			update_term_meta( $term_id, $key, $value );
		} else {
			delete_term_meta( $term_id, $key );
		}
	}

	/**
	 * Clean comma-separated related term IDs.
	 *
	 * @param string $value Raw value.
	 * @return string
	 */
	private static function clean_related( $value ) {
		$ids = array_filter(
			array_map(
				'absint',
				preg_split( '/[\s,]+/', (string) $value )
			)
		);

		$ids = array_values( array_unique( $ids ) );

		return implode( ',', $ids );
	}

	/**
	 * Admin columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public static function columns( $columns ) {
		$columns['dc_seo'] = __( 'SEO', 'decorchi-core' );

		return $columns;
	}

	/**
	 * Admin column content.
	 *
	 * @param string $content Existing.
	 * @param string $column  Column key.
	 * @param int    $term_id Term ID.
	 * @return string
	 */
	public static function column( $content, $column, $term_id ) {
		if ( 'dc_seo' !== $column ) {
			return $content;
		}

		$intro = get_term_meta( $term_id, self::META_INTRO, true );
		$body  = get_term_meta( $term_id, self::META_BODY, true );
		$faq   = get_term_meta( $term_id, self::META_FAQ, true );
		$index = get_term_meta( $term_id, self::META_INDEX, true );

		$bits = array();

		$bits[] = $intro ? 'Intro' : 'No intro';
		$bits[] = $body ? 'Body' : 'No body';
		$bits[] = $faq ? 'FAQ' : 'No FAQ';

		if ( 'noindex' === $index ) {
			$bits[] = 'Noindex';
		}

		return esc_html( implode( ' · ', $bits ) );
	}

	/**
	 * Parse FAQ textarea into question/answer pairs.
	 *
	 * Format:
	 * Question
	 * Answer
	 *
	 * Question
	 * Answer
	 *
	 * @param string $raw Raw textarea.
	 * @return array
	 */
	public static function parse_faq( $raw ) {
		$raw = trim( (string) $raw );

		if ( '' === $raw ) {
			return array();
		}

		$blocks = preg_split( "/\n\s*\n/u", $raw );
		$items  = array();

		foreach ( $blocks as $block ) {
			$lines = array_values(
				array_filter(
					array_map( 'trim', preg_split( "/\r\n|\n|\r/u", $block ) )
				)
			);

			if ( count( $lines ) < 2 ) {
				continue;
			}

			$question = $lines[0];
			$answer   = implode( ' ', array_slice( $lines, 1 ) );

			if ( '' !== $question && '' !== $answer ) {
				$items[] = array(
					'question' => $question,
					'answer'   => $answer,
				);
			}
		}

		return $items;
	}
}