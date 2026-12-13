<?php
namespace Decorchi\Core\Content;

use Decorchi\Core\Domain\Access;
use Decorchi\Core\Pricing\Rules;
use Decorchi\Core\Notices\Notices;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * One slide library for the whole site. Each slide chooses where it shows (panel, home page, or both)
 * and who sees it, so the dashboard slider and the home slider can be the same or different.
 * Home page: use the shortcode [decorchi_slides place="home"] (works in Elementor's shortcode widget).
 */
class Slides {

	const CPT = 'dc_slide';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'add_meta_boxes_' . self::CPT, array( __CLASS__, 'box' ) );
		add_action( 'save_post_' . self::CPT, array( __CLASS__, 'save' ) );
		add_shortcode( 'decorchi_slides', array( __CLASS__, 'shortcode' ) );
		add_filter( 'manage_' . self::CPT . '_posts_columns', function ( $c ) { $c['dc_place'] = 'نمایش در'; return $c; } );
		add_action( 'manage_' . self::CPT . '_posts_custom_column', function ( $col, $id ) {
			if ( 'dc_place' === $col ) {
				$p = self::places();
				$v = get_post_meta( $id, '_dc_place', true );
				echo esc_html( isset( $p[ $v ] ) ? $p[ $v ] : $p['both'] );
			}
		}, 10, 2 );
	}

	public static function places() {
		return array( 'both' => 'پنل و صفحه اول', 'panel' => 'فقط پنل کاربر', 'home' => 'فقط صفحه اول' );
	}

	public static function register() {
		register_post_type(
			self::CPT,
			array(
				'labels'          => array( 'name' => 'اسلایدها', 'singular_name' => 'اسلاید', 'add_new_item' => 'افزودن اسلاید', 'edit_item' => 'ویرایش اسلاید', 'all_items' => 'اسلایدها' ),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'decorchi',
				'supports'        => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}

	public static function box() {
		add_meta_box( 'dccore_slide', 'تنظیمات اسلاید', array( __CLASS__, 'render_box' ), null, 'normal', 'high' );
	}

	public static function render_box( $post ) {
		$g = function ( $k, $d = '' ) use ( $post ) { $v = get_post_meta( $post->ID, $k, true ); return '' === $v ? $d : $v; };
		wp_nonce_field( 'dccore_slide', 'dccore_slide_nonce' );
		echo '<p class="description">عنوان = تیتر اسلاید؛ «چکیده» = متن کوتاه؛ «تصویر شاخص» = تصویر پس‌زمینه (حداقل ۱۲۰۰×۴۰۰). ترتیب با «ترتیب» (Order) در ستون کناری تعیین می‌شود.</p><table class="form-table"><tbody>';
		echo '<tr><th>لینک</th><td><input type="url" class="large-text" dir="ltr" name="dc_s_link" value="' . esc_attr( $g( '_dc_link' ) ) . '"></td></tr>';
		echo '<tr><th>متن دکمه</th><td><input type="text" class="regular-text" name="dc_s_label" value="' . esc_attr( $g( '_dc_label', 'مشاهده' ) ) . '"></td></tr>';
		echo '<tr><th>برچسب کوچک</th><td><input type="text" class="regular-text" name="dc_s_tag" value="' . esc_attr( $g( '_dc_tag' ) ) . '" placeholder="مثلاً جدید"></td></tr>';
		echo '<tr><th>محل نمایش</th><td><select name="dc_s_place">';
		foreach ( self::places() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( '_dc_place', 'both' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr><tr><th>مخاطب</th><td>';
		$sel = (array) get_post_meta( $post->ID, '_dc_aud', true );
		foreach ( Access::audiences() as $k => $l ) {
			echo '<label style="display:inline-block;margin-inline-end:14px"><input type="checkbox" name="dc_s_aud[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $sel, true ), true, false ) . '> ' . esc_html( $l ) . '</label>';
		}
		echo '<p class="description">هیچ‌کدام = همه.</p></td></tr>';
		echo '<tr><th>شروع / پایان</th><td><input type="date" name="dc_s_from" value="' . esc_attr( $g( '_dc_from' ) ) . '"> تا <input type="date" name="dc_s_to" value="' . esc_attr( $g( '_dc_to' ) ) . '"></td></tr>';
		echo '<tr><th>رنگ متن</th><td><select name="dc_s_dark"><option value="0"' . selected( $g( '_dc_dark', '0' ), '0', false ) . '>تیره (روی تصویر روشن)</option><option value="1"' . selected( $g( '_dc_dark', '0' ), '1', false ) . '>سفید (روی تصویر تیره)</option></select></td></tr>';
		echo '</tbody></table>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dccore_slide_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_slide_nonce'] ) ), 'dccore_slide' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$place = isset( $_POST['dc_s_place'] ) ? sanitize_key( wp_unslash( $_POST['dc_s_place'] ) ) : 'both';
		$date  = function ( $k ) {
			$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		};
		$aud   = isset( $_POST['dc_s_aud'] ) ? array_values( array_intersect( array_map( 'sanitize_key', (array) wp_unslash( $_POST['dc_s_aud'] ) ), array_keys( Access::audiences() ) ) ) : array();

		update_post_meta( $post_id, '_dc_link', isset( $_POST['dc_s_link'] ) ? esc_url_raw( wp_unslash( $_POST['dc_s_link'] ) ) : '' );
		update_post_meta( $post_id, '_dc_label', isset( $_POST['dc_s_label'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['dc_s_label'] ) ), 0, 40 ) : '' );
		update_post_meta( $post_id, '_dc_tag', isset( $_POST['dc_s_tag'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['dc_s_tag'] ) ), 0, 30 ) : '' );
		update_post_meta( $post_id, '_dc_place', array_key_exists( $place, self::places() ) ? $place : 'both' );
		update_post_meta( $post_id, '_dc_aud', $aud );
		update_post_meta( $post_id, '_dc_from', $date( 'dc_s_from' ) );
		update_post_meta( $post_id, '_dc_to', $date( 'dc_s_to' ) );
		update_post_meta( $post_id, '_dc_dark', ! empty( $_POST['dc_s_dark'] ) ? '1' : '0' );
	}

	/** Manual slides for a place and the current user. */
	public static function custom( $place, $uid = null ) {
		$posts = get_posts( array( 'post_type' => self::CPT, 'post_status' => 'publish', 'numberposts' => 12, 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
		$my    = Access::of( $uid );
		$today = wp_date( 'Y-m-d' );
		$out   = array();

		foreach ( $posts as $p ) {
			$pl = get_post_meta( $p->ID, '_dc_place', true );
			$pl = $pl ? $pl : 'both';

			if ( 'both' !== $pl && $pl !== $place ) {
				continue;
			}

			$from = (string) get_post_meta( $p->ID, '_dc_from', true );
			$to   = (string) get_post_meta( $p->ID, '_dc_to', true );

			if ( ( $from && $today < $from ) || ( $to && $today > $to ) ) {
				continue;
			}

			$aud = array_filter( (array) get_post_meta( $p->ID, '_dc_aud', true ) );

			if ( $aud && ! array_intersect( $aud, $my ) ) {
				continue;
			}

			$img   = get_the_post_thumbnail_url( $p->ID, 'large' );
			$out[] = array(
				'title' => get_the_title( $p ),
				'text'  => has_excerpt( $p ) ? get_the_excerpt( $p ) : '',
				'img'   => $img ? $img : '',
				'link'  => (string) get_post_meta( $p->ID, '_dc_link', true ),
				'label' => (string) get_post_meta( $p->ID, '_dc_label', true ),
				'tag'   => (string) get_post_meta( $p->ID, '_dc_tag', true ),
				'dark'  => '1' === get_post_meta( $p->ID, '_dc_dark', true ),
			);
		}

		return $out;
	}

	/** Slides made from live data: newest product, best active offer, latest notice. */
	public static function auto( $uid ) {
		$out = array();

		if ( function_exists( 'wc_get_products' ) ) {
			$p = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'visibility' => 'catalog' ) );

			if ( $p ) {
				$img   = wp_get_attachment_image_url( $p[0]->get_image_id(), 'large' );
				$out[] = array( 'title' => $p[0]->get_name(), 'text' => 'جدیدترین محصول دکورچی', 'img' => $img ? $img : '', 'link' => get_permalink( $p[0]->get_id() ), 'label' => 'مشاهده محصول', 'tag' => 'جدید', 'dark' => (bool) $img );
			}
		}

		$rules = Rules::for_user( $uid );

		if ( $rules ) {
			$r     = reset( $rules );
			$out[] = array( 'title' => $r['label'], 'text' => Rules::describe( $r ), 'img' => '', 'link' => function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ), 'label' => 'خرید با این تخفیف', 'tag' => 'تخفیف شما', 'dark' => false );
		}

		$n = Notices::for_user( $uid, 1 );

		if ( $n ) {
			$url   = get_post_meta( $n[0]->ID, '_dc_url', true );
			$out[] = array( 'title' => $n[0]->post_title, 'text' => wp_trim_words( wp_strip_all_tags( $n[0]->post_content ), 22 ), 'img' => '', 'link' => $url ? $url : '', 'label' => $url ? 'بیشتر' : '', 'tag' => 'خبر', 'dark' => false );
		}

		return $out;
	}

	/** Slides for the dashboard according to the setting. */
	public static function for_panel( $uid ) {
		$mode = Settings::get( 'panel_slider' );

		if ( 'off' === $mode ) {
			return array();
		}

		$c = 'auto' === $mode ? array() : self::custom( 'panel', $uid );

		if ( 'custom' === $mode || ( 'mix' === $mode && count( $c ) >= 3 ) ) {
			return $c;
		}

		return array_slice( array_merge( $c, self::auto( $uid ) ), 0, 6 );
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( array( 'place' => 'home', 'autoplay' => 6 ), $atts, 'decorchi_slides' );

		return self::render( self::custom( 'panel' === $a['place'] ? 'panel' : 'home' ), (int) $a['autoplay'] );
	}

	/** Slider markup (kit classes dk-slides). */
	public static function render( $slides, $autoplay = 0 ) {
		if ( ! $slides ) {
			return '';
		}

		$h = '<div class="dk-slides" data-autoplay="' . (int) $autoplay . '"><div class="dk-slides__track">';

		foreach ( $slides as $s ) {
			$style = $s['img'] ? ' style="background-image:url(' . esc_url( $s['img'] ) . ')"' : '';
			$h    .= '<div class="dk-slide' . ( $s['dark'] ? ' dk-slide--dark' : '' ) . '"' . $style . '><div class="dk-slide__body">';
			$h    .= $s['tag'] ? '<span class="dk-slide__tag">' . esc_html( $s['tag'] ) . '</span>' : '';
			$h    .= '<h3>' . esc_html( $s['title'] ) . '</h3>';
			$h    .= $s['text'] ? '<p>' . esc_html( $s['text'] ) . '</p>' : '';
			$h    .= ( $s['link'] && $s['label'] ) ? '<a class="dk-btn dk-btn--primary dk-btn--sm" href="' . esc_url( $s['link'] ) . '">' . esc_html( $s['label'] ) . '</a>' : '';
			$h    .= '</div></div>';
		}

		return $h . '</div><div class="dk-slides__dots"></div></div>';
	}
}
