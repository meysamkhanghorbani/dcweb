<?php
namespace Decorchi\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Settings schema, defaults and sanitizing.
 *
 * All plugin settings are stored in one option array: dccore_settings.
 * Expensive schema/default calculations are cached for the current request.
 */
class Settings {

	const OPTION = 'dccore_settings';

	/**
	 * Cached fields schema for the current request.
	 *
	 * @var array|null
	 */
	private static $fields_cache = null;

	/**
	 * Cached default values for the current request.
	 *
	 * @var array|null
	 */
	private static $defaults_cache = null;

	/**
	 * Cached merged settings for the current request.
	 *
	 * @var array|null
	 */
	private static $all_cache = null;

	/**
	 * Register cache invalidation hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'updated_option', array( __CLASS__, 'option_updated' ), 10, 3 );
		add_action( 'added_option', array( __CLASS__, 'option_added' ), 10, 2 );
		add_action( 'deleted_option', array( __CLASS__, 'option_deleted' ), 10, 1 );
	}

	/**
	 * Settings tabs.
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'general'  => __( 'General', 'decorchi-core' ),
			'pricing'  => __( 'Pricing and discounts', 'decorchi-core' ),
			'panel'    => __( 'User panel', 'decorchi-core' ),
			'notices'  => __( 'Notifications', 'decorchi-core' ),
			'advanced' => __( 'Advanced', 'decorchi-core' ),
		);
	}

	/**
	 * Return the settings field schema.
	 *
	 * @return array
	 */
	public static function fields() {
		if ( null !== self::$fields_cache ) {
			return self::$fields_cache;
		}

		$statuses = array();

		if ( function_exists( 'wc_get_order_statuses' ) ) {
			foreach ( wc_get_order_statuses() as $key => $label ) {
				$statuses[ str_replace( 'wc-', '', $key ) ] = $label;
			}
		}

		self::$fields_cache = array(
			'partner_registration' => array(
				'tab'     => 'general',
				'type'    => 'checkbox',
				'label'   => __( 'Allow partner registration', 'decorchi-core' ),
				'help'    => __( 'Shows an account type choice (customer or partner) on the registration form.', 'decorchi-core' ),
				'default' => 1,
			),
			'partner_approval' => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'Partner approval', 'decorchi-core' ),
				'default' => 'manual',
				'options' => array(
					'manual' => __( 'Manual approval', 'decorchi-core' ),
					'auto'   => __( 'Approve automatically', 'decorchi-core' ),
				),
			),
			'partner_default_group' => array(
				'tab'        => 'general',
				'type'       => 'select',
				'label'      => __( 'Default group for approved partners', 'decorchi-core' ),
				'default'    => 0,
				'options_cb' => array( __NAMESPACE__ . '\\Helpers', 'groups_options' ),
			),
			'tiers_visible_to' => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'Who sees quantity price tiers', 'decorchi-core' ),
				'help'    => __( 'Applies to the Decorchi Options tier table on product pages.', 'decorchi-core' ),
				'default' => 'all',
				'options' => array(
					'all'      => __( 'Everyone', 'decorchi-core' ),
					'partners' => __( 'Partners only', 'decorchi-core' ),
				),
			),
			'stacking' => array(
				'tab'     => 'pricing',
				'type'    => 'select',
				'label'   => __( 'When several discounts match', 'decorchi-core' ),
				'default' => 'best',
				'options' => array(
					'best'     => __( 'Use the best (lowest price)', 'decorchi-core' ),
					'stack'    => __( 'Stack them in priority order', 'decorchi-core' ),
					'priority' => __( 'Use only the highest priority', 'decorchi-core' ),
				),
			),
			'partner_default_discount' => array(
				'tab'     => 'pricing',
				'type'    => 'number',
				'label'   => __( 'Default partner discount (%)', 'decorchi-core' ),
				'help'    => __( 'Applied to every product for approved partners, before other rules.', 'decorchi-core' ),
				'default' => 0,
			),
			'partner_price_field' => array(
				'tab'     => 'pricing',
				'type'    => 'checkbox',
				'label'   => __( 'Enable per-product partner price', 'decorchi-core' ),
				'help'    => __( 'Adds a "Partner price" field to products. It replaces the base price for partners.', 'decorchi-core' ),
				'default' => 1,
			),
			'show_strike' => array(
				'tab'     => 'pricing',
				'type'    => 'checkbox',
				'label'   => __( 'Show original price struck through', 'decorchi-core' ),
				'default' => 1,
			),
			'modules' => array(
				'tab'     => 'panel',
				'type'    => 'multicheck',
				'label'   => __( 'Panel sections', 'decorchi-core' ),
				'default' => array( 'orders', 'stats', 'offers', 'notices', 'company', 'profile' ),
				'options' => array(
					'orders'  => __( 'Orders', 'decorchi-core' ),
					'stats'   => __( 'Statistics', 'decorchi-core' ),
					'offers'  => __( 'My offers', 'decorchi-core' ),
					'notices' => __( 'Notifications', 'decorchi-core' ),
					'company' => __( 'Company', 'decorchi-core' ),
					'profile' => __( 'Profile', 'decorchi-core' ),
				),
			),
			'appearance' => array(
				'tab'     => 'panel',
				'type'    => 'checkbox',
				'label'   => __( 'Let users choose panel appearance (mode, accent, density)', 'decorchi-core' ),
				'default' => 1,
			),
			'reorder_statuses' => array(
				'tab'     => 'panel',
				'type'    => 'multicheck',
				'label'   => __( 'Order statuses that allow "Order again"', 'decorchi-core' ),
				'default' => array( 'completed', 'processing' ),
				'options' => $statuses,
			),
			'orders_per_page' => array(
				'tab'     => 'panel',
				'type'    => 'number',
				'label'   => __( 'Orders per page', 'decorchi-core' ),
				'default' => 10,
			),
			'auto_new_products' => array(
				'tab'     => 'notices',
				'type'    => 'checkbox',
				'label'   => __( 'Announce new products automatically', 'decorchi-core' ),
				'help'    => __( 'Creates a notification when a product is published for the first time.', 'decorchi-core' ),
				'default' => 1,
			),
			'new_products_audience' => array(
				'tab'     => 'notices',
				'type'    => 'select',
				'label'   => __( 'New product audience', 'decorchi-core' ),
				'default' => 'all',
				'options' => array(
					'all'      => __( 'All users', 'decorchi-core' ),
					'partners' => __( 'Partners only', 'decorchi-core' ),
				),
			),
			'digest' => array(
				'tab'     => 'notices',
				'type'    => 'select',
				'label'   => __( 'Email digest of new products', 'decorchi-core' ),
				'help'    => __( 'Sent only to users who opted in. For large lists use a dedicated mail service.', 'decorchi-core' ),
				'default' => 'weekly',
				'options' => array(
					'off'     => __( 'Off', 'decorchi-core' ),
					'weekly'  => __( 'Weekly', 'decorchi-core' ),
					'monthly' => __( 'Monthly', 'decorchi-core' ),
				),
			),
			'delete_on_uninstall' => array(
				'tab'     => 'advanced',
				'type'    => 'checkbox',
				'label'   => __( 'Delete all plugin data on uninstall', 'decorchi-core' ),
				'help'    => __( 'Removes discounts, groups, companies, notifications and user preferences.', 'decorchi-core' ),
				'default' => 0,
			),
		);

		return self::$fields_cache;
	}

	/**
	 * Return default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		if ( null !== self::$defaults_cache ) {
			return self::$defaults_cache;
		}

		$defaults = array();

		foreach ( self::fields() as $key => $field ) {
			$defaults[ $key ] = $field['default'];
		}

		self::$defaults_cache = $defaults;

		return self::$defaults_cache;
	}

	/**
	 * Return saved settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$all_cache ) {
			return self::$all_cache;
		}

		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		self::$all_cache = array_merge( self::defaults(), $saved );

		return self::$all_cache;
	}

	/**
	 * Return one setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed|null
	 */
	public static function get( $key ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * Clear request-level caches.
	 *
	 * @param bool $schema Also clear fields and defaults.
	 * @return void
	 */
	public static function reset_cache( $schema = false ) {
		self::$all_cache = null;

		if ( $schema ) {
			self::$fields_cache   = null;
			self::$defaults_cache = null;
		}
	}

	/**
	 * Handle updates to the settings option.
	 *
	 * @param string $option    Option name.
	 * @param mixed  $old_value Previous value.
	 * @param mixed  $value     New value.
	 * @return void
	 */
	public static function option_updated( $option, $old_value, $value ) {
		unset( $old_value );

		if ( self::OPTION === $option ) {
			self::$all_cache = is_array( $value )
				? array_merge( self::defaults(), $value )
				: self::defaults();
		}
	}

	/**
	 * Handle creation of the settings option.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Option value.
	 * @return void
	 */
	public static function option_added( $option, $value ) {
		if ( self::OPTION === $option ) {
			self::$all_cache = is_array( $value )
				? array_merge( self::defaults(), $value )
				: self::defaults();
		}
	}

	/**
	 * Handle deletion of the settings option.
	 *
	 * @param string $option Option name.
	 * @return void
	 */
	public static function option_deleted( $option ) {
		if ( self::OPTION === $option ) {
			self::$all_cache = self::defaults();
		}
	}

	/**
	 * Sanitize only fields belonging to the submitted tab.
	 *
	 * Settings from other tabs are retained.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$old    = self::all();
		$input  = is_array( $input ) ? $input : array();
		$tab    = isset( $input['_tab'] ) ? sanitize_key( $input['_tab'] ) : '';
		$fields = self::fields();

		if ( ! array_key_exists( $tab, self::tabs() ) ) {
			return $old;
		}

		foreach ( $fields as $key => $field ) {
			if ( $field['tab'] !== $tab ) {
				continue;
			}

			$value = isset( $input[ $key ] ) ? $input[ $key ] : null;

			switch ( $field['type'] ) {
				case 'checkbox':
					$old[ $key ] = empty( $value ) ? 0 : 1;
					break;

				case 'number':
					$old[ $key ] = max( 0, Helpers::num( $value ) );
					break;

				case 'select':
					$options = array();

					if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
						$options = $field['options'];
					} elseif (
						isset( $field['options_cb'] ) &&
						is_callable( $field['options_cb'] )
					) {
						$options = (array) call_user_func( $field['options_cb'] );
					}

					$allowed = array_keys( $options );

					if ( is_numeric( $value ) ) {
						$normalized_value = (int) $value;
						$allowed          = array_map(
							static function ( $item ) {
								return is_numeric( $item ) ? (int) $item : $item;
							},
							$allowed
						);
					} else {
						$normalized_value = sanitize_key( (string) $value );
					}

					$old[ $key ] = in_array( $normalized_value, $allowed, true )
						? $normalized_value
						: $field['default'];
					break;

				case 'multicheck':
					$submitted = array_map( 'sanitize_key', (array) $value );
					$allowed   = isset( $field['options'] ) && is_array( $field['options'] )
						? array_keys( $field['options'] )
						: array();

					$old[ $key ] = array_values(
						array_intersect( $submitted, $allowed )
					);
					break;
			}
		}

		if ( 'pricing' === $tab ) {
			$old['partner_default_discount'] = min(
				100,
				max( 0, (float) $old['partner_default_discount'] )
			);
		}

		$old['orders_per_page'] = max(
			5,
			min( 50, (int) $old['orders_per_page'] )
		);

		self::$all_cache = array_merge( self::defaults(), $old );

		if ( 'general' === $tab || 'pricing' === $tab ) {
			Pricing\Rules::bump();
		}

		if ( 'notices' === $tab ) {
			$scheduled = wp_next_scheduled( 'dccore_reschedule' );

			if ( $scheduled ) {
				wp_unschedule_event( $scheduled, 'dccore_reschedule' );
			}

			wp_schedule_single_event( time() + 5, 'dccore_reschedule' );
		}

		return $old;
	}
}