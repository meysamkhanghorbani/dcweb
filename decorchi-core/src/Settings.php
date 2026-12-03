<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/** Settings schema, defaults and sanitizing. One option array: dccore_settings. */
class Settings {

	const OPTION = 'dccore_settings';

	public static function tabs() {
		return array(
			'general'  => __( 'General', 'decorchi-core' ),
			'pricing'  => __( 'Pricing and discounts', 'decorchi-core' ),
			'panel'    => __( 'User panel', 'decorchi-core' ),
			'notices'  => __( 'Notifications', 'decorchi-core' ),
			'advanced' => __( 'Advanced', 'decorchi-core' ),
		);
	}

	/** key => tab, type, label, help, default, options */
	public static function fields() {
		$statuses = array();
		foreach ( wc_get_order_statuses() as $k => $l ) {
			$statuses[ str_replace( 'wc-', '', $k ) ] = $l;
		}
		return array(
			'partner_registration'     => array( 'tab' => 'general', 'type' => 'checkbox', 'label' => __( 'Allow partner registration', 'decorchi-core' ), 'help' => __( 'Shows an account type choice (customer or partner) on the registration form.', 'decorchi-core' ), 'default' => 1 ),
			'partner_approval'         => array( 'tab' => 'general', 'type' => 'select', 'label' => __( 'Partner approval', 'decorchi-core' ), 'default' => 'manual', 'options' => array( 'manual' => __( 'Manual approval', 'decorchi-core' ), 'auto' => __( 'Approve automatically', 'decorchi-core' ) ) ),
			'partner_default_group'    => array( 'tab' => 'general', 'type' => 'select', 'label' => __( 'Default group for approved partners', 'decorchi-core' ), 'default' => 0, 'options_cb' => array( __NAMESPACE__ . '\\Helpers', 'groups_options' ) ),
			'tiers_visible_to'         => array( 'tab' => 'general', 'type' => 'select', 'label' => __( 'Who sees quantity price tiers', 'decorchi-core' ), 'help' => __( 'Applies to the Decorchi Options tier table on product pages.', 'decorchi-core' ), 'default' => 'all', 'options' => array( 'all' => __( 'Everyone', 'decorchi-core' ), 'partners' => __( 'Partners only', 'decorchi-core' ) ) ),
			'stacking'                 => array( 'tab' => 'pricing', 'type' => 'select', 'label' => __( 'When several discounts match', 'decorchi-core' ), 'default' => 'best', 'options' => array( 'best' => __( 'Use the best (lowest price)', 'decorchi-core' ), 'stack' => __( 'Stack them in priority order', 'decorchi-core' ), 'priority' => __( 'Use only the highest priority', 'decorchi-core' ) ) ),
			'partner_default_discount' => array( 'tab' => 'pricing', 'type' => 'number', 'label' => __( 'Default partner discount (%)', 'decorchi-core' ), 'help' => __( 'Applied to every product for approved partners, before other rules.', 'decorchi-core' ), 'default' => 0 ),
			'partner_price_field'      => array( 'tab' => 'pricing', 'type' => 'checkbox', 'label' => __( 'Enable per-product partner price', 'decorchi-core' ), 'help' => __( 'Adds a "Partner price" field to products. It replaces the base price for partners.', 'decorchi-core' ), 'default' => 1 ),
			'show_strike'              => array( 'tab' => 'pricing', 'type' => 'checkbox', 'label' => __( 'Show original price struck through', 'decorchi-core' ), 'default' => 1 ),
			'modules'                  => array( 'tab' => 'panel', 'type' => 'multicheck', 'label' => __( 'Panel sections', 'decorchi-core' ), 'default' => array( 'orders', 'stats', 'offers', 'notices', 'company', 'profile' ), 'options' => array( 'orders' => __( 'Orders', 'decorchi-core' ), 'stats' => __( 'Statistics', 'decorchi-core' ), 'offers' => __( 'My offers', 'decorchi-core' ), 'notices' => __( 'Notifications', 'decorchi-core' ), 'company' => __( 'Company', 'decorchi-core' ), 'profile' => __( 'Profile', 'decorchi-core' ) ) ),
			'appearance'               => array( 'tab' => 'panel', 'type' => 'checkbox', 'label' => __( 'Let users choose panel appearance (mode, accent, density)', 'decorchi-core' ), 'default' => 1 ),
			'reorder_statuses'         => array( 'tab' => 'panel', 'type' => 'multicheck', 'label' => __( 'Order statuses that allow "Order again"', 'decorchi-core' ), 'default' => array( 'completed', 'processing' ), 'options' => $statuses ),
			'orders_per_page'          => array( 'tab' => 'panel', 'type' => 'number', 'label' => __( 'Orders per page', 'decorchi-core' ), 'default' => 10 ),
			'auto_new_products'        => array( 'tab' => 'notices', 'type' => 'checkbox', 'label' => __( 'Announce new products automatically', 'decorchi-core' ), 'help' => __( 'Creates a notification when a product is published for the first time.', 'decorchi-core' ), 'default' => 1 ),
			'new_products_audience'    => array( 'tab' => 'notices', 'type' => 'select', 'label' => __( 'New product audience', 'decorchi-core' ), 'default' => 'all', 'options' => array( 'all' => __( 'All users', 'decorchi-core' ), 'partners' => __( 'Partners only', 'decorchi-core' ) ) ),
			'digest'                   => array( 'tab' => 'notices', 'type' => 'select', 'label' => __( 'Email digest of new products', 'decorchi-core' ), 'help' => __( 'Sent only to users who opted in. For large lists use a dedicated mail service.', 'decorchi-core' ), 'default' => 'weekly', 'options' => array( 'off' => __( 'Off', 'decorchi-core' ), 'weekly' => __( 'Weekly', 'decorchi-core' ), 'monthly' => __( 'Monthly', 'decorchi-core' ) ) ),
			'delete_on_uninstall'      => array( 'tab' => 'advanced', 'type' => 'checkbox', 'label' => __( 'Delete all plugin data on uninstall', 'decorchi-core' ), 'help' => __( 'Removes discounts, groups, companies, notifications and user preferences.', 'decorchi-core' ), 'default' => 0 ),
		);
	}

