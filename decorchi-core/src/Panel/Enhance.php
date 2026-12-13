<?php
namespace Decorchi\Core\Panel;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Panel enhancements that do not change the existing Account output.
 *
 * Adds responsive assets, an account status bar and a cart discount card.
 */
class Enhance {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 20 );
		add_action( 'woocommerce_account_content', array( __CLASS__, 'status_bar' ), 5 );
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'savings_card' ), 20 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ), 20 );
	}

	/**
	 * Whether the current request is a My Account screen.
	 *
	 * @return bool
	 */
	private static function on_account() {
		return function_exists( 'is_account_page' ) && is_account_page();
	}

	/**
	 * Load the responsive stylesheet and helper script.
	 *
	 * @return void
	 */
	public static function assets() {
		if ( ! self::on_account() ) {
			return;
		}

		wp_enqueue_style(
			'dccore-panel-responsive',
			DCCORE_URL . 'assets/panel-responsive.css',
			array( 'dccore-panel' ),
			DCCORE_VERSION
		);

		wp_enqueue_script(
			'dccore-panel-responsive',
			DCCORE_URL . 'assets/panel-responsive.js',
			array(),
			DCCORE_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Add helper classes used by the responsive stylesheet.
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( ! self::on_account() ) {
			return $classes;
		}

		$classes[] = 'dc-panel-responsive';

		if ( is_rtl() ) {
			$classes[] = 'dc-panel-rtl';
		}

		return $classes;
	}

	/**
	 * Account status bar shown above every account screen.
	 *
	 * @return void
	 */
	public static function status_bar() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$uid = get_current_user_id();

		if ( Helpers::is_pending( $uid ) ) {
			echo '<div class="dcp-status dcp-status--pending" role="status">';
			echo '<strong>' . esc_html__( 'Partner request pending', 'decorchi-core' ) . '</strong>';
			echo '<span>' . esc_html__( 'Your partner request is being reviewed. Until it is approved you see regular customer prices.', 'decorchi-core' ) . '</span>';
			echo '</div>';

			return;
		}

		if ( ! Helpers::is_partner( $uid ) ) {
			return;
		}

		$chips = array();

		$chips[] = __( 'Partner account', 'decorchi-core' );

		$discount = (float) Settings::get( 'partner_default_discount' );

		if ( $discount > 0 ) {
			$chips[] = sprintf(
				/* translators: %s: discount percentage */
				__( 'Default discount %s%%', 'decorchi-core' ),
				number_format_i18n( $discount )
			);
		}

		$company_id = Helpers::user_company( $uid );

		if ( $company_id ) {
			$company_name = get_the_title( $company_id );

			if ( $company_name ) {
				$chips[] = $company_name;
			}
		}

		$group_ids = Helpers::user_groups( $uid );

		foreach ( array_slice( $group_ids, 0, 2 ) as $group_id ) {
			$group_name = get_the_title( $group_id );

			if ( $group_name ) {
				$chips[] = $group_name;
			}
		}

		echo '<div class="dcp-status dcp-status--partner" role="status">';

		foreach ( $chips as $chip ) {
			echo '<span class="dcp-status__chip">' . esc_html( $chip ) . '</span>';
		}

		echo '</div>';
	}

	/**
	 * Show how much the customer saved through cart discounts.
	 *
	 * @return void
	 */
	public static function savings_card() {
		if (
			! is_user_logged_in() ||
			! in_array( 'stats', (array) Settings::get( 'modules' ), true )
		) {
			return;
		}

		$stats = Stats::for_user( get_current_user_id() );

		$cart_saved = isset( $stats['cart_saved'] )
			? (float) $stats['cart_saved']
			: 0.0;

		if ( $cart_saved <= 0 ) {
			return;
		}

		echo '<div class="dcp-save-card">';
		echo '<span>' . esc_html__( 'Saved with cart discounts', 'decorchi-core' ) . '</span>';
		echo '<b>' . wp_kses_post( wc_price( $cart_saved ) ) . '</b>';
		echo '</div>';
	}
}