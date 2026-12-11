<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Partner affiliate panel inside the WooCommerce account area.
 *
 * Endpoint: /my-account/affiliate/
 *
 * Shows the partner's referral link and code, this month's volume and
 * tier progress, commission balances, a payout request form and the
 * history of commissions and payouts. The menu item only appears for
 * approved partners.
 */
class Panel {

	const ENDPOINT = 'affiliate';
	const NONCE    = 'dc_affiliate_panel';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_endpoint' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ), 5 );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu_item' ), 20 );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( __CLASS__, 'render' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_post' ) );
	}

	/**
	 * Register the account endpoint.
	 *
	 * @return void
	 */
	public static function add_endpoint() {
		add_rewrite_endpoint( self::ENDPOINT, EP_ROOT | EP_PAGES );

		if ( ! get_option( 'dccore_affiliate_endpoint' ) ) {
			update_option( 'dccore_affiliate_endpoint', 1, false );
			update_option( 'dccore_flush', 1, false );
		}
	}

	/**
	 * Allow the endpoint as a query var.
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public static function query_vars( $vars ) {
		$vars[] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Whether the current user may see the panel.
	 *
	 * @return bool
	 */
	private static function allowed() {
		return is_user_logged_in()
			&& Config::get( 'enabled' )
			&& Referral::is_active_partner( get_current_user_id() );
	}

	/**
	 * Add the account menu item for partners only.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public static function menu_item( $items ) {
		if ( ! self::allowed() ) {
			return $items;
		}

		$new = array();

		foreach ( $items as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'orders' === $key ) {
				$new[ self::ENDPOINT ] = __( 'Affiliate', 'decorchi-core' );
			}
		}

		if ( ! isset( $new[ self::ENDPOINT ] ) ) {
			$new[ self::ENDPOINT ] = __( 'Affiliate', 'decorchi-core' );
		}

		if ( isset( $new['customer-logout'] ) ) {
			$logout = $new['customer-logout'];
			unset( $new['customer-logout'] );
			$new['customer-logout'] = $logout;
		}

		return $new;
	}

	/**
	 * Handle the payout request form.
	 *
	 * @return void
	 */
	public static function handle_post() {
		if ( empty( $_POST['dc_affiliate_action'] ) ) {
			return;
		}

		if (
			! isset( $_POST['_wpnonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), self::NONCE )
		) {
			wc_add_notice( __( 'The page expired. Please reload and try again.', 'decorchi-core' ), 'error' );

			return;
		}

		if ( ! self::allowed() ) {
			wc_add_notice( __( 'You are not allowed to do this.', 'decorchi-core' ), 'error' );

			return;
		}

		$action     = sanitize_key( wp_unslash( $_POST['dc_affiliate_action'] ) );
		$partner_id = get_current_user_id();

		if ( 'payout' !== $action ) {
			return;
		}

		$bank = isset( $_POST['dc_bank'] )
			? sanitize_textarea_field( wp_unslash( $_POST['dc_bank'] ) )
			: '';

		if ( mb_strlen( trim( $bank ) ) < 10 ) {
			wc_add_notice( __( 'Please enter your card or IBAN number and the account holder name.', 'decorchi-core' ), 'error' );

			return;
		}

		update_user_meta( $partner_id, '_dc_payout_bank', mb_substr( $bank, 0, 1000 ) );

		$result = Payouts::create_request( $partner_id, $bank );

		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );

			return;
		}

		wc_add_notice( __( 'Your payout request was submitted and is under review.', 'decorchi-core' ), 'success' );

		wp_safe_redirect( wc_get_account_endpoint_url( self::ENDPOINT ) );
		exit;
	}

	/**
	 * Enqueue panel assets directly.
	 *
	 * This does not rely on Plugin::register_assets(), because the current
	 * core bootstrap does not register these handles globally.
	 *
	 * @return void
	 */
	private static function enqueue_assets() {
		wp_enqueue_style(
			'dccore-affiliate-panel',
			DCCORE_URL . 'assets/affiliate-panel.css',
			array(),
			DCCORE_VERSION
		);

		wp_enqueue_script(
			'dccore-affiliate-panel',
			DCCORE_URL . 'assets/affiliate-panel.js',
			array(),
			DCCORE_VERSION,
			true
		);
	}

	/**
	 * Render the panel.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! self::allowed() ) {
			echo '<p>' . esc_html__( 'The affiliate panel is available to approved partners only.', 'decorchi-core' ) . '</p>';

			return;
		}

		self::enqueue_assets();

		$partner_id = get_current_user_id();
		$summary    = Engine::summary( $partner_id );

		echo '<div class="dc-aff">';

		self::render_cards( $summary );
		self::render_tools( $partner_id );
		self::render_tier( $summary );
		self::render_payout( $partner_id, $summary );
		self::render_commissions( $partner_id );
		self::render_payout_history( $partner_id );

		echo '</div>';
	}

	/**
	 * Balance cards.
	 *
	 * @param array $summary Summary data.
	 * @return void
	 */
	private static function render_cards( array $summary ) {
		$cards = array(
			array(
				'label' => __( 'Payable now', 'decorchi-core' ),
				'value' => $summary['payable'],
				'hint'  => __( 'Released and ready to withdraw', 'decorchi-core' ),
				'tone'  => 'good',
			),
			array(
				'label' => __( 'On hold', 'decorchi-core' ),
				'value' => $summary['pending'],
				'hint'  => sprintf(
					/* translators: %d: days */
					__( 'Released %d days after each order', 'decorchi-core' ),
					(int) $summary['hold_days']
				),
				'tone'  => 'wait',
			),
			array(
				'label' => __( 'Under review', 'decorchi-core' ),
				'value' => $summary['requested'],
				'hint'  => __( 'Inside an open payout request', 'decorchi-core' ),
				'tone'  => 'hold',
			),
			array(
				'label' => __( 'Paid to date', 'decorchi-core' ),
				'value' => $summary['paid'],
				'hint'  => __( 'Total settled commissions', 'decorchi-core' ),
				'tone'  => 'done',
			),
		);

		echo '<div class="dc-aff__cards">';

		foreach ( $cards as $card ) {
			echo '<div class="dc-aff__card dc-aff__card--' . esc_attr( $card['tone'] ) . '">';
			echo '<span class="dc-aff__card-label">' . esc_html( $card['label'] ) . '</span>';
			echo '<b class="dc-aff__card-value">' . wp_kses_post( wc_price( (float) $card['value'] ) ) . '</b>';
			echo '<span class="dc-aff__card-hint">' . esc_html( $card['hint'] ) . '</span>';
			echo '</div>';
		}

		echo '</div>';
	}

	/**
	 * Referral link and code tools.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return void
	 */
	private static function render_tools( $partner_id ) {
		$link      = Referral::url( $partner_id );
		$code      = Referral::short_code( $partner_id );
		$shop      = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
		$shop_link = Referral::url( $partner_id, $shop );

		echo '<section class="dc-aff__box">';
		echo '<h3>' . esc_html__( 'Your referral tools', 'decorchi-core' ) . '</h3>';
		echo '<p class="dc-aff__muted">' . esc_html__( 'Any purchase made after someone opens your link is credited to you, even days later.', 'decorchi-core' ) . '</p>';

		self::copy_row( __( 'Home page link', 'decorchi-core' ), $link );
		self::copy_row( __( 'Shop link', 'decorchi-core' ), $shop_link );
		self::copy_row( __( 'Short code', 'decorchi-core' ), $code, __( 'Customers can type this code at checkout.', 'decorchi-core' ) );

		echo '<p class="dc-aff__muted">' . esc_html__( 'Tip: add your code to any product page link, for example yoursite.com/product/clock/?dc_ref=', 'decorchi-core' ) . esc_html( $code ) . '</p>';
		echo '</section>';
	}

	/**
	 * One copyable row.
	 *
	 * @param string $label Label.
	 * @param string $value Value to copy.
	 * @param string $hint  Optional hint.
	 * @return void
	 */
	private static function copy_row( $label, $value, $hint = '' ) {
		echo '<div class="dc-aff__copy">';
		echo '<label>' . esc_html( $label ) . '</label>';
		echo '<div class="dc-aff__copy-row">';
		echo '<input type="text" readonly value="' . esc_attr( $value ) . '" dir="ltr" onclick="this.select()">';
		echo '<button type="button" class="dc-aff__copy-btn" data-dc-copy="' . esc_attr( $value ) . '">' . esc_html__( 'Copy', 'decorchi-core' ) . '</button>';
		echo '</div>';

		if ( $hint ) {
			echo '<span class="dc-aff__muted">' . esc_html( $hint ) . '</span>';
		}

		echo '</div>';
	}

	/**
	 * Monthly volume and tier progress.
	 *
	 * @param array $summary Summary data.
	 * @return void
	 */
	private static function render_tier( array $summary ) {
		$volume = (float) $summary['volume'];
		$bonus  = (float) $summary['bonus'];
		$next   = $summary['next_tier'];

		echo '<section class="dc-aff__box">';
		echo '<h3>' . esc_html__( 'This month', 'decorchi-core' ) . ' — ' . esc_html( $summary['period_label'] ) . '</h3>';

		echo '<div class="dc-aff__tier">';
		echo '<div><span class="dc-aff__muted">' . esc_html__( 'Eligible sales', 'decorchi-core' ) . '</span><b>' . wp_kses_post( wc_price( $volume ) ) . '</b></div>';
		echo '<div><span class="dc-aff__muted">' . esc_html__( 'Current bonus', 'decorchi-core' ) . '</span><b>+' . esc_html( number_format_i18n( $bonus, 2 ) ) . '%</b></div>';
		echo '</div>';

		if ( is_array( $next ) && $next['min'] > 0 ) {
			$progress = min( 100, ( $volume / max( 1, $next['min'] ) ) * 100 );

			echo '<div class="dc-aff__bar"><span style="width:' . esc_attr( round( $progress, 1 ) ) . '%"></span></div>';
			echo '<p class="dc-aff__muted">';
			printf(
				/* translators: 1: remaining amount, 2: bonus percent */
				esc_html__( '%1$s more this month to reach a +%2$s%% bonus on every order of the month.', 'decorchi-core' ),
				wp_kses_post( wc_price( (float) $next['remaining'] ) ),
				esc_html( number_format_i18n( (float) $next['bonus'], 2 ) )
			);
			echo '</p>';
		} else {
			echo '<p class="dc-aff__muted">' . esc_html__( 'You have reached the highest tier this month.', 'decorchi-core' ) . '</p>';
		}

		echo '</section>';
	}

	/**
	 * Payout request form.
	 *
	 * @param int   $partner_id Partner user ID.
	 * @param array $summary    Summary data.
	 * @return void
	 */
	private static function render_payout( $partner_id, array $summary ) {
		$open    = Payouts::open_request_id( $partner_id );
		$payable = (float) $summary['payable'];
		$minimum = (float) $summary['min_payout'];
		$bank    = (string) get_user_meta( $partner_id, '_dc_payout_bank', true );

		echo '<section class="dc-aff__box">';
		echo '<h3>' . esc_html__( 'Withdraw', 'decorchi-core' ) . '</h3>';

		if ( $open ) {
			echo '<p class="dc-aff__notice">' . esc_html__( 'You have a payout request under review. A new request can be made once it is settled.', 'decorchi-core' ) . '</p>';
			echo '</section>';

			return;
		}

		if ( $payable < $minimum ) {
			echo '<p class="dc-aff__notice">';
			printf(
				/* translators: 1: payable amount, 2: minimum */
				esc_html__( 'Payable balance is %1$s. The minimum payout is %2$s.', 'decorchi-core' ),
				wp_kses_post( wc_price( $payable ) ),
				wp_kses_post( wc_price( $minimum ) )
			);
			echo '</p></section>';

			return;
		}

		echo '<p>';
		printf(
			/* translators: %s: amount */
			esc_html__( 'You can withdraw %s now.', 'decorchi-core' ),
			wp_kses_post( wc_price( $payable ) )
		);
		echo '</p>';

		echo '<form method="post" class="dc-aff__form">';
		wp_nonce_field( self::NONCE );
		echo '<input type="hidden" name="dc_affiliate_action" value="payout">';

		echo '<label for="dc_bank">' . esc_html__( 'Card or IBAN number and account holder name', 'decorchi-core' ) . '</label>';
		echo '<textarea id="dc_bank" name="dc_bank" rows="3" required maxlength="1000" placeholder="' . esc_attr__( 'e.g. IR123456789012345678901234 — Mohammad Khanghorbani', 'decorchi-core' ) . '">' . esc_textarea( $bank ) . '</textarea>';

		echo '<button type="submit" class="button dc-aff__submit">' . esc_html__( 'Request payout', 'decorchi-core' ) . '</button>';
		echo '</form>';

		echo '</section>';
	}

	/**
	 * Recent commission rows.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return void
	 */
	private static function render_commissions( $partner_id ) {
		$rows = Ledger::rows( $partner_id, array( 'limit' => 15 ) );

		echo '<section class="dc-aff__box">';
		echo '<h3>' . esc_html__( 'Recent commissions', 'decorchi-core' ) . '</h3>';

		if ( ! $rows ) {
			echo '<p class="dc-aff__muted">' . esc_html__( 'No commission has been recorded yet. Share your link to get started.', 'decorchi-core' ) . '</p></section>';

			return;
		}

		$labels = array(
			'pending'   => __( 'On hold', 'decorchi-core' ),
			'payable'   => __( 'Payable', 'decorchi-core' ),
			'requested' => __( 'Under review', 'decorchi-core' ),
			'paid'      => __( 'Paid', 'decorchi-core' ),
			'cancelled' => __( 'Cancelled', 'decorchi-core' ),
		);

		echo '<div class="dc-aff__table-wrap"><table class="dc-aff__table"><thead><tr>';
		echo '<th>' . esc_html__( 'Date', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Product', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Rate', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Commission', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'decorchi-core' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$rate   = (float) $row->base_rate + (float) $row->bonus_rate;
			$status = isset( $labels[ $row->status ] ) ? $labels[ $row->status ] : $row->status;

			echo '<tr>';
			echo '<td data-label="' . esc_attr__( 'Date', 'decorchi-core' ) . '">' . esc_html( mysql2date( get_option( 'date_format' ), $row->created_at ) ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Product', 'decorchi-core' ) . '">' . esc_html( get_the_title( (int) $row->product_id ) ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Rate', 'decorchi-core' ) . '">' . esc_html( number_format_i18n( $rate, 2 ) ) . '%</td>';
			echo '<td data-label="' . esc_attr__( 'Commission', 'decorchi-core' ) . '">' . wp_kses_post( wc_price( (float) $row->amount ) ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Status', 'decorchi-core' ) . '"><span class="dc-aff__pill dc-aff__pill--' . esc_attr( $row->status ) . '">' . esc_html( $status ) . '</span></td>';
			echo '</tr>';
		}

		echo '</tbody></table></div></section>';
	}

	/**
	 * Payout history.
	 *
	 * @param int $partner_id Partner user ID.
	 * @return void
	 */
	private static function render_payout_history( $partner_id ) {
		$payouts = Payouts::partner_payouts( $partner_id, 10 );

		if ( ! $payouts ) {
			return;
		}

		echo '<section class="dc-aff__box">';
		echo '<h3>' . esc_html__( 'Payout history', 'decorchi-core' ) . '</h3>';

		echo '<div class="dc-aff__table-wrap"><table class="dc-aff__table"><thead><tr>';
		echo '<th>' . esc_html__( 'Date', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Amount', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'decorchi-core' ) . '</th>';
		echo '<th>' . esc_html__( 'Note', 'decorchi-core' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $payouts as $payout ) {
			$ctx = Payouts::context( $payout );

			if ( ! $ctx ) {
				continue;
			}

			echo '<tr>';
			echo '<td data-label="' . esc_attr__( 'Date', 'decorchi-core' ) . '">' . esc_html( $ctx['date'] ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Amount', 'decorchi-core' ) . '">' . wp_kses_post( wc_price( $ctx['amount'] ) ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Status', 'decorchi-core' ) . '"><span class="dc-aff__pill dc-aff__pill--' . esc_attr( $ctx['status'] ) . '">' . esc_html( $ctx['status_label'] ) . '</span></td>';
			echo '<td data-label="' . esc_attr__( 'Note', 'decorchi-core' ) . '">' . esc_html( $ctx['note'] ? $ctx['note'] : '—' ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table></div></section>';
	}
}