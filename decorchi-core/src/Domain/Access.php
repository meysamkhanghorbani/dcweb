<?php
namespace Decorchi\Core\Domain;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * One place that answers "who may use what".
 *
 * Audiences (a user can belong to several at once):
 *   guest          not signed in
 *   customer       signed in, regular buyer
 *   pending        partner request waiting for approval
 *   partner        approved partner (wholesale buyer)
 *   company_owner  owner of a company record (also a partner or customer)
 *   company_member linked to a company but not its owner
 *
 * Staff (manage_woocommerce) always pass. Feature audiences are editable in
 * Decorchi > Settings > Roles and access and stored in Settings "access".
 */
class Access {

	public static function audiences() {
		return array(
			'guest'          => 'مهمان (وارد نشده)',
			'customer'       => 'مشتری عادی',
			'pending'        => 'همکار در انتظار تأیید',
			'partner'        => 'همکار تأییدشده',
			'company_owner'  => 'مدیر شرکت',
			'company_member' => 'عضو شرکت',
		);
	}

	/**
	 * Feature registry.
	 * locked: shown in the matrix but not editable (enforced by the pricing engine itself).
	 * needs: a module flag that must be on (see features()).
	 */
	public static function features() {
		return apply_filters(
			'dccore_access_features',
			array(
				'partner_prices' => array( 'label' => 'دیدن قیمت همکار', 'help' => 'قیمت همکار و تخفیف‌های پایه فقط با تأیید همکار اعمال می‌شود. قابل تغییر نیست.', 'default' => array( 'partner' ), 'locked' => true ),
				'tier_table'     => array( 'label' => 'جدول قیمت پلکانی (تعداد/کارتن)', 'help' => 'جدول پله‌ها در صفحه محصول.', 'default' => array( 'guest', 'customer', 'pending', 'partner', 'company_owner', 'company_member' ) ),
				'quote_request'  => array( 'label' => 'درخواست استعلام / سفارش عمده', 'help' => 'فرم و دکمه استعلام (افزونه ارتباط).', 'default' => array( 'guest', 'customer', 'pending', 'partner', 'company_owner', 'company_member' ) ),
				'proforma'       => array( 'label' => 'پیش‌فاکتور چاپی از سبد', 'help' => 'دکمه «پیش‌فاکتور» در سبد خرید.', 'default' => array( 'partner', 'company_owner', 'company_member' ) ),
				'min_order'      => array( 'label' => 'اعمال حداقل مبلغ سفارش', 'help' => 'حداقل مبلغ در «فروش عمده» تنظیم می‌شود و فقط برای گروه‌های انتخاب‌شده اعمال می‌شود.', 'default' => array( 'partner' ) ),
				'affiliate'      => array( 'label' => 'پورسانت و لینک معرفی', 'help' => 'علاوه بر این، برنامه پورسانت باید روشن باشد.', 'default' => array( 'partner' ), 'needs' => 'affiliate' ),
				'company_panel'  => array( 'label' => 'بخش شرکت در پنل', 'help' => 'مدیر شرکت آمار و سفارش اعضا را می‌بیند؛ عضو فقط اطلاعات شرکت را.', 'default' => array( 'company_owner', 'company_member' ), 'needs' => 'companies' ),
				'stats'          => array( 'label' => 'آمار در پنل', 'help' => '', 'default' => array( 'customer', 'partner', 'company_owner', 'company_member' ) ),
				'offers'         => array( 'label' => 'پیشنهادها و تخفیف‌های من', 'help' => '', 'default' => array( 'customer', 'partner', 'company_owner', 'company_member', 'pending' ) ),
				'panel_slides'   => array( 'label' => 'اسلایدر و کاروسل‌های داشبورد', 'help' => '', 'default' => array( 'customer', 'pending', 'partner', 'company_owner', 'company_member' ) ),
			)
		);
	}

	/** Module switches (Settings "features"). */
	public static function modules() {
		return array(
			'companies' => 'شرکت‌ها و سازمان‌ها',
			'requests'  => 'استعلام و درخواست‌ها در پنل',
		);
	}

	public static function module_on( $key ) {
		if ( 'affiliate' === $key ) {
			return class_exists( '\Decorchi\Core\Affiliate\Config' ) && \Decorchi\Core\Affiliate\Config::get( 'enabled' );
		}

		return in_array( $key, (array) Settings::get( 'features' ), true );
	}

	/** Audiences of a user (0 or null = current user). */
	public static function of( $uid = null ) {
		$uid = null === $uid ? get_current_user_id() : (int) $uid;

		if ( ! $uid ) {
			return array( 'guest' );
		}

		$a = array();

		if ( Helpers::is_pending( $uid ) ) {
			$a[] = 'pending';
		} elseif ( Helpers::is_partner( $uid ) ) {
			$a[] = 'partner';
		} else {
			$a[] = 'customer';
		}

		if ( self::module_on( 'companies' ) && Helpers::user_company( $uid ) ) {
			$a[] = Helpers::is_company_owner( $uid ) ? 'company_owner' : 'company_member';
		}

		return $a;
	}

	/** Saved audiences for a feature, falling back to its default. */
	public static function allowed_audiences( $feature ) {
		$f = self::features();

		if ( ! isset( $f[ $feature ] ) ) {
			return array();
		}

		if ( ! empty( $f[ $feature ]['locked'] ) ) {
			return (array) $f[ $feature ]['default'];
		}

		$saved = Settings::get( 'access' );

		if ( is_array( $saved ) && isset( $saved[ $feature ] ) && is_array( $saved[ $feature ] ) ) {
			return $saved[ $feature ];
		}

		// Legacy setting from before the access table existed.
		if ( 'tier_table' === $feature && 'partners' === Settings::get( 'tiers_visible_to' ) ) {
			return array( 'partner', 'company_owner', 'company_member' );
		}

		return (array) $f[ $feature ]['default'];
	}

	/** Whether a user may use a feature. */
	public static function can( $feature, $uid = null ) {
		$f = self::features();

		if ( ! isset( $f[ $feature ] ) ) {
			return false;
		}

		if ( ! empty( $f[ $feature ]['needs'] ) && ! self::module_on( $f[ $feature ]['needs'] ) ) {
			return false;
		}

		$uid = null === $uid ? get_current_user_id() : (int) $uid;

		if ( $uid && user_can( $uid, 'manage_woocommerce' ) ) {
			return true;
		}

		$ok = (bool) array_intersect( self::of( $uid ), self::allowed_audiences( $feature ) );

		return (bool) apply_filters( 'dccore_can', $ok, $feature, $uid );
	}

	/** Role facts shown on the access screen: what each audience gets. */
	public static function summary_for( $audience ) {
		$out = array();

		foreach ( self::features() as $key => $f ) {
			$on = in_array( $audience, self::allowed_audiences( $key ), true );

			if ( ! empty( $f['needs'] ) && ! self::module_on( $f['needs'] ) ) {
				$on = false;
			}

			$out[ $key ] = $on;
		}

		return $out;
	}
}
