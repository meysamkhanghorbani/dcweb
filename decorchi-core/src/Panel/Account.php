<?php
namespace Decorchi\Core\Panel;

use Decorchi\Core\Helpers;
use Decorchi\Core\Notices\Notices;
use Decorchi\Core\Pricing\Rules;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/** My Account integration: endpoints, menu, orders manager, stats, offers, notices, company, appearance. */
class Account {

	/** endpoint => module key */
	const ENDPOINTS = array(
		'dc-orders'  => 'orders',
		'dc-stats'   => 'stats',
		'dc-offers'  => 'offers',
		'dc-notices' => 'notices',
		'dc-company' => 'company',
		'dc-profile' => 'profile',
	);

	public static function init() {
		Stats::init();
		add_filter( 'woocommerce_get_query_vars', array( __CLASS__, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 20 );
		foreach ( array_keys( self::ENDPOINTS ) as $ep ) {
			add_action( 'woocommerce_account_' . $ep . '_endpoint', array( __CLASS__, 'render_' . str_replace( '-', '_', $ep ) ) );
			add_filter( 'woocommerce_endpoint_' . $ep . '_title', array( __CLASS__, 'title' ), 10, 2 );
		}
		add_action( 'woocommerce_account_dashboard', array( __CLASS__, 'dashboard' ), 10 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_head', array( __CLASS__, 'appearance_css' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'export' ) );
	}

	private static function enabled( $mod ) {
		return in_array( $mod, (array) Settings::get( 'modules' ), true );
	}

	public static function query_vars( $vars ) {
		foreach ( array_keys( self::ENDPOINTS ) as $ep ) {
			$vars[ $ep ] = $ep;
		}
		return $vars;
	}

	public static function title( $title, $endpoint = '' ) {
		$map = array(
			'dc-orders'  => __( 'My orders', 'decorchi-core' ),
			'dc-stats'   => __( 'Statistics', 'decorchi-core' ),
			'dc-offers'  => __( 'My offers', 'decorchi-core' ),
			'dc-notices' => __( 'Notifications', 'decorchi-core' ),
			'dc-company' => __( 'Company', 'decorchi-core' ),
			'dc-profile' => __( 'Profile', 'decorchi-core' ),
		);
		global $wp;
		foreach ( $map as $ep => $label ) {
			if ( isset( $wp->query_vars[ $ep ] ) ) {
				return $label;
			}
		}
		return $title;
	}

	public static function menu( $items ) {
		$uid    = get_current_user_id();
		$unread = $uid ? Notices::unread_count( $uid ) : 0;
		$custom = array(
			'dc-orders'  => __( 'My orders', 'decorchi-core' ),
			'dc-stats'   => __( 'Statistics', 'decorchi-core' ),
			'dc-offers'  => __( 'My offers', 'decorchi-core' ),
			'dc-notices' => __( 'Notifications', 'decorchi-core' ) . ( $unread ? ' (' . $unread . ')' : '' ),
			'dc-company' => __( 'Company', 'decorchi-core' ),
			'dc-profile' => __( 'Profile', 'decorchi-core' ),
		);
		foreach ( self::ENDPOINTS as $ep => $mod ) {
			if ( ! self::enabled( $mod ) || ( 'company' === $mod && ! Helpers::user_company( $uid ) && ! \Decorchi\Core\Domain\CompanyJoin::enabled() ) || ( 'company' === $mod && ! \Decorchi\Core\Domain\Access::module_on( 'companies' ) ) || ( 'stats' === $mod && ! \Decorchi\Core\Domain\Access::can( 'stats' ) ) || ( 'offers' === $mod && ! \Decorchi\Core\Domain\Access::can( 'offers' ) ) ) {
				unset( $custom[ $ep ] );
			}
		}
		$out = array();
		foreach ( $items as $k => $label ) {
			if ( 'orders' === $k && isset( $custom['dc-orders'] ) ) {
				continue;
			}
			$out[ $k ] = $label;
			if ( 'dashboard' === $k ) {
				$out = array_merge( $out, $custom );
			}
		}
		return $out;
	}

	public static function assets() {
		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			wp_enqueue_style( 'dccore-panel', DCCORE_URL . 'assets/panel.css', array(), DCCORE_VERSION );
		}
	}

	/* ---------- appearance ---------- */

	private static function ui( $k, $d ) {
		$v = is_user_logged_in() ? get_user_meta( get_current_user_id(), $k, true ) : '';
		return $v ? $v : $d;
	}

	public static function body_class( $c ) {
		if ( function_exists( 'is_account_page' ) && is_account_page() && is_user_logged_in() && Settings::get( 'appearance' ) ) {
			$c[] = 'dc-mode-' . sanitize_html_class( self::ui( 'dc_ui_mode', 'auto' ) );
			$c[] = 'dc-accent-' . sanitize_html_class( self::ui( 'dc_ui_accent', 'green' ) );
			$c[] = 'dc-density-' . sanitize_html_class( self::ui( 'dc_ui_density', 'comfortable' ) );
		}
		return $c;
	}

	/** Variables are scoped to the account area only, so header and footer keep the brand look. */
	public static function appearance_css() {
		if ( ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_user_logged_in() || ! Settings::get( 'appearance' ) ) {
			return;
		}
		$dark = '--dc-ground:#0B1417;--dc-surface:#12222A;--dc-ink:#E8F3F2;--dc-muted:#9FB8B6;--dc-line:#27414A;--dc-soft:#1B2F37;--dc-on-primary:#072A1E;';
		$css  = '.dc-accent-ocean.woocommerce-account .woocommerce{--dc-primary:#0B6E7A;--dc-accent:#5FD4B8}'
			. '.dc-accent-ink.woocommerce-account .woocommerce{--dc-primary:#072A1E;--dc-accent:#8FD9B8}'
			. '.dc-accent-sunset.woocommerce-account .woocommerce{--dc-primary:#9A3412;--dc-accent:#FDBA74}'
			. '.dc-mode-dark.woocommerce-account .woocommerce{' . $dark . '}'
			. '@media (prefers-color-scheme:dark){.dc-mode-auto.woocommerce-account .woocommerce{' . $dark . '}}'
			. '.woocommerce-account .woocommerce{background:var(--dc-ground);border-radius:24px;padding:20px}'
			. '.dc-density-compact.woocommerce-account .woocommerce{--dcp-pad:12px;--dcp-gap:10px}';
		echo '<style id="dccore-appearance">' . $css . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/* ---------- dashboard ---------- */

	public static function dashboard() {
		if ( Dashboard::enabled() ) {
			Dashboard::render();
			return;
		}

		$uid     = get_current_user_id();
		$u       = wp_get_current_user();
		$partner = Helpers::is_partner( $uid );
		$art     = function_exists( 'decorchi_art_file' ) ? decorchi_art_file( 'clock-arch' ) : '';
		echo '<div class="dcp-bento">';

		echo '<section class="dcp-t dcp-hi"><div><span class="dcp-chip">' . esc_html( $partner ? __( 'Partner', 'decorchi-core' ) : __( 'Customer', 'decorchi-core' ) ) . '</span><h2>' . esc_html( sprintf( /* translators: %s: name */ __( 'Hello %s', 'decorchi-core' ), $u->display_name ) ) . '</h2><p>' . esc_html__( 'Your orders, offers and notices in one place.', 'decorchi-core' ) . '</p><a class="button alt" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'Browse the shop', 'decorchi-core' ) . '</a></div>' . ( $art ? '<span class="dcp-art" aria-hidden="true">' . $art . '</span>' : '' ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- theme art file.

		$links = array(
			'dc-orders' => __( 'My orders', 'decorchi-core' ),
			'dc-offers' => __( 'Offers', 'decorchi-core' ),
			'dc-profile' => __( 'Profile', 'decorchi-core' ),
		);
		echo '<section class="dcp-t dcp-qa"><h3>' . esc_html__( 'Quick links', 'decorchi-core' ) . '</h3><div>';
		foreach ( $links as $ep => $label ) {
			if ( self::enabled_endpoint( $ep ) ) {
				echo '<a class="dcp-pill" href="' . esc_url( wc_get_account_endpoint_url( $ep ) ) . '">' . esc_html( $label ) . '</a>';
			}
		}
		echo '</div></section>';

		if ( self::enabled( 'stats' ) ) {
			$s = Stats::for_user( $uid );
			foreach ( array(
				array( __( 'Orders', 'decorchi-core' ), number_format_i18n( $s['orders'] ) ),
				array( __( 'Total purchases', 'decorchi-core' ), wc_price( $s['total'] ) ),
				array( __( 'Average order', 'decorchi-core' ), wc_price( $s['avg'] ) ),
				array( __( 'Saved with discounts', 'decorchi-core' ), wc_price( $s['saved'] ) ),
			) as $x ) {
				echo '<div class="dcp-t dcp-k"><span>' . esc_html( $x[0] ) . '</span><b>' . wp_kses_post( $x[1] ) . '</b></div>';
			}
		}

		self::tracker( $uid );

		if ( self::enabled( 'stats' ) && isset( $s ) ) {
			echo '<section class="dcp-t dcp-ch"><h3>' . esc_html__( 'Monthly spend', 'decorchi-core' ) . '</h3>' . Stats::chart( $s['months'] ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		if ( self::enabled( 'notices' ) ) {
			$n = Notices::for_user( $uid, 3 );
			if ( $n ) {
				echo '<section class="dcp-t dcp-nt"><h3>' . esc_html__( 'Latest', 'decorchi-core' ) . '</h3><ul class="dcp-list">';
				foreach ( $n as $p ) {
					$url = get_post_meta( $p->ID, '_dc_url', true );
					echo '<li>' . ( $url ? '<a href="' . esc_url( $url ) . '">' : '' ) . esc_html( $p->post_title ) . ( $url ? '</a>' : '' ) . '<small>' . esc_html( human_time_diff( strtotime( $p->post_date_gmt . ' UTC' ) ) ) . '</small></li>';
				}
				echo '</ul></section>';
			}
		}
		echo '</div>';
	}

	private static function enabled_endpoint( $ep ) {
		$map = array( 'dc-orders' => 'orders', 'dc-offers' => 'offers', 'dc-profile' => 'profile' );
		return ! isset( $map[ $ep ] ) || self::enabled( $map[ $ep ] );
	}

	/** Progress of the latest order through the workshop statuses. */
	public static function tracker( $uid ) {
		$orders = wc_get_orders( array( 'customer_id' => (int) $uid, 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_keys( wc_get_order_statuses() ) ) );
		echo '<section class="dcp-t dcp-tr"><h3>' . esc_html__( 'Latest order', 'decorchi-core' ) . '</h3>';
		if ( ! $orders ) {
			echo '<p class="dcp-empty">' . esc_html__( 'No orders yet.', 'decorchi-core' ) . '</p></section>';
			return;
		}
		$o     = $orders[0];
		$flow  = array( 'processing', 'in-production', 'packing', 'ready', 'completed' );
		$st    = $o->get_status();
		$cur   = 'preorder' === $st ? 0 : array_search( $st, $flow, true );
		$stop  = in_array( $st, array( 'cancelled', 'failed', 'refunded' ), true );
		echo '<p class="dcp-tr__h"><a href="' . esc_url( $o->get_view_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a> ' . self::status_badge( $st ) . '<small>' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</small></p>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! $stop && false !== $cur ) {
			echo '<ol class="dcp-steps">';
			foreach ( $flow as $i => $f ) {
				echo '<li class="' . ( $i < $cur ? 'is-done' : ( $i === $cur ? 'is-now' : '' ) ) . '"><i></i><span>' . esc_html( wc_get_order_status_name( $f ) ) . '</span></li>';
			}
			echo '</ol>';
		}
		echo '</section>';
	}

	private static function cards( $s ) {
		$c = array(
			array( __( 'Orders', 'decorchi-core' ), number_format_i18n( $s['orders'] ) ),
			array( __( 'Total purchases', 'decorchi-core' ), wc_price( $s['total'] ) ),
			array( __( 'Average order', 'decorchi-core' ), wc_price( $s['avg'] ) ),
			array( __( 'Saved with discounts', 'decorchi-core' ), wc_price( $s['saved'] ) ),
		);
		echo '<div class="dcp-cards">';
		foreach ( $c as $x ) {
			echo '<div class="dcp-stat"><span>' . esc_html( $x[0] ) . '</span><b>' . wp_kses_post( $x[1] ) . '</b></div>';
		}
		echo '</div>';
	}

	/* ---------- orders ---------- */

	private static function status_badge( $status ) {
		return '<span class="dcp-badge dcp-st-' . esc_attr( $status ) . '">' . esc_html( wc_get_order_status_name( $status ) ) . '</span>';
	}

	public static function render_dc_orders() {
		$uid   = get_current_user_id();
		$sts   = array_map( function ( $k ) { return str_replace( 'wc-', '', $k ); }, array_keys( wc_get_order_statuses() ) );
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$st    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$from  = isset( $_GET['from'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', wp_unslash( $_GET['from'] ) ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
		$to    = isset( $_GET['to'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', wp_unslash( $_GET['to'] ) ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
		$num   = isset( $_GET['num'] ) ? absint( Helpers::digits( wp_unslash( $_GET['num'] ) ) ) : 0;
		$pg    = isset( $_GET['pg'] ) ? max( 1, absint( $_GET['pg'] ) ) : 1;
		// phpcs:enable
		$per   = (int) Settings::get( 'orders_per_page' );
		$base  = wc_get_account_endpoint_url( 'dc-orders' );

		echo '<form class="dcp-filter" method="get" action="' . esc_url( $base ) . '"><select name="status" aria-label="' . esc_attr__( 'Status', 'decorchi-core' ) . '"><option value="">' . esc_html__( 'All statuses', 'decorchi-core' ) . '</option>';
		foreach ( $sts as $s ) {
			echo '<option value="' . esc_attr( $s ) . '"' . selected( $st, $s, false ) . '>' . esc_html( wc_get_order_status_name( $s ) ) . '</option>';
		}
		echo '</select><input type="date" name="from" value="' . esc_attr( $from ) . '" aria-label="' . esc_attr__( 'From', 'decorchi-core' ) . '"><input type="date" name="to" value="' . esc_attr( $to ) . '" aria-label="' . esc_attr__( 'To', 'decorchi-core' ) . '"><input type="text" name="num" inputmode="numeric" placeholder="' . esc_attr__( 'Order number', 'decorchi-core' ) . '" value="' . esc_attr( $num ? $num : '' ) . '"><button class="button" type="submit">' . esc_html__( 'Filter', 'decorchi-core' ) . '</button> <a class="dcp-link" href="' . esc_url( wp_nonce_url( add_query_arg( 'dc_export', 'orders', wc_get_page_permalink( 'myaccount' ) ), 'dc_export_orders' ) ) . '">' . esc_html__( 'Export CSV', 'decorchi-core' ) . '</a></form>';

		if ( $num ) {
			$o      = wc_get_order( $num );
			$orders = ( $o && (int) $o->get_customer_id() === $uid ) ? array( $o ) : array();
			$pages  = 1;
		} else {
			$args = array( 'customer_id' => $uid, 'limit' => $per, 'paginate' => true, 'page' => $pg, 'orderby' => 'date', 'order' => 'DESC', 'status' => $st && in_array( $st, $sts, true ) ? array( $st ) : $sts );
			if ( $from || $to ) {
				$args['date_created'] = ( $from ? $from : '1970-01-01' ) . '...' . ( $to ? $to : gmdate( 'Y-m-d' ) );
			}
			$res    = wc_get_orders( $args );
			$orders = $res->orders;
			$pages  = (int) $res->max_num_pages;
		}
		if ( ! $orders ) {
			echo '<p>' . esc_html__( 'No orders found.', 'decorchi-core' ) . '</p>';
			return;
		}
		self::orders_table( $orders, false );
		if ( $pages > 1 ) {
			echo '<nav class="dcp-pager" aria-label="' . esc_attr__( 'Pages', 'decorchi-core' ) . '">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				echo '<a class="' . ( $i === $pg ? 'is-on' : '' ) . '" href="' . esc_url( add_query_arg( array_filter( array( 'status' => $st, 'from' => $from, 'to' => $to, 'pg' => $i ) ), $base ) ) . '">' . esc_html( number_format_i18n( $i ) ) . '</a>';
			}
			echo '</nav>';
		}
	}

	private static function orders_table( $orders, $show_customer ) {
		$reorder = (array) Settings::get( 'reorder_statuses' );
		echo '<div class="dcp-scroll"><table class="dcp-table"><thead><tr><th>' . esc_html__( 'Order', 'decorchi-core' ) . '</th>' . ( $show_customer ? '<th>' . esc_html__( 'Buyer', 'decorchi-core' ) . '</th>' : '' ) . '<th>' . esc_html__( 'Date', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Status', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Items', 'decorchi-core' ) . '</th><th>' . esc_html__( 'Total', 'decorchi-core' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $orders as $o ) {
			$d = $o->get_date_created();
			echo '<tr><td><a href="' . esc_url( $o->get_view_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a></td>';
			if ( $show_customer ) {
				echo '<td>' . esc_html( $o->get_formatted_billing_full_name() ) . '</td>';
			}
			echo '<td>' . esc_html( $d ? wc_format_datetime( $d ) : '' ) . '</td><td>' . self::status_badge( $o->get_status() ) . '</td><td>' . esc_html( number_format_i18n( $o->get_item_count() ) ) . '</td><td>' . wp_kses_post( $o->get_formatted_order_total() ) . '</td><td class="dcp-actions"><a class="button" href="' . esc_url( $o->get_view_order_url() ) . '">' . esc_html__( 'View', 'decorchi-core' ) . '</a>';
			if ( ! $show_customer && in_array( $o->get_status(), $reorder, true ) ) {
				echo ' <a class="button alt" href="' . esc_url( wp_nonce_url( add_query_arg( 'order_again', $o->get_id(), wc_get_cart_url() ), 'woocommerce-order_again' ) ) . '">' . esc_html__( 'Order again', 'decorchi-core' ) . '</a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	private static function csv_cell( $v ) {
		$v = (string) $v;
		return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v;
	}

	public static function export() {
		if ( empty( $_GET['dc_export'] ) || 'orders' !== $_GET['dc_export'] || ! is_user_logged_in() ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'dc_export_orders' ) || ! self::enabled( 'orders' ) ) {
			wp_die( esc_html__( 'Link expired. Go back and try again.', 'decorchi-core' ) );
		}
		$orders = wc_get_orders( array( 'customer_id' => get_current_user_id(), 'limit' => 1000, 'orderby' => 'date', 'order' => 'DESC', 'status' => array_keys( wc_get_order_statuses() ) ) );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="orders-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fputcsv( $out, array( 'order', 'date', 'status', 'total', 'currency', 'items' ) );
		foreach ( $orders as $o ) {
			$items = array();
			foreach ( $o->get_items() as $it ) {
				$items[] = $it->get_name() . ' x' . $it->get_quantity();
			}
			$d = $o->get_date_created();
			fputcsv( $out, array( $o->get_order_number(), $d ? $d->date( 'Y-m-d H:i' ) : '', wc_get_order_status_name( $o->get_status() ), $o->get_total(), $o->get_currency(), self::csv_cell( implode( ' | ', $items ) ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/* ---------- stats ---------- */

	private static function stats_view( $s ) {
		$d = Stats::derived( $s );
		echo '<div class="dcs-stats">';
		self::cards( $s );

		echo '<div class="dcd-kpis">';
		$tiles = array(
			array( 'خرید این ماه', wc_price( $d['this'] ), null === $d['delta'] ? 'ماه قبل: ' . wp_strip_all_tags( wc_price( $d['prev'] ) ) : ( ( $d['delta'] >= 0 ? '▲ ' : '▼ ' ) . number_format_i18n( abs( $d['delta'] ) ) . '٪ نسبت به ماه قبل' ) ),
			array( 'جمع ۱۲ ماه اخیر', wc_price( $d['year'] ), '' ),
			array( 'تعداد کالای خریداری‌شده', esc_html( number_format_i18n( $s['items'] ) ), '' ),
			array( 'فاصله میانگین سفارش‌ها', $d['gap_days'] ? esc_html( number_format_i18n( $d['gap_days'] ) ) . ' روز' : '—', '' ),
		);
		foreach ( $tiles as $t ) {
			echo '<div class="dk-card dcd-kpi"><span>' . esc_html( $t[0] ) . '</span><b>' . wp_kses_post( $t[1] ) . '</b>' . ( $t[2] ? '<small>' . esc_html( $t[2] ) . '</small>' : '' ) . '</div>';
		}
		echo '</div>';

		echo '<section class="dcp-card"><h3>' . esc_html__( 'Monthly spend', 'decorchi-core' ) . '</h3>' . Stats::chart( $s['months'] ) . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput

		echo '<div class="dcd-two">';
		echo '<section class="dcp-card"><h3>خرید به تفکیک دسته</h3>';

		if ( $d['cats'] ) {
			$colors = array( '#0B5561', '#5FD4B8', '#C79A6B', '#7A9E9F', '#B3261E', '#8C979B' );
			echo '<div class="dcs-split">' . Stats::donut( $d['cats'] ) . '<ul class="dcs-bars">'; // phpcs:ignore WordPress.Security.EscapeOutput
			$i = 0;
			foreach ( $d['cats'] as $c ) {
				echo '<li><span><b>' . esc_html( $c['name'] ) . '</b><em>' . esc_html( number_format_i18n( $c['share'] ) ) . '٪</em></span><div class="bar"><i style="--w:' . (int) $c['share'] . '%;background:' . esc_attr( $colors[ $i % 6 ] ) . '"></i></div></li>';
				++$i;
			}
			echo '</ul></div>';
		} else {
			echo '<p>' . esc_html__( 'No data yet.', 'decorchi-core' ) . '</p>';
		}

		echo '</section><section class="dcp-card"><h3>' . esc_html__( 'Orders by status', 'decorchi-core' ) . '</h3>';
		if ( $s['status'] ) {
			echo '<ul class="dcp-list">';
			foreach ( $s['status'] as $k => $n ) {
				echo '<li>' . self::status_badge( $k ) . '<b>' . esc_html( number_format_i18n( $n ) ) . '</b></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No data yet.', 'decorchi-core' ) . '</p>';
		}
		echo '</section></div>';

		echo '<section class="dcp-card"><h3>' . esc_html__( 'Most purchased', 'decorchi-core' ) . '</h3>';
		if ( $s['top'] ) {
			$max = max( 1, max( wp_list_pluck( $s['top'], 'qty' ) ) );
			echo '<ul class="dcs-bars">';
			foreach ( $s['top'] as $t ) {
				echo '<li><span><b>' . esc_html( $t['name'] ) . '</b><em>' . esc_html( number_format_i18n( $t['qty'] ) ) . '</em></span><div class="bar"><i style="--w:' . (int) round( $t['qty'] / $max * 100 ) . '%"></i></div></li>';
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No data yet.', 'decorchi-core' ) . '</p>';
		}
		echo '</section></div>';
	}

	public static function render_dc_stats() {
		self::stats_view( Stats::for_user( get_current_user_id() ) );
	}

	/* ---------- offers ---------- */

	public static function render_dc_offers() {
		$uid = get_current_user_id();
		if ( Helpers::is_partner( $uid ) ) {
			$dpd = (float) Settings::get( 'partner_default_discount' );
			echo '<div class="woocommerce-message">' . esc_html__( 'You are an approved partner: partner prices are shown across the shop.', 'decorchi-core' ) . ( $dpd > 0 ? ' ' . esc_html( sprintf( /* translators: %s: percent */ __( 'Base partner discount: %s%%.', 'decorchi-core' ), rtrim( rtrim( number_format( $dpd, 2 ), '0' ), '.' ) ) ) : '' ) . '</div>';
		}
		$rules = Rules::for_user( $uid );
		if ( ! $rules ) {
			echo '<p>' . esc_html__( 'No active offers right now.', 'decorchi-core' ) . '</p>';
			return;
		}
		echo '<div class="dcp-grid">';
		foreach ( $rules as $r ) {
			echo '<section class="dcp-card dcp-offer"><h3>' . esc_html( $r['label'] ) . '</h3><p>' . esc_html( Rules::describe( $r ) ) . '</p>';
			if ( $r['end'] ) {
				/* translators: %s: date */
				echo '<small>' . esc_html( sprintf( __( 'Valid until %s', 'decorchi-core' ), mysql2date( get_option( 'date_format' ), $r['end'] ) ) ) . '</small>';
			}
			echo '</section>';
		}
		echo '</div>';
	}

	/* ---------- notices ---------- */

	public static function render_dc_notices() {
		$uid  = get_current_user_id();
		$seen = (int) get_user_meta( $uid, 'dc_notices_seen', true );
		$list = Notices::for_user( $uid, 30 );
		if ( ! $list ) {
			echo '<p>' . esc_html__( 'No notifications yet.', 'decorchi-core' ) . '</p>';
		} else {
			echo '<ul class="dcp-feed">';
			foreach ( $list as $p ) {
				$url = get_post_meta( $p->ID, '_dc_url', true );
				$new = strtotime( $p->post_date_gmt . ' UTC' ) > $seen;
				echo '<li class="' . ( $new ? 'is-new' : '' ) . '"><div><b>' . esc_html( $p->post_title ) . '</b>' . ( $p->post_content ? '<p>' . wp_kses_post( wp_trim_words( $p->post_content, 40 ) ) . '</p>' : '' ) . '<small>' . esc_html( human_time_diff( strtotime( $p->post_date_gmt . ' UTC' ) ) ) . '</small></div>' . ( $url ? '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Open', 'decorchi-core' ) . '</a>' : '' ) . '</li>';
			}
			echo '</ul>';
		}
		Notices::mark_seen( $uid );
	}

	/* ---------- company ---------- */

	public static function render_dc_company() {
		$uid = get_current_user_id();
		$cid = Helpers::user_company( $uid );

		if ( ! $cid ) {
			echo '<p>' . esc_html__( 'You are not linked to a company.', 'decorchi-core' ) . '</p>';
			\Decorchi\Core\Domain\CompanyJoin::join_form();
			return;
		}

		$g = function ( $k ) use ( $cid ) { return (string) get_post_meta( $cid, $k, true ); };
		$terms = \Decorchi\Core\Domain\PartnerFields::terms();
		echo '<section class="dcp-card"><h3>' . esc_html( get_the_title( $cid ) ) . '</h3><ul class="dcp-list">';
		foreach ( array( 'آدرس' => $g( '_dc_address' ), 'شهر' => $g( '_dc_city' ), 'تلفن' => $g( '_dc_phone' ), 'مسئول خرید' => $g( '_dc_contact' ), 'شرایط پرداخت' => isset( $terms[ $g( '_dc_terms' ) ] ) ? $terms[ $g( '_dc_terms' ) ] : '' ) as $l => $v ) {
			if ( '' !== $v ) {
				echo '<li><span>' . esc_html( $l ) . '</span><b>' . esc_html( $v ) . '</b></li>';
			}
		}
		echo '</ul></section>';

		if ( ! Helpers::is_company_owner( $uid ) ) {
			echo '<p>' . esc_html__( 'Company-wide orders are visible to the company admin.', 'decorchi-core' ) . '</p>';
			return;
		}

		\Decorchi\Core\Domain\CompanyJoin::owner_box( $cid );

		$members = Helpers::company_members( $cid );
		self::stats_view( Stats::aggregate( $members ) );

		echo '<h3>اعضا و خرید هرکدام</h3><div class="dcp-scroll"><table class="dcp-table"><thead><tr><th>عضو</th><th>سفارش</th><th>جمع خرید</th><th>خرید این ماه</th></tr></thead><tbody>';
		foreach ( $members as $m ) {
			$u = get_userdata( $m );
			$s = Stats::for_user( $m );
			$d = Stats::derived( $s );
			if ( $u ) {
				echo '<tr><td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( number_format_i18n( $s['orders'] ) ) . '</td><td>' . wp_kses_post( wc_price( $s['total'] ) ) . '</td><td>' . wp_kses_post( wc_price( $d['this'] ) ) . '</td></tr>';
			}
		}
		echo '</tbody></table></div>';

		$orders = array();
		foreach ( $members as $m ) {
			$orders = array_merge( $orders, wc_get_orders( array( 'customer_id' => $m, 'limit' => 10, 'orderby' => 'date', 'order' => 'DESC' ) ) );
		}
		usort( $orders, function ( $a, $b ) { return $b->get_date_created()->getTimestamp() <=> $a->get_date_created()->getTimestamp(); } );
		echo '<h3>' . esc_html__( 'Recent company orders', 'decorchi-core' ) . '</h3>';
		if ( $orders ) {
			self::orders_table( array_slice( $orders, 0, 20 ), true );
		}
	}

	public static function render_dc_profile() {
		Profile::render();
	}
}
