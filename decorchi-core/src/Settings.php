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
			'general'   => __( 'General', 'decorchi-core' ),
			'access'    => 'نقش‌ها و دسترسی',
			'pricing'   => __( 'Pricing and discounts', 'decorchi-core' ),
			'wholesale' => 'فروش عمده',
			'panel'     => __( 'User panel', 'decorchi-core' ),
			'notices'   => __( 'Notifications', 'decorchi-core' ),
			'kit'       => 'ظاهر و کیت',
			'advanced'  => __( 'Advanced', 'decorchi-core' ),
		);
	}

	/** Tabs that render their own screen instead of the generic field list. */
	public static function custom_tabs() {
		return array( 'access', 'kit' );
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
				'tab'     => 'advanced',
				'type'    => 'select',
				'label'   => 'قدیمی: چه کسی جدول پله‌ای را می‌بیند',
				'help'    => 'منسوخ شد؛ از «نقش‌ها و دسترسی ← جدول قیمت پلکانی» استفاده کنید. فقط وقتی جدول دسترسی ذخیره نشده باشد خوانده می‌شود.',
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
			'partner_required' => array(
				'tab'     => 'general',
				'type'    => 'multicheck',
				'label'   => 'فیلدهای اجباری ثبت‌نام همکار',
				'help'    => 'نام شرکت و موبایل همیشه اجباری‌اند. موارد بیشتر را از اینجا اجباری کنید.',
				'default' => array( 'city' ),
				'options' => array( 'city' => 'شهر', 'address' => 'آدرس محل کسب‌وکار', 'national_id' => 'شناسه یا کد ملی', 'monthly_volume' => 'حجم خرید ماهانه' ),
			),
			'features' => array(
				'tab'     => 'access',
				'type'    => 'multicheck',
				'label'   => 'ماژول‌های فعال',
				'default' => array( 'companies', 'requests' ),
				'options' => array( 'companies' => 'شرکت‌ها و سازمان‌ها', 'requests' => 'استعلام و درخواست‌ها در پنل' ),
			),
			'access' => array(
				'tab'     => 'access',
				'type'    => 'matrix',
				'label'   => 'جدول دسترسی',
				'default' => array(),
			),
			'company_join' => array(
				'tab'     => 'general',
				'type'    => 'checkbox',
				'label'   => 'ورود به شرکت با کد دعوت',
				'help'    => 'مدیر شرکت کد دعوت دارد؛ کاربر کد را در پروفایل وارد می‌کند و مدیر شرکت تأیید می‌کند.',
				'default' => 1,
			),
			'min_order' => array(
				'tab'     => 'wholesale',
				'type'    => 'number',
				'label'   => 'حداقل مبلغ سفارش (۰ = بدون محدودیت)',
				'help'    => 'روی جمع کالاهای سبد اعمال می‌شود. گروه‌های مشمول را در «نقش‌ها و دسترسی ← اعمال حداقل مبلغ سفارش» انتخاب کنید.',
				'default' => 0,
			),
			'proforma_days' => array(
				'tab'     => 'wholesale',
				'type'    => 'number',
				'label'   => 'اعتبار پیش‌فاکتور (روز)',
				'default' => 3,
			),
			'proforma_note' => array(
				'tab'     => 'wholesale',
				'type'    => 'textarea',
				'label'   => 'شرایط پایین پیش‌فاکتور',
				'help'    => 'مثلاً شرایط پرداخت، زمان تولید، هزینه ارسال.',
				'default' => 'قیمت‌ها نقدی و بدون ارزش افزوده است. زمان تولید طبق نوع سفارش اعلام می‌شود.',
			),
			'dashboard_v2' => array(
				'tab'     => 'panel',
				'type'    => 'checkbox',
				'label'   => 'داشبورد جدید (اسلایدر، کاروسل، آمار کامل)',
				'help'    => 'نیاز به کیت فعال دارد (در تب «ظاهر و کیت»). با خاموش‌کردن، داشبورد قدیمی نمایش داده می‌شود.',
				'default' => 1,
			),
			'panel_widgets' => array(
				'tab'     => 'panel',
				'type'    => 'multicheck',
				'label'   => 'بخش‌های داشبورد',
				'help'    => 'بخش‌هایی که به کاربر مربوط نیستند (مثلاً پورسانت برای مشتری عادی) خودکار پنهان می‌شوند.',
				'default' => array( 'slider', 'kpis', 'actions', 'tracker', 'chart', 'new_products', 'sale_products', 'reorder', 'commission', 'company', 'notices' ),
				'options' => array(
					'slider'        => 'اسلایدر',
					'kpis'          => 'شاخص‌های آمار',
					'actions'       => 'اقدام‌های لازم',
					'tracker'       => 'پیگیری آخرین سفارش',
					'chart'         => 'نمودار خرید ماهانه',
					'new_products'  => 'کاروسل جدیدترین محصولات',
					'sale_products' => 'کاروسل تخفیف‌ها',
					'reorder'       => 'کاروسل «دوباره سفارش بده»',
					'commission'    => 'خلاصه پورسانت',
					'company'       => 'خلاصه شرکت',
					'notices'       => 'آخرین اعلان‌ها',
				),
			),
			'panel_slider' => array(
				'tab'     => 'panel',
				'type'    => 'select',
				'label'   => 'منبع اسلایدر داشبورد',
				'help'    => 'اسلایدها از «دکورچی ← اسلایدها» ساخته می‌شوند. هر اسلاید می‌تواند فقط پنل، فقط صفحه اول، یا هر دو باشد؛ پس اسلایدر پنل و صفحه اول می‌توانند یکی یا جدا باشند. حالت خودکار از جدیدترین محصول، تخفیف فعال و آخرین اعلان اسلاید می‌سازد.',
				'default' => 'mix',
				'options' => array( 'off' => 'خاموش', 'custom' => 'فقط اسلایدهای دستی', 'auto' => 'فقط خودکار', 'mix' => 'دستی، و در صورت کمبود خودکار' ),
			),
			'panel_autoplay' => array(
				'tab'     => 'panel',
				'type'    => 'number',
				'label'   => 'تعویض خودکار اسلاید (ثانیه، ۰ = خاموش)',
				'default' => 6,
			),
			'panel_carousel_count' => array(
				'tab'     => 'panel',
				'type'    => 'number',
				'label'   => 'تعداد محصول در هر کاروسل',
				'default' => 10,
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

				case 'textarea':
					$old[ $key ] = isset( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : '';
					break;

				case 'text':
					$old[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
					break;

				case 'matrix':
					$clean = array();
					$known = array_keys( Domain\Access::audiences() );
					foreach ( array_keys( Domain\Access::features() ) as $feat ) {
						$row = ( is_array( $value ) && isset( $value[ $feat ] ) ) ? array_map( 'sanitize_key', (array) $value[ $feat ] ) : array();
						$clean[ $feat ] = array_values( array_intersect( $row, $known ) );
					}
					$old[ $key ] = $clean;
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

		$old['min_order']            = max( 0, (float) $old['min_order'] );
		$old['proforma_days']        = max( 1, min( 60, (int) $old['proforma_days'] ) );
		$old['panel_autoplay']       = max( 0, min( 30, (int) $old['panel_autoplay'] ) );
		$old['panel_carousel_count'] = max( 4, min( 20, (int) $old['panel_carousel_count'] ) );

		$old['orders_per_page'] = max(
			5,
			min( 50, (int) $old['orders_per_page'] )
		);

		self::$all_cache = array_merge( self::defaults(), $old );

		if ( 'general' === $tab || 'pricing' === $tab || 'access' === $tab ) {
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