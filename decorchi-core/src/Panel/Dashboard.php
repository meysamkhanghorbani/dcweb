<?php
namespace Decorchi\Core\Panel;

use Decorchi\Core\Affiliate\Engine;
use Decorchi\Core\Affiliate\Referral;
use Decorchi\Core\Content\Slides;
use Decorchi\Core\Domain\Access;
use Decorchi\Core\Domain\CompanyJoin;
use Decorchi\Core\Domain\PartnerFields;
use Decorchi\Core\Helpers;
use Decorchi\Core\Notices\Notices;
use Decorchi\Core\Pricing\Rules;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Dashboard v2: slider, KPI tiles, action center, order tracker, chart, product carousels,
 * commission and company summaries. Every block checks the user's audience first, so a block
 * that does not apply to someone (for example commission for a regular customer) simply is not there.
 * Markup uses the kit components (dk-*); without a kit the old dashboard is shown.
 */
class Dashboard {

	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ), 25 );
	}

	public static function enabled() {
		return Settings::get( 'dashboard_v2' ) && function_exists( 'decorchi_kit_id' ) && 'none' !== decorchi_kit_id();
	}

	public static function assets() {
		if ( function_exists( 'is_account_page' ) && is_account_page() && self::enabled() ) {
			wp_enqueue_style( 'dccore-dashboard', DCCORE_URL . 'assets/dashboard.css', array( 'dccore-panel' ), DCCORE_VERSION );
		}
	}

	private static function on( $widget ) {
		return in_array( $widget, (array) Settings::get( 'panel_widgets' ), true );
	}

	private static function ico( $n, $s = 'm' ) {
		return function_exists( 'decorchi_kit_icon' ) ? decorchi_kit_icon( $n, $s ) : '';
	}

	public static function render() {
		$uid = get_current_user_id();
		$u   = wp_get_current_user();
		$aud = Access::of( $uid );
		$s   = ( self::on( 'kpis' ) || self::on( 'chart' ) || self::on( 'reorder' ) ) && Access::can( 'stats' ) ? Stats::for_user( $uid ) : null;
		$d   = $s ? Stats::derived( $s ) : null;
		$tag = in_array( 'partner', $aud, true ) ? 'همکار' : ( in_array( 'pending', $aud, true ) ? 'همکار (در انتظار تأیید)' : 'مشتری' );

		echo '<div class="dcd">';

		/* hero */
		$pct = PartnerFields::completeness( $uid );
		echo '<section class="dcd-hero dk-card"><div><span class="dk-badge dk-badge--soft">' . esc_html( $tag ) . '</span><h2>' . esc_html( sprintf( 'سلام %s', $u->display_name ) ) . '</h2><p>سفارش‌ها، پیشنهادها و آمار شما یک‌جا.</p><div class="dk-btn-group"><a class="dk-btn dk-btn--primary" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . self::ico( 'cart', 's' ) . ' مشاهده فروشگاه</a>';

		if ( Access::can( 'quote_request' ) && class_exists( '\Decorchi\Connect\Requests' ) ) {
			echo '<a class="dk-btn" href="' . esc_url( wc_get_account_endpoint_url( 'dc-requests' ) ) . '">' . self::ico( 'message', 's' ) . ' استعلام‌های من</a>';
		}

		echo '</div></div>';

		if ( $pct < 100 ) {
			echo '<a class="dcd-complete" href="' . esc_url( wc_get_account_endpoint_url( 'dc-profile' ) ) . '"><div class="dk-progress" style="--v:' . (int) $pct . '%"><div class="dk-progress__head"><span>تکمیل پروفایل</span><span>' . esc_html( number_format_i18n( $pct ) ) . '٪</span></div><div class="dk-progress__bar"><i></i></div></div><small>اطلاعات کامل‌تر یعنی تأیید و پیشنهاد سریع‌تر</small></a>';
		}

		echo '</section>';

		/* slider */
		if ( self::on( 'slider' ) && Access::can( 'panel_slides' ) ) {
			echo '<div class="dcd-slider">' . Slides::render( Slides::for_panel( $uid ), (int) Settings::get( 'panel_autoplay' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
		}

		/* KPIs */
		if ( $s && self::on( 'kpis' ) ) {
			self::kpis( $s, $d );
		}

		/* action center + tracker */
		echo '<div class="dcd-two">';

		if ( self::on( 'actions' ) ) {
			self::actions( $uid, $s );
		}

		if ( self::on( 'tracker' ) ) {
			echo '<section class="dk-card dcd-tracker">';
			Account::tracker( $uid );
			echo '</section>';
		}

		echo '</div>';

		/* chart */
		if ( $s && self::on( 'chart' ) ) {
			echo '<section class="dk-card"><h3>خرید ماهانه (۱۲ ماه اخیر)</h3>' . Stats::chart( $s['months'] ) . '<p class="dcd-sub"><a href="' . esc_url( wc_get_account_endpoint_url( 'dc-stats' ) ) . '">آمار کامل ←</a></p></section>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}

		/* carousels */
		if ( Access::can( 'panel_slides' ) ) {
			$n = max( 4, (int) Settings::get( 'panel_carousel_count' ) );

			if ( self::on( 'new_products' ) ) {
				self::carousel( 'جدیدترین محصولات', wc_get_products( array( 'limit' => $n, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' ) ), 'جدید' );
			}

			if ( self::on( 'sale_products' ) ) {
				$ids = wc_get_product_ids_on_sale();
				$ids = $ids ? array_slice( $ids, 0, $n ) : array();
				self::carousel( 'تخفیف‌ها و حراج', $ids ? wc_get_products( array( 'include' => $ids, 'limit' => $n, 'status' => 'publish' ) ) : array(), 'حراج' );
			}

			if ( $s && self::on( 'reorder' ) && ! empty( $s['top'] ) ) {
				self::carousel( 'دوباره سفارش بده', wc_get_products( array( 'include' => array_keys( $s['top'] ), 'limit' => $n, 'status' => 'publish' ) ), '' );
			}
		}

		/* offers */
		self::offers( $uid );

		/* commission and company */
		echo '<div class="dcd-two">';

		if ( self::on( 'commission' ) ) {
			self::commission( $uid );
		}

		if ( self::on( 'company' ) ) {
			self::company( $uid );
		}

		echo '</div>';

		/* notices */
		if ( self::on( 'notices' ) ) {
			$list = Notices::for_user( $uid, 3 );

			if ( $list ) {
				echo '<section class="dk-card"><h3>آخرین اعلان‌ها</h3><ul class="dcp-list">';

				foreach ( $list as $p ) {
					$url = get_post_meta( $p->ID, '_dc_url', true );
					echo '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' : '' ) . esc_html( $p->post_title ) . ( $url ? '</a>' : '' ) . '<small>' . esc_html( human_time_diff( strtotime( $p->post_date_gmt . ' UTC' ) ) ) . ' پیش</small></li>';
				}

				echo '</ul></section>';
			}
		}

		echo '</div>';
	}

	private static function kpis( $s, $d ) {
		$delta = null === $d['delta'] ? '' : '<span class="dk-badge ' . ( $d['delta'] >= 0 ? 'dk-badge--ok' : 'dk-badge--warn' ) . '">' . ( $d['delta'] >= 0 ? '▲ ' : '▼ ' ) . esc_html( number_format_i18n( abs( $d['delta'] ) ) ) . '٪</span>';
		$tiles = array(
			array( 'wallet', 'خرید این ماه', wc_price( $d['this'] ), $delta ),
			array( 'box', 'سفارش‌های در جریان', esc_html( number_format_i18n( $s['open_orders'] ) ), '' ),
			array( 'percent', 'صرفه‌جویی با تخفیف', wc_price( $s['saved'] ), '' ),
			array( 'trend', 'میانگین هر سفارش', wc_price( $s['avg'] ), $d['gap_days'] ? '<small>هر ' . esc_html( number_format_i18n( $d['gap_days'] ) ) . ' روز یک سفارش</small>' : '' ),
		);
		echo '<div class="dcd-kpis">';

		foreach ( $tiles as $t ) {
			echo '<div class="dk-card dcd-kpi"><span class="dk-card__ico">' . self::ico( $t[0] ) . '</span><span>' . esc_html( $t[1] ) . '</span><b>' . wp_kses_post( $t[2] ) . '</b>' . wp_kses_post( $t[3] ) . '</div>';
		}

		echo '</div>';
	}

	/** Things the user should do now. Empty items never render. */
	private static function actions( $uid, $s ) {
		$items = array();
		$acct  = function ( $ep ) { return wc_get_account_endpoint_url( $ep ); };

		$unpaid = wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'pending', 'failed' ), 'limit' => 3, 'orderby' => 'date', 'order' => 'DESC' ) );

		foreach ( $unpaid as $o ) {
			$items[] = array( 'wallet', 'سفارش #' . $o->get_order_number() . ' پرداخت نشده', 'پرداخت', $o->get_checkout_payment_url() );
		}

		$ready = wc_get_orders( array( 'customer_id' => $uid, 'status' => array( 'ready' ), 'limit' => 3 ) );

		foreach ( $ready as $o ) {
			$items[] = array( 'box', 'سفارش #' . $o->get_order_number() . ' آماده تحویل است', 'جزئیات', $o->get_view_order_url() );
		}

		if ( class_exists( '\Decorchi\Connect\Requests' ) && Access::module_on( 'requests' ) ) {
			$q = get_posts( array( 'post_type' => 'dc_request', 'post_status' => 'any', 'numberposts' => 5, 'fields' => 'ids', 'meta_query' => array( 'relation' => 'AND', array( 'key' => '_dcc_user', 'value' => $uid ), array( 'key' => '_dcc_status', 'value' => 'quoted' ) ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

			if ( $q ) {
				$items[] = array( 'message', number_format_i18n( count( $q ) ) . ' استعلام قیمت‌گذاری شده منتظر تصمیم شماست', 'مشاهده', $acct( 'dc-requests' ) );
			}
		}

		if ( Helpers::is_pending( $uid ) ) {
			$items[] = array( 'clock', 'درخواست همکاری شما در حال بررسی است', 'پروفایل', $acct( 'dc-profile' ) );
		}

		if ( PartnerFields::completeness( $uid ) < 70 ) {
			$items[] = array( 'user', 'پروفایل را کامل کنید', 'ویرایش', $acct( 'dc-profile' ) );
		}

		$cid = Helpers::user_company( $uid );

		if ( $cid && Helpers::is_company_owner( $uid ) && CompanyJoin::pending_users( $cid ) ) {
			$items[] = array( 'users', 'درخواست عضویت جدید در شرکت', 'بررسی', $acct( 'dc-company' ) );
		}

		if ( Access::can( 'affiliate' ) && Referral::is_active_partner( $uid ) ) {
			$sum = Engine::summary( $uid );

			if ( $sum['min_payout'] > 0 && $sum['payable'] >= $sum['min_payout'] ) {
				$items[] = array( 'wallet', 'پورسانت قابل برداشت دارید', 'درخواست تسویه', $acct( 'affiliate' ) );
			}
		}

		echo '<section class="dk-card dcd-actions"><h3>اقدام‌های لازم</h3>';

		if ( ! $items ) {
			echo '<div class="dk-empty">' . self::ico( 'check', 'l' ) . '<b>همه‌چیز مرتب است</b><span>فعلاً کاری منتظر شما نیست.</span></div></section>';
			return;
		}

		echo '<ul class="dk-list">';

		foreach ( $items as $i ) {
			echo '<li><span class="dk-card__ico">' . self::ico( $i[0] ) . '</span><b>' . esc_html( $i[1] ) . '</b><a class="dk-btn dk-btn--sm dk-btn--primary" href="' . esc_url( $i[3] ) . '">' . esc_html( $i[2] ) . '</a></li>';
		}

		echo '</ul></section>';
	}

	/** Product carousel. */
	private static function carousel( $title, $products, $badge ) {
		if ( ! $products ) {
			return;
		}

		echo '<section class="dcd-car"><h3>' . esc_html( $title ) . '</h3><div class="dk-carousel"><div class="dk-carousel__nav"><button type="button" data-dk-prev aria-label="قبلی">' . self::ico( 'chevron-right', 's' ) . '</button><button type="button" data-dk-next aria-label="بعدی">' . self::ico( 'chevron-left', 's' ) . '</button></div><div class="dk-carousel__track">';

		foreach ( $products as $p ) {
			$img = wp_get_attachment_image_url( $p->get_image_id(), 'woocommerce_thumbnail' );
			echo '<div class="dk-carousel__item"><a class="dk-pcard" href="' . esc_url( get_permalink( $p->get_id() ) ) . '"><span class="dk-pcard__img">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">' : '' ) . ( $badge ? '<span class="dk-badge">' . esc_html( $badge ) . '</span>' : '' ) . '</span><b>' . esc_html( $p->get_name() ) . '</b><span class="dk-pcard__price">' . wp_kses_post( $p->get_price_html() ) . '</span></a></div>';
		}

		echo '</div></div></section>';
	}

	private static function offers( $uid ) {
		if ( ! Access::can( 'offers' ) ) {
			return;
		}

		$rules = Rules::for_user( $uid );

		if ( ! $rules ) {
			return;
		}

		echo '<section class="dcd-offers"><h3>پیشنهادهای ویژه شما</h3><div class="dcd-offers__grid">';

		foreach ( array_slice( $rules, 0, 3 ) as $r ) {
			echo '<div class="dk-card"><span class="dk-card__ico">' . self::ico( 'percent' ) . '</span><h3>' . esc_html( $r['label'] ) . '</h3><p>' . esc_html( Rules::describe( $r ) ) . '</p>' . ( $r['end'] ? '<small>تا ' . esc_html( mysql2date( get_option( 'date_format' ), $r['end'] ) ) . '</small>' : '' ) . '</div>';
		}

		echo '</div></section>';
	}

	private static function commission( $uid ) {
		if ( ! Access::can( 'affiliate' ) || ! Referral::is_active_partner( $uid ) ) {
			return;
		}

		$sum = Engine::summary( $uid );
		$url = Referral::url( $uid, wc_get_page_permalink( 'shop' ) );

		echo '<section class="dk-card dcd-comm"><h3>پورسانت شما</h3><div class="dcd-comm__row"><div><span>قابل برداشت</span><b>' . wp_kses_post( wc_price( $sum['payable'] ) ) . '</b></div><div><span>در انتظار</span><b>' . wp_kses_post( wc_price( $sum['pending'] ) ) . '</b></div><div><span>فروش ' . esc_html( $sum['period_label'] ) . '</span><b>' . wp_kses_post( wc_price( $sum['volume'] ) ) . '</b></div></div><div class="dk-btn-group"><button type="button" class="dk-btn dk-btn--sm" data-dk-copy="' . esc_attr( $url ) . '" data-dk-done="لینک کپی شد">' . self::ico( 'copy', 's' ) . ' کپی لینک معرفی</button><a class="dk-btn dk-btn--sm dk-btn--primary" href="' . esc_url( wc_get_account_endpoint_url( 'affiliate' ) ) . '">جزئیات پورسانت</a></div></section>';
	}

	private static function company( $uid ) {
		$cid = Helpers::user_company( $uid );

		if ( ! $cid || ! Access::can( 'company_panel' ) ) {
			return;
		}

		$members = Helpers::company_members( $cid );
		echo '<section class="dk-card dcd-comp"><h3>' . esc_html( get_the_title( $cid ) ) . '</h3><p>' . esc_html( number_format_i18n( count( $members ) ) ) . ' عضو</p>';

		if ( Helpers::is_company_owner( $uid ) ) {
			$a = Stats::aggregate( $members );
			$d = Stats::derived( $a );
			echo '<div class="dcd-comm__row"><div><span>خرید شرکت این ماه</span><b>' . wp_kses_post( wc_price( $d['this'] ) ) . '</b></div><div><span>سفارش‌های در جریان</span><b>' . esc_html( number_format_i18n( $a['open_orders'] ) ) . '</b></div></div>';
		}

		echo '<a class="dk-btn dk-btn--sm" href="' . esc_url( wc_get_account_endpoint_url( 'dc-company' ) ) . '">بخش شرکت</a></section>';
	}
}