	public static function defaults() {
		$d = array();
		foreach ( self::fields() as $k => $f ) {
			$d[ $k ] = $f['default'];
		}
		return $d;
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/** Sanitize only fields of the submitted tab; keep the rest. */
	public static function sanitize( $input ) {
		$old    = self::all();
		$input  = is_array( $input ) ? $input : array();
		$tab    = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$fields = self::fields();
		foreach ( $fields as $k => $f ) {
			if ( $f['tab'] !== $tab ) {
				continue;
			}
			$v = isset( $input[ $k ] ) ? $input[ $k ] : null;
			switch ( $f['type'] ) {
				case 'checkbox':
					$old[ $k ] = empty( $v ) ? 0 : 1;
					break;
				case 'number':
					$old[ $k ] = max( 0, Helpers::num( $v ) );
					break;
				case 'select':
					$opts      = isset( $f['options'] ) ? array_keys( $f['options'] ) : array_keys( call_user_func( $f['options_cb'] ) );
					$old[ $k ] = in_array( is_numeric( $v ) ? (int) $v : $v, $opts, true ) ? ( is_numeric( $v ) ? (int) $v : $v ) : $f['default'];
					break;
				case 'multicheck':
					$old[ $k ] = array_values( array_intersect( array_map( 'sanitize_key', (array) $v ), array_keys( $f['options'] ) ) );
					break;
			}
		}
		if ( 'pricing' === $tab ) {
			$old['partner_default_discount'] = min( 100, (float) $old['partner_default_discount'] );
		}
		if ( 'general' === $tab || 'pricing' === $tab ) {
			Pricing\Rules::bump();
		}
		if ( 'notices' === $tab ) {
			wp_schedule_single_event( time() + 5, 'dccore_reschedule' );
		}
		$old['orders_per_page'] = max( 5, min( 50, (int) $old['orders_per_page'] ) );
		return $old;
	}
}
