<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Lets customers link their messenger account from My Account > Messenger. */
class Linking {

	const EP = 'dc-connect';

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );

		add_filter(
			'woocommerce_get_query_vars',
			function ( $v ) {
				$v[ self::EP ] = self::EP;
				return $v;
			}
		);

		add_filter( 'woocommerce_account_menu_items', array( __CLASS__, 'menu' ), 30 );

		add_filter(
			'woocommerce_endpoint_' . self::EP . '_title',
			function () {
				return __( 'Messenger', 'decorchi-connect' );
			}
		);

		add_action( 'woocommerce_account_' . self::EP . '_endpoint', array( __CLASS__, 'render' ) );
		add_action( 'admin_post_dcc_link_save', array( __CLASS__, 'save' ) );
	}

	public static function menu( $items ) {
		if ( ! Settings::get( 'link_enabled' ) ) {
			return $items;
		}

		$out = array();

		foreach ( $items as $k => $l ) {
			if ( 'customer-logout' === $k ) {
				$out[ self::EP ] = __( 'Messenger', 'decorchi-connect' );
			}

			$out[ $k ] = $l;
		}

		if ( ! isset( $out[ self::EP ] ) ) {
			$out[ self::EP ] = __( 'Messenger', 'decorchi-connect' );
		}

		return $out;
	}

	/** Chat ID of a linked user for the current provider, if the preference allows. */
	public static function chat_for( $uid, $pref ) {
		$chat = (string) get_user_meta( $uid, 'dcc_chat_id', true );

		if ( ! $chat || get_user_meta( $uid, 'dcc_provider', true ) !== Settings::get( 'provider' ) ) {
			return '';
		}

		$v       = get_user_meta( $uid, 'dcc_pref_' . $pref, true );
		$allowed = '' === $v ? 'orders' === $pref : (bool) $v;

		return $allowed ? $chat : '';
	}

	public static function opted_in_chats( $pref ) {
		$ids = get_users(
			array(
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'     => 'dcc_chat_id',
						'compare' => 'EXISTS',
					),
					array(
						'key'   => 'dcc_pref_' . $pref,
						'value' => '1',
					),
					array(
						'key'   => 'dcc_provider',
						'value' => Settings::get( 'provider' ),
					),
				),
				'fields'     => 'ID',
				'number'     => 500,
			)
		); // phpcs:ignore WordPress.DB.SlowDBQuery

		$out = array();

		foreach ( $ids as $id ) {
			$c = (string) get_user_meta( $id, 'dcc_chat_id', true );

			if ( $c ) {
				$out[] = $c;
			}
		}

		return $out;
	}

	private static function new_token( $uid ) {
		$t = wp_generate_password( 24, false );

		update_user_meta( $uid, 'dcc_link_token', $t );
		update_user_meta( $uid, 'dcc_link_hash', wp_hash( $t ) );
		update_user_meta( $uid, 'dcc_link_exp', time() + 30 * MINUTE_IN_SECONDS );

		return $t;
	}

	private static function token_for( $uid, $force_new = false ) {
		$token = (string) get_user_meta( $uid, 'dcc_link_token', true );
		$exp   = (int) get_user_meta( $uid, 'dcc_link_exp', true );

		if (
			! $force_new &&
			$token &&
			$exp >= time() &&
			preg_match( '/^[A-Za-z0-9]{16,40}$/', $token )
		) {
			return $token;
		}

		delete_user_meta( $uid, 'dcc_link_token' );
		delete_user_meta( $uid, 'dcc_link_hash' );
		delete_user_meta( $uid, 'dcc_link_exp' );

		return self::new_token( $uid );
	}

	public static function render() {
		if ( ! is_user_logged_in() ) {
			echo '<p>' . esc_html__( 'Please log in to connect your messenger account.', 'decorchi-connect' ) . '</p>';
			return;
		}

		$uid  = get_current_user_id();
		$chat = get_user_meta( $uid, 'dcc_chat_id', true );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['saved'] ) ) {
			echo '<div class="woocommerce-message" role="status">' . esc_html__( 'Saved.', 'decorchi-connect' ) . '</div>';
		}

		$prov = Settings::get( 'provider' );

		if ( $chat && get_user_meta( $uid, 'dcc_provider', true ) === $prov ) {
			echo '<p>' . esc_html__( 'Your messenger account is connected.', 'decorchi-connect' ) . '</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="dcc_link_save">';

			wp_nonce_field( 'dcc_link_save', 'dcc_nonce' );

			printf(
				'<p><label><input type="checkbox" name="pref_orders" value="1"%1$s> %2$s</label></p>',
				checked(
					'' === get_user_meta( $uid, 'dcc_pref_orders', true ) ||
					(bool) get_user_meta( $uid, 'dcc_pref_orders', true ),
					true,
					false
				),
				esc_html__( 'Order updates', 'decorchi-connect' )
			);

			printf(
				'<p><label><input type="checkbox" name="pref_new" value="1"%1$s> %2$s</label></p>',
				checked(
					(bool) get_user_meta( $uid, 'dcc_pref_new', true ),
					true,
					false
				),
				esc_html__( 'New products', 'decorchi-connect' )
			);

			echo '<p>';
			echo '<button class="button alt" type="submit" name="do" value="save">' . esc_html__( 'Save', 'decorchi-connect' ) . '</button> ';
			echo '<button class="button" type="submit" name="do" value="unlink">' . esc_html__( 'Disconnect', 'decorchi-connect' ) . '</button>';
			echo '</p>';
			echo '</form>';

			return;
		}

		$force_new = false;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['dcc_new_code'], $_GET['_wpnonce'] ) ) {
			$force_new = wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ),
				'dcc_new_code'
			);
		}

		$token = self::token_for( $uid, $force_new );
		$bot   = (string) get_option( 'dcc_bot_username', '' );

		echo '<p>' . esc_html__( 'Connect your messenger to receive order updates and new products there.', 'decorchi-connect' ) . '</p>';

		if ( 'bale' !== $prov && $bot ) {
			printf(
				'<p><a class="button alt" href="%s" target="_blank" rel="noopener">%s</a></p>',
				esc_url( 'https://t.me/' . rawurlencode( $bot ) . '?start=' . rawurlencode( $token ) ),
				esc_html__( 'Open the bot and press Start', 'decorchi-connect' )
			);
		}

		echo '<p>' .
			esc_html(
				sprintf(
					__( 'Or open the bot %1$s and send: /start %2$s', 'decorchi-connect' ),
					$bot ? '@' . $bot : '',
					$token
				)
			) .
			'</p>';

		echo '<p class="description">' . esc_html__( 'This code expires in 30 minutes.', 'decorchi-connect' ) . '</p>';

		printf(
			'<p><a class="button" href="%s">%s</a></p>',
			esc_url(
				wp_nonce_url(
					add_query_arg( 'dcc_new_code', '1', wc_get_account_endpoint_url( self::EP ) ),
					'dcc_new_code'
				)
			),
			esc_html__( 'Generate a new code', 'decorchi-connect' )
		);
	}

	public static function save() {
		if (
			! is_user_logged_in() ||
			! isset( $_POST['dcc_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['dcc_nonce'] ) ), 'dcc_link_save' )
		) {
			wp_die( esc_html__( 'Session expired. Go back and try again.', 'decorchi-connect' ) );
		}

		$uid = get_current_user_id();

		if ( isset( $_POST['do'] ) && 'unlink' === $_POST['do'] ) {
			self::unlink( $uid );
		} else {
			update_user_meta( $uid, 'dcc_pref_orders', isset( $_POST['pref_orders'] ) ? 1 : 0 );
			update_user_meta( $uid, 'dcc_pref_new', isset( $_POST['pref_new'] ) ? 1 : 0 );
		}

		wp_safe_redirect( add_query_arg( 'saved', '1', wc_get_account_endpoint_url( self::EP ) ) );
		exit;
	}

	public static function unlink( $uid ) {
		foreach (
			array(
				'dcc_chat_id',
				'dcc_provider',
				'dcc_link_token',
				'dcc_link_hash',
				'dcc_link_exp',
			) as $k
		) {
			delete_user_meta( $uid, $k );
		}
	}

	public static function routes() {
		register_rest_route(
			'decorchi-connect/v1',
			'/hook/(?P<secret>[A-Za-z0-9]{16,64})',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'webhook' ),
			)
		);

		register_rest_route(
			'decorchi-connect/v1',
			'/request',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( Requests::class, 'submit' ),
			)
		);
	}

	public static function webhook( \WP_REST_Request $req ) {
		if ( ! hash_equals( Settings::secret(), (string) $req['secret'] ) ) {
			return new \WP_Error( 'dcc_forbidden', 'Forbidden', array( 'status' => 403 ) );
		}

		if ( 'bale' !== Settings::get( 'provider' ) ) {
			$want = substr(
				preg_replace( '/[^A-Za-z0-9_\-]/', '', Settings::secret() ),
				0,
				64
			);

			if ( ! hash_equals( $want, (string) $req->get_header( 'x_telegram_bot_api_secret_token' ) ) ) {
				return new \WP_Error( 'dcc_forbidden', 'Forbidden', array( 'status' => 403 ) );
			}
		}

		$u    = $req->get_json_params();
		$msg  = is_array( $u ) && isset( $u['message'] ) ? $u['message'] : array();
		$chat = isset( $msg['chat']['id'] ) ? (string) $msg['chat']['id'] : '';
		$type = isset( $msg['chat']['type'] ) ? $msg['chat']['type'] : '';
		$text = isset( $msg['text'] ) ? trim( (string) $msg['text'] ) : '';

		if ( ! $chat || 'private' !== $type || ! Settings::get( 'link_enabled' ) ) {
			return rest_ensure_response( array( 'ok' => true ) );
		}

		if ( preg_match( '/^\/start\s+([A-Za-z0-9]{16,40})$/', $text, $m ) ) {
			$ids = get_users(
				array(
					'meta_key'   => 'dcc_link_hash',
					'meta_value' => wp_hash( $m[1] ),
					'number'     => 1,
					'fields'     => 'ID',
				)
			); // phpcs:ignore WordPress.DB.SlowDBQuery

			$uid = $ids ? (int) $ids[0] : 0;

			if ( $uid && (int) get_user_meta( $uid, 'dcc_link_exp', true ) >= time() ) {
				update_user_meta( $uid, 'dcc_chat_id', $chat );
				update_user_meta( $uid, 'dcc_provider', Settings::get( 'provider' ) );

				delete_user_meta( $uid, 'dcc_link_token' );
				delete_user_meta( $uid, 'dcc_link_hash' );
				delete_user_meta( $uid, 'dcc_link_exp' );

				Client::send(
					$chat,
					__( 'Connected. You will receive your order updates here. Send /stop to disconnect.', 'decorchi-connect' )
				);
			} else {
				Client::send(
					$chat,
					__( 'This code is invalid or expired. Open "Messenger" in your account for a new one.', 'decorchi-connect' )
				);
			}
		} elseif ( '/stop' === $text ) {
			$ids = get_users(
				array(
					'meta_key'   => 'dcc_chat_id',
					'meta_value' => $chat,
					'number'     => 5,
					'fields'     => 'ID',
				)
			); // phpcs:ignore WordPress.DB.SlowDBQuery

			foreach ( $ids as $id ) {
				self::unlink( $id );
			}

			Client::send( $chat, __( 'Disconnected.', 'decorchi-connect' ) );
		} else {
			Client::send(
				$chat,
				__( 'To connect, open "Messenger" in your account on the shop website and use the code shown there.', 'decorchi-connect' )
			);
		}

		return rest_ensure_response( array( 'ok' => true ) );
	}
}