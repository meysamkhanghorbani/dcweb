<?php
namespace Decorchi\Core\Domain;

use Decorchi\Core\Helpers;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Company details beyond the name, and joining a company with an invite code that the owner approves.
 * Company meta: _dc_type, _dc_city, _dc_site, _dc_contact, _dc_terms, _dc_credit, _dc_group, _dc_note, _dc_join_code.
 * User meta: dc_company (member), dc_company_pending (waiting for the owner).
 */
class CompanyJoin {

	public static function init() {
		add_action( 'admin_post_dccore_company_join', array( __CLASS__, 'join' ) );
		add_action( 'admin_post_dccore_company_decide', array( __CLASS__, 'decide' ) );
		add_action( 'add_meta_boxes_dc_company', array( __CLASS__, 'box' ) );
		add_action( 'save_post_dc_company', array( __CLASS__, 'save' ) );
	}

	public static function types() {
		return array( '' => '—', 'company' => 'شرکت', 'cafe' => 'کافه و رستوران', 'shop' => 'فروشگاه', 'org' => 'سازمان یا نهاد', 'other' => 'سایر' );
	}

	public static function enabled() {
		return Access::module_on( 'companies' ) && Settings::get( 'company_join' );
	}

	/** Invite code, created on first use. */
	public static function code( $cid ) {
		$code = (string) get_post_meta( $cid, '_dc_join_code', true );

		if ( '' === $code ) {
			$alpha = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
			$code  = '';

			for ( $i = 0; $i < 8; $i++ ) {
				$code .= $alpha[ wp_rand( 0, strlen( $alpha ) - 1 ) ];
			}

			update_post_meta( $cid, '_dc_join_code', $code );
		}

		return $code;
	}

