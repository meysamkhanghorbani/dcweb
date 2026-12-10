<?php
/**
 * Step-by-step installer driven by AJAX (one product per request, so nothing times out).
 *
 * @package DecorchiStarter
 */

defined( 'ABSPATH' ) || exit;

class Decorchi_Starter_Installer {

	const SAMPLE_PRICE = 100000;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 30 );
		add_action( 'wp_ajax_dcs_step', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_notices', array( __CLASS__, 'price_notice' ) );
	}

	public static function menu() {
		$t = 'راه‌اندازی سریع';
		if ( ! empty( $GLOBALS['admin_page_hooks']['decorchi'] ) ) {
			add_submenu_page( 'decorchi', $t, $t, 'manage_options', 'decorchi-starter', array( __CLASS__, 'render' ) );
		} else {
			add_menu_page( $t, 'دکورچی', 'manage_options', 'decorchi-starter', array( __CLASS__, 'render' ), 'dashicons-store', 53 );
		}
	}

	public static function products() {
		$j = json_decode( (string) file_get_contents( DCS_DIR . 'data/products.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return is_array( $j ) ? $j : array();
	}

	public static function cats() {
		return array(
			'clocks'   => array( 'ساعت', 'clocks' ),
			'light'    => array( 'جاشمعی و نور', 'light-candles' ),
			'planters' => array( 'گلدان و گیاه', 'planters' ),
			'wall'     => array( 'دیوارکوب و تابلو', 'wall-art' ),
			'stickers' => array( 'استیکر دیواری', 'wall-stickers' ),
			'boxes'    => array( 'جعبه و پذیرایی', 'serving-boxes' ),
			'gifts'    => array( 'مجسمه و هدیه', 'gifts' ),
		);
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$n = count( self::products() );
		echo '<div class="wrap"><h1>راه‌اندازی سریع دکورچی</h1><div dir="rtl" style="max-width:760px">';
		echo '<p>با یک کلیک این موارد ساخته می‌شود: دسته‌بندی‌ها، <b>' . esc_html( $n ) . ' محصول از کاتالوگ</b> با عکس، عکس‌های صفحه اول، صفحه‌ها (درباره ما، تماس، استعلام، همکاری)، منو و تنظیمات پایه. اجرای دوباره، موارد موجود را تکرار نمی‌کند.</p>';
		echo '<div class="notice notice-warning inline"><p><b>مهم:</b> قیمت همه محصولات نمونه است (' . esc_html( number_format_i18n( self::SAMPLE_PRICE ) ) . ') تا سبد خرید قابل تست باشد. قبل از انتشار واقعی همه را ویرایش کنید.</p></div>';
		$has_photos = is_dir( DCS_DIR . 'assets/products' ) && glob( DCS_DIR . 'assets/products/*.jpg' );
		echo '<form id="dcs-form"><p><label><input type="checkbox" name="site" checked> نام و توضیح سایت، آدرس‌های زیبا و منطقه زمانی تهران</label><br><label><input type="checkbox" name="currency" checked> واحد پول تومان (بدون اعشار)</label><br><label><input type="checkbox" name="pages" checked> ساخت صفحه‌ها، منو و تنظیم صفحه اول</label>' . ( $has_photos ? '<br><label><input type="checkbox" name="photos"> بارگذاری عکس‌های کاتالوگ برای محصولات (پیش‌فرض خاموش؛ بدون عکس، تصویرسازی برداری نمایش داده می‌شود)</label>' : '' ) . '</p>';
		echo '<p><button type="submit" class="button button-primary button-hero" id="dcs-go">شروع ساخت محتوای نمونه</button></p></form>';
		echo '<div id="dcs-bar" style="display:none;height:14px;background:#dcdcde;border-radius:7px;overflow:hidden"><i style="display:block;height:100%;width:0;background:#0B6B47;transition:width .3s"></i></div><p id="dcs-msg" role="status"></p><ul id="dcs-log" style="max-height:240px;overflow:auto;font-size:12px"></ul></div></div>';
		wp_enqueue_script( 'dcs-starter', DCS_URL . 'assets/starter.js', array(), DCS_VERSION, true );
		wp_localize_script( 'dcs-starter', 'dcsCfg', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'dcs_step' ), 'total' => self::total() ) );
	}

	public static function total() {
		return 3 + count( self::products() ) + 1;
	}

	public static function price_notice() {
		$s = get_current_screen();
		if ( ! $s || ! in_array( $s->id, array( 'edit-product', 'toplevel_page_decorchi-starter' ), true ) ) {
			return;
		}
		$q = new WP_Query( array( 'post_type' => 'product', 'post_status' => 'any', 'meta_key' => '_dcs_sample', 'meta_value' => '1', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		if ( $q->have_posts() ) {
			echo '<div class="notice notice-warning"><p dir="rtl">قیمت محصولات نمونه دکورچی هنوز ' . esc_html( number_format_i18n( self::SAMPLE_PRICE ) ) . ' است. قیمت واقعی را وارد کنید (ویرایش سریع یا ورود/خروج CSV ووکامرس).</p></div>';
		}
	}

	public static function ajax() {
		check_ajax_referer( 'dcs_step', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'msg' => 'Not allowed' ), 403 );
		}
		@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$step = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 0;
		$opts = array(
			'site'     => ! empty( $_POST['site'] ),
			'currency' => ! empty( $_POST['currency'] ),
			'pages'    => ! empty( $_POST['pages'] ),
			'photos'   => ! empty( $_POST['photos'] ),
		);
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		try {
			$prods = self::products();
			$total = self::total();
			if ( 0 === $step ) {
				$msg = self::step_settings( $opts );
			} elseif ( 1 === $step ) {
				$msg = self::step_categories();
			} elseif ( 2 === $step ) {
				$msg = 'صفحه اول با تصویرسازی برداری ساخته می‌شود؛ عکس لازم نیست';
			} elseif ( $step < 3 + count( $prods ) ) {
				$msg = self::step_product( $prods[ $step - 3 ], $opts['photos'] );
			} else {
				$msg = self::step_pages( $opts );
			}
		} catch ( \Throwable $e ) {
			wp_send_json_error( array( 'msg' => $e->getMessage() ) );
		}
		wp_send_json_success( array( 'msg' => $msg, 'next' => $step + 1, 'done' => $step + 1 >= $total ) );
	}

	/* ---------- steps ---------- */

	private static function step_settings( $o ) {
		if ( $o['site'] ) {
			update_option( 'blogname', 'دکورچی' );
			update_option( 'blogdescription', 'تولیدکننده تخصصی محصولات دکوراتیو و هدایای سازمانی' );
			update_option( 'timezone_string', 'Asia/Tehran' );
			if ( '' === (string) get_option( 'permalink_structure' ) ) {
				update_option( 'permalink_structure', '/%postname%/' );
				update_option( 'dccore_flush', 1 );
			}
		}
		set_theme_mod( 'decorchi_phone', '02165149600 | 09308880770' );
		set_theme_mod( 'decorchi_address', 'ملارد، تهران' );
		set_theme_mod( 'decorchi_social_instagram', 'https://www.instagram.com/decorchi_ir/' );
		set_theme_mod( 'decorchi_footer_text', 'تولیدکننده تخصصی محصولات دکوراتیو و هدایای سازمانی، تبلیغاتی و شخصی' );
		if ( $o['currency'] && array_key_exists( 'IRT', get_woocommerce_currencies() ) ) {
			update_option( 'woocommerce_currency', 'IRT' );
			update_option( 'woocommerce_price_num_decimals', 0 );
			update_option( 'woocommerce_price_thousand_sep', ',' );
		}
		flush_rewrite_rules( false );
		return 'تنظیمات پایه انجام شد';
	}

	private static function step_categories() {
		$map = (array) get_option( 'dcs_cats', array() );
		foreach ( self::cats() as $key => $c ) {
			$t = term_exists( $c[1], 'product_cat' );
			if ( ! $t ) {
				$t = wp_insert_term( $c[0], 'product_cat', array( 'slug' => $c[1] ) );
			}
			if ( ! is_wp_error( $t ) ) {
				$map[ $key ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
			}
		}
		update_option( 'dcs_cats', $map, false );
		return 'دسته‌بندی‌ها ساخته شد';
	}

	private static function sideload( $file, $parent = 0, $title = '' ) {
		$src = DCS_DIR . $file;
		if ( ! is_readable( $src ) ) {
			return 0;
		}
		$tmp = wp_tempnam( basename( $file ) );
		if ( ! copy( $src, $tmp ) ) {
			return 0;
		}
		$id = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), $parent, $title );
		if ( is_wp_error( $id ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return 0;
		}
		return (int) $id;
	}

	private static function step_home_images() {
		$map = (array) get_option( 'dcs_images', array() );
		$n   = 0;
		foreach ( array( 'hero1', 'hero2', 'hero3', 'gift1', 'gift2', 'gift3', 'process', 'calligraphy', 'bear', 'lamp' ) as $k ) {
			if ( empty( $map[ $k ] ) || ! wp_attachment_is_image( $map[ $k ] ) ) {
				$id = self::sideload( 'assets/home/' . $k . '.jpg', 0, 'decorchi-' . $k );
				if ( $id ) {
					$map[ $k ] = $id;
					++$n;
				}
			}
		}
		update_option( 'dcs_images', $map, false );
		return $n . ' عکس صفحه اول بارگذاری شد';
	}

	private static function step_product( $p, $photos = false ) {
		if ( wc_get_product_id_by_sku( $p['code'] ) ) {
			return $p['title'] . ' (قبلاً ساخته شده)';
		}
		$cats = (array) get_option( 'dcs_cats', array() );
		$pr   = new WC_Product_Simple();
		$pr->set_name( $p['title'] );
		$pr->set_sku( $p['code'] );
		$pr->set_status( 'publish' );
		$pr->set_catalog_visibility( 'visible' );
		$pr->set_regular_price( (string) self::SAMPLE_PRICE );
		if ( isset( $cats[ $p['cat'] ] ) ) {
			$pr->set_category_ids( array( $cats[ $p['cat'] ] ) );
		}
		if ( ! empty( $p['dims'] ) ) {
			list( $l, $w, $h ) = array_pad( $p['dims'], 3, 0 );
			$pr->set_length( $l ? (string) $l : '' );
			$pr->set_width( $w ? (string) $w : '' );
			$pr->set_height( $h ? (string) $h : '' );
		}
		if ( ! empty( $p['grams'] ) ) {
			$pr->set_weight( (string) ( $p['grams'] / 1000 ) );
		}
		$short = $p['title'] . ' با برش لیزر دقیق. ' . $p['use'] . '.';
		$rows  = array( 'کد محصول' => $p['code'], 'جنس' => $p['material'] );
		if ( ! empty( $p['dims'] ) ) {
			$rows['ابعاد (سانتی‌متر)'] = implode( ' × ', array_filter( array_map( function ( $x ) { return $x ? $x : null; }, $p['dims'] ) ) );
		}
		if ( ! empty( $p['grams'] ) ) {
			$rows['وزن'] = $p['grams'] . ' گرم';
		}
		$rows['توضیحات'] = $p['extra'];
		$rows['مناسب برای'] = $p['use'];
		$long = '<ul>';
		foreach ( $rows as $k => $v ) {
			$long .= '<li><b>' . esc_html( $k ) . ':</b> ' . esc_html( $v ) . '</li>';
		}
		$long .= '</ul><p>مناسب برای هدیه‌های سازمانی، شرکتی و شخصی.' . ( ! empty( $p['custom'] ) ? ' قابلیت اضافه کردن متن، پلاک و شخصی‌سازی.' : '' ) . '</p>';
		$pr->set_short_description( $short );
		$pr->set_description( $long );
		$id = $pr->save();
		update_post_meta( $id, '_dcs_sample', 1 );
		$gallery = array();
		foreach ( $photos ? $p['images'] : array() as $i => $fn ) {
			$att = self::sideload( 'assets/products/' . $fn, $id, $p['title'] );
			if ( ! $att ) {
				continue;
			}
			if ( 0 === $i ) {
				set_post_thumbnail( $id, $att );
				if ( isset( $cats[ $p['cat'] ] ) && ! get_term_meta( $cats[ $p['cat'] ], 'thumbnail_id', true ) ) {
					update_term_meta( $cats[ $p['cat'] ], 'thumbnail_id', $att );
				}
			} else {
				$gallery[] = $att;
			}
		}
		if ( $gallery ) {
			$pr = wc_get_product( $id );
			$pr->set_gallery_image_ids( $gallery );
			$pr->save();
		}
		return $p['title'] . ' ساخته شد';
	}

	private static function page( $title, $slug, $content ) {
		$ex = get_page_by_path( $slug );
		if ( $ex ) {
			return (int) $ex->ID;
		}
		return (int) wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content ) );
	}

	private static function step_pages( $o ) {
		if ( ! $o['pages'] ) {
			update_option( 'dcs_done', 1 );
			return 'پایان (صفحه‌ها طبق انتخاب شما ساخته نشد)';
		}
		if ( wc_get_page_id( 'shop' ) < 1 && class_exists( 'WC_Install' ) ) {
			WC_Install::create_pages();
		}
		$req = shortcode_exists( 'decorchi_request' ) ? '[decorchi_request]' : '<p>برای ثبت درخواست با شماره‌های بالا تماس بگیرید.</p>';
		$home  = self::page( 'خانه', 'home', '' );
		$about = self::page( 'درباره ما', 'about', '<p>دکورچی، کارگاه تولید لوازم دکوراتیو در ملارد تهران است. از سال ۱۳۹۶ با دستگاه‌های برش لیزر و CNC، ساعت، جاشمعی، گلدان، تابلو و جعبه‌های چوبی می‌سازیم.</p><p>تولیدکننده تخصصی محصولات دکوراتیو و هدایای شرکتی، سازمانی و تبلیغاتی؛ همه محصولات قابلیت افزودن متن، پلاک و شخصی‌سازی دارند.</p>' );
		$ask   = self::page( 'درخواست استعلام و سفارش اختصاصی', 'request', '<p>تعداد، طرح و لوگوی خود را بنویسید تا قیمت و زمان تحویل را اعلام کنیم.</p>' . $req );
		$coop  = self::page( 'همکاری با ما', 'partners', '<p>فروشگاه‌ها، کافه‌ها و شرکت‌ها می‌توانند با ثبت‌نام «همکار» قیمت عمده و تخفیف پلکانی ببینند. حساب همکار پس از بررسی فعال می‌شود.</p><p><a class="dc-btn dc-btn--neon" href="' . esc_url( wc_get_page_permalink( 'myaccount' ) ) . '">ثبت‌نام و ورود</a></p>' );
		$cont  = self::page( 'تماس با ما', 'contact', '<p>تلفن: 02165149600 | 09308880770</p><p>آدرس: ملارد، تهران</p><p>اینستاگرام: @decorchi_ir</p><p>وب‌سایت: www.Decorchi.ir</p>' );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home );
		$shop = wc_get_page_id( 'shop' );
		$menu = wp_get_nav_menu_object( 'منوی اصلی' );
		$mid  = $menu ? $menu->term_id : wp_create_nav_menu( 'منوی اصلی' );
		if ( ! is_wp_error( $mid ) && ! wp_get_nav_menu_items( $mid ) ) {
			$items = array( array( 'فروشگاه', $shop > 0 ? get_permalink( $shop ) : home_url( '/shop/' ) ), array( 'سفارش اختصاصی', get_permalink( $ask ) ), array( 'همکاری با ما', get_permalink( $coop ) ), array( 'درباره ما', get_permalink( $about ) ), array( 'تماس', get_permalink( $cont ) ) );
			foreach ( $items as $i => $it ) {
				wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1, 'menu-item-type' => 'custom' ) );
			}
		}
		$fm  = wp_get_nav_menu_object( 'منوی فوتر' );
		$fid = $fm ? $fm->term_id : wp_create_nav_menu( 'منوی فوتر' );
		if ( ! is_wp_error( $fid ) && ! wp_get_nav_menu_items( $fid ) ) {
			foreach ( array( array( 'درباره ما', get_permalink( $about ) ), array( 'تماس با ما', get_permalink( $cont ) ), array( 'درخواست استعلام', get_permalink( $ask ) ) ) as $i => $it ) {
				wp_update_nav_menu_item( $fid, 0, array( 'menu-item-title' => $it[0], 'menu-item-url' => $it[1], 'menu-item-status' => 'publish', 'menu-item-position' => $i + 1, 'menu-item-type' => 'custom' ) );
			}
		}
		$loc = (array) get_theme_mod( 'nav_menu_locations', array() );
		if ( ! is_wp_error( $mid ) ) {
			$loc['primary'] = (int) $mid;
		}
		if ( ! is_wp_error( $fid ) ) {
			$loc['footer'] = (int) $fid;
		}
		set_theme_mod( 'nav_menu_locations', $loc );
		$s = get_option( 'dcc_settings' );
		if ( is_array( $s ) ) {
			$s['request_page'] = $ask;
			update_option( 'dcc_settings', $s, false );
		}
		update_option( 'dcs_done', 1 );
		return 'صفحه‌ها، منو و صفحه اول تنظیم شد';
	}
}
