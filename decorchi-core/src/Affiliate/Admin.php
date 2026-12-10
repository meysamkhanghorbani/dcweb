<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Affiliate admin: settings screen (commission + attribution),
 * per-category rate field and per-product rate override.
 */
class Admin {

	const SLUG   = 'dc-affiliate';
	const ACTION = 'dc_affiliate_save';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 34 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );

		// Category rate.
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'term_add_field' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'term_edit_field' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'term_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'term_save' ) );

		// Product override.
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'product_field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'product_save' ) );
	}

	/**
	 * Add the settings page.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'decorchi',
			__( 'Affiliate program', 'decorchi-core' ),
			__( 'Affiliate', 'decorchi-core' ),
			'manage_woocommerce',
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Render the settings screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'decorchi-core' ) );
		}

		$config = Config::all();

		$tier_lines = array();

		foreach ( $config['tiers'] as $tier ) {
			$tier_lines[] = $tier['min'] . '|' . $tier['bonus'];
		}

		$ttl   = Cookie::ttl_days();
		$model = Cookie::model();
		$show  = (int) get_option( 'dccore_aff_show_code_field', 1 );

		$notice = isset( $_GET['dc_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['dc_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		echo '<div class="wrap"><h1>' . esc_html__( 'Affiliate program', 'decorchi-core' ) . '</h1>';

		if ( $notice ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '">';
		wp_nonce_field( self::ACTION );

		/* ---------- Commission settings ---------- */

		echo '<h2>' . esc_html__( 'Commission settings', 'decorchi-core' ) . '</h2>';
		echo '<table class="form-table"><tbody>';

		echo '<tr><th>' . esc_html__( 'Program', 'decorchi-core' ) . '</th><td><label><input type="checkbox" name="enabled" value="1"' . checked( ! empty( $config['enabled'] ), true, false ) . '> ' . esc_html__( 'Enable commission recording', 'decorchi-core' ) . '</label></td></tr>';

		echo '<tr><th><label for="dc-default-rate">' . esc_html__( 'Default base rate (%)', 'decorchi-core' ) . '</label></th><td>';
		echo '<input type="number" step="0.25" min="0" max="60" id="dc-default-rate" name="default_rate" value="' . esc_attr( $config['default_rate'] ) . '" class="small-text">';
		echo '<p class="description">' . esc_html__( 'Used when a product and its categories have no rate of their own.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th><label for="dc-max-rate">' . esc_html__( 'Maximum total rate (%)', 'decorchi-core' ) . '</label></th><td>';
		echo '<input type="number" step="0.25" min="1" max="60" id="dc-max-rate" name="max_rate" value="' . esc_attr( $config['max_rate'] ) . '" class="small-text">';
		echo '<p class="description">' . esc_html__( 'Safety cap. Base rate plus monthly bonus can never exceed this.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th><label for="dc-tiers">' . esc_html__( 'Monthly tier bonuses', 'decorchi-core' ) . '</label></th><td>';
		echo '<textarea id="dc-tiers" name="tiers" rows="5" class="large-text code" dir="ltr">' . esc_textarea( implode( "\n", $tier_lines ) ) . '</textarea>';
		echo '<p class="description">' . esc_html__( 'One tier per line: monthly sales volume | bonus percent. Example: 20000000|1', 'decorchi-core' ) . '<br>' . esc_html__( 'The bonus is applied at the end of the Jalali month to every order of that month.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th><label for="dc-hold">' . esc_html__( 'Hold period (days)', 'decorchi-core' ) . '</label></th><td>';
		echo '<input type="number" min="0" max="180" id="dc-hold" name="hold_days" value="' . esc_attr( $config['hold_days'] ) . '" class="small-text">';
		echo '<p class="description">' . esc_html__( 'Days after the order qualifies before the commission becomes withdrawable.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th><label for="dc-min">' . esc_html__( 'Minimum payout', 'decorchi-core' ) . '</label></th><td>';
		echo '<input type="number" min="0" step="1000" id="dc-min" name="min_payout" value="' . esc_attr( $config['min_payout'] ) . '" class="regular-text">';
		echo '<p class="description">' . esc_html__( 'Partners cannot request a payout below this amount.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th>' . esc_html__( 'Commission base', 'decorchi-core' ) . '</th><td>';
		echo '<label><input type="radio" name="base" value="net"' . checked( 'net', $config['base'], false ) . '> ' . esc_html__( 'Item total after discounts, excluding tax and shipping', 'decorchi-core' ) . '</label><br>';
		echo '<label><input type="radio" name="base" value="gross"' . checked( 'gross', $config['base'], false ) . '> ' . esc_html__( 'Item total including tax', 'decorchi-core' ) . '</label></td></tr>';

		echo '<tr><th>' . esc_html__( 'Qualifying statuses', 'decorchi-core' ) . '</th><td>';

		foreach ( array( 'processing', 'completed' ) as $status ) {
			echo '<label style="margin-inline-end:16px"><input type="checkbox" name="statuses[]" value="' . esc_attr( $status ) . '"' . checked( in_array( $status, (array) $config['statuses'], true ), true, false ) . '> ' . esc_html( wc_get_order_status_name( 'wc-' . $status ) ) . '</label>';
		}

		echo '<p class="description">' . esc_html__( 'Recording on "completed" only is safer. "Processing" pays earlier but raises refund risk.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th>' . esc_html__( 'Self purchase', 'decorchi-core' ) . '</th><td><label><input type="checkbox" name="allow_self" value="1"' . checked( ! empty( $config['allow_self'] ), true, false ) . '> ' . esc_html__( 'Allow a partner to earn commission on their own order', 'decorchi-core' ) . '</label></td></tr>';

		echo '</tbody></table>';

		/* ---------- Attribution settings ---------- */

		echo '<hr><h2>' . esc_html__( 'Attribution settings', 'decorchi-core' ) . '</h2>';
		echo '<table class="form-table"><tbody>';

		echo '<tr><th><label for="dc-aff-ttl">' . esc_html__( 'Cookie lifetime (days)', 'decorchi-core' ) . '</label></th><td>';
		echo '<input type="number" min="1" max="365" id="dc-aff-ttl" name="aff_cookie_days" value="' . esc_attr( $ttl ) . '" class="small-text">';
		echo '<p class="description">' . esc_html__( 'How long the referral is remembered after a click.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th>' . esc_html__( 'Attribution model', 'decorchi-core' ) . '</th><td>';
		echo '<label><input type="radio" name="aff_wins" value="last"' . checked( 'last', $model, false ) . '> ' . esc_html__( 'Last click wins', 'decorchi-core' ) . '</label><br>';
		echo '<label><input type="radio" name="aff_wins" value="first"' . checked( 'first', $model, false ) . '> ' . esc_html__( 'First click wins', 'decorchi-core' ) . '</label>';
		echo '<p class="description">' . esc_html__( 'Last click: the most recent referral link takes the commission. First click: only the first referral is credited. A code typed at checkout always wins.', 'decorchi-core' ) . '</p></td></tr>';

		echo '<tr><th>' . esc_html__( 'Referral code at checkout', 'decorchi-core' ) . '</th><td><label><input type="checkbox" name="aff_show_code" value="1"' . checked( $show, 1, false ) . '> ' . esc_html__( 'Show a referral code entry field at checkout', 'decorchi-core' ) . '</label></td></tr>';

		echo '</tbody></table>';

		echo '<p class="submit"><button class="button button-primary">' . esc_html__( 'Save settings', 'decorchi-core' ) . '</button></p>';
		echo '</form>';

		/* ---------- Help ---------- */

		echo '<hr><h2>' . esc_html__( 'How a commission is calculated', 'decorchi-core' ) . '</h2>';
		echo '<ol>';
		echo '<li>' . esc_html__( 'The base rate is taken from the product, then its category, then the default.', 'decorchi-core' ) . '</li>';
		echo '<li>' . esc_html__( 'The rate is applied to the amount actually paid for each item.', 'decorchi-core' ) . '</li>';
		echo '<li>' . esc_html__( 'At the end of the month the tier bonus is added to every order of that month.', 'decorchi-core' ) . '</li>';
		echo '<li>' . esc_html__( 'After the hold period the commission becomes withdrawable; refunds cancel it.', 'decorchi-core' ) . '</li>';
		echo '</ol>';

		echo '</div>';
	}

	/**
	 * Save the settings form.
	 *
	 * @return void
	 */
	public static function handle() {
		if (
			! current_user_can( 'manage_woocommerce' ) ||
			! isset( $_POST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::ACTION )
		) {
			wp_die( esc_html__( 'Security check failed.', 'decorchi-core' ) );
		}

		// Commission settings.
		$input = array(
			'enabled'      => isset( $_POST['enabled'] ) ? 1 : 0,
			'allow_self'   => isset( $_POST['allow_self'] ) ? 1 : 0,
			'default_rate' => isset( $_POST['default_rate'] ) ? sanitize_text_field( wp_unslash( $_POST['default_rate'] ) ) : 6,
			'max_rate'     => isset( $_POST['max_rate'] ) ? sanitize_text_field( wp_unslash( $_POST['max_rate'] ) ) : 25,
			'hold_days'    => isset( $_POST['hold_days'] ) ? sanitize_text_field( wp_unslash( $_POST['hold_days'] ) ) : 14,
			'min_payout'   => isset( $_POST['min_payout'] ) ? sanitize_text_field( wp_unslash( $_POST['min_payout'] ) ) : 0,
			'base'         => isset( $_POST['base'] ) ? sanitize_key( wp_unslash( $_POST['base'] ) ) : 'net',
			'statuses'     => isset( $_POST['statuses'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['statuses'] ) ) : array(),
			'tiers'        => isset( $_POST['tiers'] ) ? sanitize_textarea_field( wp_unslash( $_POST['tiers'] ) ) : '',
		);

		Config::save( $input );

		// Attribution settings.
		$days = isset( $_POST['aff_cookie_days'] ) ? absint( wp_unslash( $_POST['aff_cookie_days'] ) ) : 30;
		$wins = isset( $_POST['aff_wins'] ) ? sanitize_key( wp_unslash( $_POST['aff_wins'] ) ) : 'last';

		update_option( Cookie::OPTION_TTL, min( 365, max( 1, $days ) ), false );
		update_option( Cookie::OPTION_WIN, ( 'first' === $wins ) ? 'first' : 'last', false );
		update_option( 'dccore_aff_show_code_field', isset( $_POST['aff_show_code'] ) ? 1 : 0, false );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'      => self::SLUG,
					'dc_notice' => rawurlencode( __( 'Settings saved.', 'decorchi-core' ) ),
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Category rate field, add form.
	 *
	 * @return void
	 */
	public static function term_add_field() {
		wp_nonce_field( 'dc_rate_meta', 'dc_rate_nonce' );
		?>
		<div class="form-field">
			<label for="dc_commission_rate"><?php esc_html_e( 'Commission rate (%)', 'decorchi-core' ); ?></label>
			<input type="number" step="0.25" min="0" max="60" name="dc_commission_rate" id="dc_commission_rate" value="">
			<p><?php esc_html_e( 'Leave empty to inherit from the parent category or the default rate.', 'decorchi-core' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Category rate field, edit form.
	 *
	 * @param \WP_Term $term Term.
	 * @return void
	 */
	public static function term_edit_field( $term ) {
		$value = get_term_meta( $term->term_id, Rates::META, true );

		wp_nonce_field( 'dc_rate_meta', 'dc_rate_nonce' );
		?>
		<tr class="form-field">
			<th scope="row"><label for="dc_commission_rate"><?php esc_html_e( 'Commission rate (%)', 'decorchi-core' ); ?></label></th>
			<td>
				<input type="number" step="0.25" min="0" max="60" name="dc_commission_rate" id="dc_commission_rate" value="<?php echo esc_attr( $value ); ?>">
				<p class="description"><?php esc_html_e( 'Leave empty to inherit from the parent category or the default rate.', 'decorchi-core' ); ?></p>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save the category rate.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	public static function term_save( $term_id ) {
		if (
			! isset( $_POST['dc_rate_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dc_rate_nonce'] ) ), 'dc_rate_meta' ) ||
			! current_user_can( 'manage_product_terms' )
		) {
			return;
		}

		$raw = isset( $_POST['dc_commission_rate'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['dc_commission_rate'] ) ) ) : '';

		if ( '' === $raw ) {
			delete_term_meta( $term_id, Rates::META );

			return;
		}

		update_term_meta( $term_id, Rates::META, Config::clamp_rate( $raw ) );
	}

	/**
	 * Product level override field.
	 *
	 * @return void
	 */
	public static function product_field() {
		woocommerce_wp_text_input(
			array(
				'id'                => Rates::META,
				'label'             => __( 'Commission rate (%)', 'decorchi-core' ),
				'desc_tip'          => true,
				'description'       => __( 'Overrides the category rate for this product. Leave empty to inherit.', 'decorchi-core' ),
				'type'              => 'number',
				'custom_attributes' => array(
					'step' => '0.25',
					'min'  => '0',
					'max'  => '60',
				),
			)
		);
	}

	/**
	 * Save the product override. WooCommerce verifies the nonce
	 * before this hook runs.
	 *
	 * @param \WC_Product $product Product.
	 * @return void
	 */
	public static function product_save( $product ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw = isset( $_POST[ Rates::META ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ Rates::META ] ) ) ) : '';

		if ( '' === $raw ) {
			$product->delete_meta_data( Rates::META );

			return;
		}

		$product->update_meta_data( Rates::META, Config::clamp_rate( $raw ) );
	}
}