	public static function find_by_code( $code ) {
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) );

		if ( strlen( $code ) < 6 ) {
			return 0;
		}

		$ids = get_posts( array( 'post_type' => 'dc_company', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_dc_join_code', 'meta_value' => $code ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

		return $ids ? (int) $ids[0] : 0;
	}

	public static function pending_users( $cid ) {
		return get_users( array( 'meta_key' => 'dc_company_pending', 'meta_value' => (int) $cid, 'number' => 100 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	/* ---------- admin box ---------- */

	public static function box() {
		add_meta_box( 'dccore_company_more', 'مشخصات تکمیلی و شرایط', array( __CLASS__, 'render_box' ), null, 'normal', 'default' );
	}

	public static function render_box( $post ) {
		$g = function ( $k ) use ( $post ) { return get_post_meta( $post->ID, $k, true ); };
		echo '<table class="form-table"><tbody>';
		echo '<tr><th>نوع</th><td><select name="dc_type">';
		foreach ( self::types() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( '_dc_type' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr>';
		foreach ( array( '_dc_city' => 'شهر', '_dc_site' => 'وب‌سایت', '_dc_contact' => 'مسئول خرید (نام و سمت)', '_dc_credit' => 'سقف اعتبار' ) as $k => $l ) {
			echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="text" class="regular-text" name="' . esc_attr( ltrim( $k, '_' ) ) . '" value="' . esc_attr( $g( $k ) ) . '"></td></tr>';
		}
		echo '<tr><th>شرایط پرداخت</th><td><select name="dc_terms">';
		foreach ( PartnerFields::terms() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( '_dc_terms' ) ? $g( '_dc_terms' ) : 'cash', $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr>';
		echo '<tr><th>گروه پیش‌فرض اعضا</th><td><select name="dc_group">';
		foreach ( Helpers::groups_options() as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( (int) $g( '_dc_group' ), (int) $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select><p class="description">با تأیید عضو جدید، این گروه (و تخفیف‌های آن) به او داده می‌شود.</p></td></tr>';
		echo '<tr><th>کد دعوت</th><td><code>' . esc_html( $post->ID && 'auto-draft' !== $post->post_status ? self::code( $post->ID ) : 'پس از ذخیره ساخته می‌شود' ) . '</code></td></tr>';
		echo '<tr><th>یادداشت داخلی</th><td><textarea name="dc_note" rows="3" class="large-text">' . esc_textarea( $g( '_dc_note' ) ) . '</textarea></td></tr>';
		echo '</tbody></table>';
	}

	public static function save( $post_id ) {
		if ( ! isset( $_POST['dccore_company_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_company_nonce'] ) ), 'dccore_company' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$type = isset( $_POST['dc_type'] ) ? sanitize_key( wp_unslash( $_POST['dc_type'] ) ) : '';
		update_post_meta( $post_id, '_dc_type', array_key_exists( $type, self::types() ) ? $type : '' );
		update_post_meta( $post_id, '_dc_city', isset( $_POST['dc_city'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_city'] ) ) : '' );
		update_post_meta( $post_id, '_dc_site', isset( $_POST['dc_site'] ) ? esc_url_raw( wp_unslash( $_POST['dc_site'] ) ) : '' );
		update_post_meta( $post_id, '_dc_contact', isset( $_POST['dc_contact'] ) ? sanitize_text_field( wp_unslash( $_POST['dc_contact'] ) ) : '' );
		update_post_meta( $post_id, '_dc_credit', isset( $_POST['dc_credit'] ) ? Helpers::num( wp_unslash( $_POST['dc_credit'] ) ) : 0 );
		$terms = isset( $_POST['dc_terms'] ) ? sanitize_key( wp_unslash( $_POST['dc_terms'] ) ) : 'cash';
		update_post_meta( $post_id, '_dc_terms', array_key_exists( $terms, PartnerFields::terms() ) ? $terms : 'cash' );
		update_post_meta( $post_id, '_dc_group', isset( $_POST['dc_group'] ) ? absint( $_POST['dc_group'] ) : 0 );
		update_post_meta( $post_id, '_dc_note', isset( $_POST['dc_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['dc_note'] ) ) : '' );
		self::code( $post_id );
	}

	/* ---------- panel ---------- */

	/** Join form for users without a company. */
	public static function join_form() {
		$uid = get_current_user_id();

		if ( ! self::enabled() || Helpers::user_company( $uid ) ) {
			return;
		}

		$pending = (int) get_user_meta( $uid, 'dc_company_pending', true );

		echo '<section class="dcp-card"><h3>عضویت در شرکت</h3>';

		if ( $pending && 'publish' === get_post_status( $pending ) ) {
			echo '<p>درخواست عضویت شما در «' . esc_html( get_the_title( $pending ) ) . '» منتظر تأیید مدیر شرکت است.</p></section>';
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['join'] ) ) {
			$j = sanitize_key( wp_unslash( $_GET['join'] ) );
			echo '<div class="woocommerce-' . ( 'sent' === $j ? 'message' : 'error' ) . '" role="status">' . esc_html( 'sent' === $j ? 'درخواست ارسال شد.' : 'کد معتبر نیست یا تعداد تلاش‌ها زیاد بوده است.' ) . '</div>';
		}

		echo '<p>اگر شرکت یا سازمان شما در دکورچی ثبت شده، کد دعوت را از مدیر شرکت بگیرید و اینجا وارد کنید.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dcp-form"><input type="hidden" name="action" value="dccore_company_join">';
		wp_nonce_field( 'dccore_company_join', 'dccore_join_nonce' );
		echo '<p><label for="dc_join_code">کد دعوت</label><input type="text" id="dc_join_code" name="code" dir="ltr" maxlength="12" autocomplete="off"></p><p><button class="button" type="submit">ارسال درخواست عضویت</button></p></form></section>';
	}

	public static function join() {
		$back = wc_get_account_endpoint_url( 'dc-company' );

		if ( ! is_user_logged_in() || ! isset( $_POST['dccore_join_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dccore_join_nonce'] ) ), 'dccore_company_join' ) || ! self::enabled() ) {
			wp_die( esc_html__( 'Session expired. Go back and try again.', 'decorchi-core' ) );
		}

		$uid = get_current_user_id();
		$key = 'dccore_join_' . $uid;
		$n   = (int) get_transient( $key );

		if ( $n >= 5 || Helpers::user_company( $uid ) ) {
			wp_safe_redirect( add_query_arg( 'join', 'bad', $back ) );
			exit;
		}

		set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		$cid = self::find_by_code( isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '' );

		if ( ! $cid ) {
			wp_safe_redirect( add_query_arg( 'join', 'bad', $back ) );
			exit;
		}

		update_user_meta( $uid, 'dc_company_pending', $cid );
		$owner = get_userdata( (int) get_post_meta( $cid, '_dc_owner', true ) );
		$me    = wp_get_current_user();

		if ( $owner ) {
			wp_mail( $owner->user_email, 'درخواست عضویت در شرکت', $me->display_name . ' (' . $me->user_email . ") می‌خواهد به شرکت «" . get_the_title( $cid ) . "» بپیوندد.\nتأیید یا رد: " . wc_get_account_endpoint_url( 'dc-company' ) );
		}

		wp_safe_redirect( add_query_arg( 'join', 'sent', $back ) );
		exit;
	}

	/** Owner view: invite code and pending requests. */
	public static function owner_box( $cid ) {
		echo '<section class="dcp-card"><h3>دعوت و درخواست‌های عضویت</h3>';

		if ( self::enabled() ) {
			echo '<p>کد دعوت شرکت: <b dir="ltr" class="dk-badge dk-badge--soft">' . esc_html( self::code( $cid ) ) . '</b></p>';
		}

		$pend = self::pending_users( $cid );

		if ( ! $pend ) {
			echo '<p class="dcp-empty">درخواست عضویت جدیدی نیست.</p></section>';
			return;
		}

		echo '<ul class="dcp-list">';

		foreach ( $pend as $u ) {
			$link = function ( $do ) use ( $u, $cid ) {
				return wp_nonce_url( admin_url( 'admin-post.php?action=dccore_company_decide&do=' . $do . '&user=' . $u->ID . '&cid=' . $cid ), 'dccore_decide_' . $u->ID );
			};
			echo '<li><span>' . esc_html( $u->display_name ) . '<small> ' . esc_html( $u->user_email ) . '</small></span><span class="dcp-actions"><a class="button alt" href="' . esc_url( $link( 'approve' ) ) . '">تأیید</a><a class="button" href="' . esc_url( $link( 'reject' ) ) . '">رد</a></span></li>';
		}

		echo '</ul></section>';
	}

	public static function decide() {
		$uid = isset( $_GET['user'] ) ? absint( $_GET['user'] ) : 0;
		$cid = isset( $_GET['cid'] ) ? absint( $_GET['cid'] ) : 0;
		check_admin_referer( 'dccore_decide_' . $uid );
		$me = get_current_user_id();

		if ( ! $uid || ! $cid || ! $me || ( (int) get_post_meta( $cid, '_dc_owner', true ) !== $me && ! current_user_can( 'manage_woocommerce' ) ) || (int) get_user_meta( $uid, 'dc_company_pending', true ) !== $cid ) {
			wp_die( esc_html__( 'Not allowed.', 'decorchi-core' ) );
		}

		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		delete_user_meta( $uid, 'dc_company_pending' );

		if ( 'approve' === $do ) {
			update_user_meta( $uid, 'dc_company', $cid );
			$g = (int) get_post_meta( $cid, '_dc_group', true );

			if ( $g ) {
				$groups = Helpers::user_groups( $uid );
				$groups[] = $g;
				update_user_meta( $uid, 'dc_groups', array_values( array_unique( $groups ) ) );
			}

			do_action( 'dccore_company_member_added', $uid, $cid );
		}

		wp_safe_redirect( wc_get_account_endpoint_url( 'dc-company' ) );
		exit;
	}
}
