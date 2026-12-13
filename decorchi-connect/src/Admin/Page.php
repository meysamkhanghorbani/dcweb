<?php
namespace Decorchi\Connect\Admin;

use Decorchi\Connect\Client;
use Decorchi\Connect\Log;
use Decorchi\Connect\Queue;
use Decorchi\Connect\Settings;
use Decorchi\Connect\Events\Registry;

defined( 'ABSPATH' ) || exit;

/** Settings screen: connection, events, customers and channel, requests, log. */
class Page {

	const SLUG = 'decorchi-connect';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', function () {
			register_setting( 'dcc', Settings::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( Settings::class, 'sanitize' ) ) );
		} );
		add_action( 'admin_post_dcc_action', array( __CLASS__, 'action' ) );
	}

	public static function menu() {
		$title = __( 'Messenger notifications', 'decorchi-connect' );
		if ( ! empty( $GLOBALS['admin_page_hooks']['decorchi'] ) ) {
			add_submenu_page( 'decorchi', $title, $title, 'manage_woocommerce', self::SLUG, array( __CLASS__, 'render' ) );
		} else {
			add_menu_page( $title, __( 'Decorchi Connect', 'decorchi-connect' ), 'manage_woocommerce', self::SLUG, array( __CLASS__, 'render' ), 'dashicons-megaphone', 56 );
		}
	}

	private static function notice( $msg, $ok ) {
		set_transient( 'dcc_notice_' . get_current_user_id(), array( $ok, $msg ), 60 );
	}

	public static function action() {
		check_admin_referer( 'dcc_action' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'decorchi-connect' ) );
		}
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'test' === $do ) {
			$chats = Settings::chats();
			$label = isset( $_POST['chat'] ) ? sanitize_text_field( wp_unslash( $_POST['chat'] ) ) : '';
			if ( ! isset( $chats[ $label ] ) ) {
				self::notice( __( 'Choose a chat from the list (add chats first).', 'decorchi-connect' ), false );
			} else {
				$r = Client::send( $chats[ $label ], '✅ ' . sprintf( /* translators: %s: site name */ __( 'Test message from %s', 'decorchi-connect' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) );
				self::notice( $r['ok'] ? __( 'Test message sent.', 'decorchi-connect' ) : $r['error'], $r['ok'] );
			}
		} elseif ( 'me' === $do ) {
			$r = Client::me();
			self::notice( $r['ok'] ? sprintf( /* translators: %s: bot username */ __( 'Connected to bot @%s', 'decorchi-connect' ), isset( $r['result']['username'] ) ? $r['result']['username'] : '?' ) : $r['error'], $r['ok'] );
		} elseif ( 'webhook' === $do ) {
			if ( 0 !== strpos( home_url(), 'https://' ) ) {
				self::notice( __( 'The webhook needs an HTTPS site address.', 'decorchi-connect' ), false );
			} else {
				Client::me();
				$r = Client::set_webhook();
				self::notice( $r['ok'] ? __( 'Webhook is set. Customers can now link their accounts.', 'decorchi-connect' ) : $r['error'], $r['ok'] );
			}
		} elseif ( 'unwebhook' === $do ) {
			$r = Client::delete_webhook();
			self::notice( $r['ok'] ? __( 'Webhook removed.', 'decorchi-connect' ) : $r['error'], $r['ok'] );
		} elseif ( 'clearlog' === $do ) {
			delete_option( 'dcc_log' );
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	private static function action_form( $do, $label, $extra = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0"><input type="hidden" name="action" value="dcc_action"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'dcc_action' );
		echo $extra; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
		echo '<button class="button" type="submit">' . esc_html( $label ) . '</button></form>';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$tabs = Settings::tabs();
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'connection'; // phpcs:ignore WordPress.Security.NonceVerification
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'connection';
		$s    = Settings::all();
		$name = Settings::OPTION;

		echo '<div class="wrap"><h1>' . esc_html__( 'Messenger notifications', 'decorchi-connect' ) . '</h1>';
		$n = get_transient( 'dcc_notice_' . get_current_user_id() );
		if ( $n ) {
			delete_transient( 'dcc_notice_' . get_current_user_id() );
			echo '<div class="notice notice-' . ( $n[0] ? 'success' : 'error' ) . '"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
		settings_errors();
		echo '<nav class="nav-tab-wrapper">';
		foreach ( $tabs as $k => $l ) {
			printf( '<a class="nav-tab%1$s" href="%2$s">%3$s</a>', $k === $tab ? ' nav-tab-active' : '', esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $k ) ), esc_html( $l ) );
		}
		echo '</nav>';

		if ( 'log' === $tab ) {
			self::tab_log();
			echo '</div>';
			return;
		}

		if ( 'connection' === $tab ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Telegram (api.telegram.org) is blocked in Iran and often unreachable from Iranian hosts. If sending fails, choose Bale, or use a custom HTTPS relay of the Telegram API, or host the site where Telegram is reachable.', 'decorchi-connect' ) . '</p></div>';
			echo '<p>';
			self::action_form( 'me', __( 'Check connection', 'decorchi-connect' ) );
			$chats = Settings::chats();
			if ( $chats ) {
				$sel = '<select name="chat">';
				foreach ( array_keys( $chats ) as $l ) {
					$sel .= '<option value="' . esc_attr( $l ) . '">' . esc_html( $l ) . '</option>';
				}
				self::action_form( 'test', __( 'Send test message', 'decorchi-connect' ), $sel . '</select> ' );
			}
			echo '</p>';
		}

		echo '<form method="post" action="options.php">';
		settings_fields( 'dcc' );
		echo '<input type="hidden" name="' . esc_attr( $name ) . '[_tab]" value="' . esc_attr( $tab ) . '">';

		if ( 'connection' === $tab ) {
			echo '<table class="form-table"><tbody>';
			echo '<tr><th>' . esc_html__( 'Messenger', 'decorchi-connect' ) . '</th><td><select name="' . esc_attr( $name ) . '[provider]">';
			foreach ( array( 'telegram' => 'Telegram', 'bale' => 'Bale (بله)', 'custom' => __( 'Custom relay (HTTPS)', 'decorchi-connect' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['provider'], $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select></td></tr>';
			echo '<tr><th>' . esc_html__( 'Relay API address', 'decorchi-connect' ) . '</th><td><input type="url" class="regular-text" dir="ltr" name="' . esc_attr( $name ) . '[api_base]" value="' . esc_attr( $s['api_base'] ) . '" placeholder="https://relay.example.com"><p class="description">' . esc_html__( 'Only for "Custom relay". The plugin calls <address>/bot<token>/<method>.', 'decorchi-connect' ) . '</p></td></tr>';
			$const = defined( 'DCONNECT_BOT_TOKEN' ) && DCONNECT_BOT_TOKEN;
			echo '<tr><th>' . esc_html__( 'Bot token', 'decorchi-connect' ) . '</th><td>';
			if ( $const ) {
				echo '<em>' . esc_html__( 'Set by the DCONNECT_BOT_TOKEN constant in wp-config.php.', 'decorchi-connect' ) . '</em>';
			} else {
				echo '<input type="password" class="regular-text" dir="ltr" autocomplete="off" name="' . esc_attr( $name ) . '[token]" value="" placeholder="' . ( $s['token'] ? '••••••••••••' : '' ) . '"><p class="description">' . esc_html__( 'Leave empty to keep the saved token. Safer: define DCONNECT_BOT_TOKEN in wp-config.php.', 'decorchi-connect' ) . '</p>';
			}
			echo '</td></tr>';
			echo '<tr><th>' . esc_html__( 'Chats', 'decorchi-connect' ) . '</th><td><textarea name="' . esc_attr( $name ) . '[chats_text]" rows="4" class="large-text" dir="ltr" placeholder="Admins|-1001234567890&#10;Sales|123456789">' . esc_textarea( $s['chats_text'] ) . '</textarea><p class="description">' . esc_html__( 'One per line: Label|chat_id (a group, channel or person). A channel can also be @username. The bot must be a member/admin.', 'decorchi-connect' ) . '</p></td></tr>';
			echo '<tr><th>' . esc_html__( 'Message format', 'decorchi-connect' ) . '</th><td><select name="' . esc_attr( $name ) . '[parse]">';
			foreach ( array( 'auto' => __( 'Automatic', 'decorchi-connect' ), 'html' => __( 'HTML', 'decorchi-connect' ), 'plain' => __( 'Plain text', 'decorchi-connect' ) ) as $k => $l ) {
				echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['parse'], $k, false ) . '>' . esc_html( $l ) . '</option>';
			}
			echo '</select></td></tr>';
			echo '<tr><th>' . esc_html__( 'Sending', 'decorchi-connect' ) . '</th><td><select name="' . esc_attr( $name ) . '[send_mode]"><option value="async"' . selected( $s['send_mode'], 'async', false ) . '>' . esc_html__( 'Background (does not slow checkout)', 'decorchi-connect' ) . '</option><option value="sync"' . selected( $s['send_mode'], 'sync', false ) . '>' . esc_html__( 'Immediately', 'decorchi-connect' ) . '</option></select></td></tr>';
			foreach ( array( 'persian_digits' => __( 'Use Persian digits', 'decorchi-connect' ), 'silent' => __( 'Silent notifications', 'decorchi-connect' ), 'delete_on_uninstall' => __( 'Delete data on uninstall', 'decorchi-connect' ) ) as $k => $l ) {
				echo '<tr><th>' . esc_html( $l ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '[' . esc_attr( $k ) . ']" value="1"' . checked( ! empty( $s[ $k ] ), true, false ) . '> ' . esc_html__( 'Enabled', 'decorchi-connect' ) . '</label></td></tr>';
			}
			echo '</tbody></table>';
		}

		if ( 'events' === $tab ) {
			$chats = Settings::chats();
			echo '<p class="description">' . esc_html__( 'Choose which events notify you, where, and edit the message. Placeholders in {braces} are replaced; unselected chats default to the first chat.', 'decorchi-connect' ) . '</p>';
			foreach ( Registry::events() as $k => $e ) {
				$c = $s['events'][ $k ];
				echo '<div class="card" style="max-width:900px;margin:12px 0;padding:12px 16px"><label><input type="checkbox" name="' . esc_attr( $name ) . '[events][' . esc_attr( $k ) . '][on]" value="1"' . checked( ! empty( $c['on'] ), true, false ) . '> <b>' . esc_html( $e['label'] ) . '</b></label><div style="margin:6px 0">';
				foreach ( array_keys( $chats ) as $l ) {
					echo '<label style="margin-inline-end:12px"><input type="checkbox" name="' . esc_attr( $name ) . '[events][' . esc_attr( $k ) . '][chats][]" value="' . esc_attr( $l ) . '"' . checked( in_array( $l, (array) $c['chats'], true ), true, false ) . '> ' . esc_html( $l ) . '</label>';
				}
				echo '</div><textarea class="large-text" rows="5" dir="rtl" name="' . esc_attr( $name ) . '[events][' . esc_attr( $k ) . '][tpl]">' . esc_textarea( $c['tpl'] ) . '</textarea><p class="description" dir="ltr">' . esc_html( $e['vars'] ) . '</p>';
				if ( 'order_status' === $k ) {
					echo '<p>' . esc_html__( 'Notify when an order moves to:', 'decorchi-connect' ) . '</p>';
					foreach ( wc_get_order_statuses() as $sk => $sl ) {
						$slug = str_replace( 'wc-', '', $sk );
						echo '<label style="margin-inline-end:12px"><input type="checkbox" name="' . esc_attr( $name ) . '[order_statuses][]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, (array) $c['statuses'], true ), true, false ) . '> ' . esc_html( $sl ) . '</label>';
					}
				}
				if ( 'daily_report' === $k ) {
					echo '<p><label>' . esc_html__( 'Send at hour (site time)', 'decorchi-connect' ) . ' <input type="number" min="0" max="23" name="' . esc_attr( $name ) . '[daily_hour]" value="' . esc_attr( $s['daily_hour'] ) . '" style="width:70px"></label></p>';
				}
				echo '</div>';
			}
		}

		if ( 'customers' === $tab ) {
			echo '<table class="form-table"><tbody>';
			echo '<tr><th>' . esc_html__( 'Customer linking', 'decorchi-connect' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '[link_enabled]" value="1"' . checked( ! empty( $s['link_enabled'] ), true, false ) . '> ' . esc_html__( 'Customers can link their messenger in My Account', 'decorchi-connect' ) . '</label><p>';
			echo '</p></td></tr>';
			echo '<tr><th>' . esc_html__( 'New products to linked customers', 'decorchi-connect' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '[notify_linked_new]" value="1"' . checked( ! empty( $s['notify_linked_new'] ), true, false ) . '> ' . esc_html__( 'Send to customers who opted in', 'decorchi-connect' ) . '</label></td></tr>';
			echo '<tr><th>' . esc_html__( 'Channel posts', 'decorchi-connect' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '[channel_on]" value="1"' . checked( ! empty( $s['channel_on'] ), true, false ) . '> ' . esc_html__( 'Post new products to a channel', 'decorchi-connect' ) . '</label><br><input type="text" dir="ltr" class="regular-text" name="' . esc_attr( $name ) . '[channel_chat]" value="' . esc_attr( $s['channel_chat'] ) . '" placeholder="@mychannel"><br><textarea class="large-text" rows="4" dir="rtl" name="' . esc_attr( $name ) . '[channel_tpl]">' . esc_textarea( $s['channel_tpl'] ) . '</textarea><p class="description" dir="ltr">{product} {excerpt} {price} {url}</p></td></tr>';
			echo '</tbody></table><h3>' . esc_html__( 'Messages to customers by order status', 'decorchi-connect' ) . '</h3><p class="description" dir="ltr">{order_number} {total} {status} {items} {url}</p>';
			foreach ( wc_get_order_statuses() as $sk => $sl ) {
				$st = str_replace( 'wc-', '', $sk );
				$c  = isset( $s['cust'][ $st ] ) ? $s['cust'][ $st ] : array( 'on' => 0, 'tpl' => '' );
				echo '<div class="card" style="max-width:900px;margin:10px 0;padding:10px 16px"><label><input type="checkbox" name="' . esc_attr( $name ) . '[cust][' . esc_attr( $st ) . '][on]" value="1"' . checked( ! empty( $c['on'] ), true, false ) . '> <b>' . esc_html( $sl ) . '</b></label><textarea class="large-text" rows="3" dir="rtl" name="' . esc_attr( $name ) . '[cust][' . esc_attr( $st ) . '][tpl]">' . esc_textarea( $c['tpl'] ) . '</textarea></div>';
			}
			echo '<h3>' . esc_html__( 'Webhook', 'decorchi-connect' ) . '</h3><p class="description">' . esc_html__( 'Linking needs a webhook so the bot can receive /start. HTTPS is required. Save the connection settings first, then use the buttons below the form.', 'decorchi-connect' ) . '</p>';
		}

		if ( 'requests' === $tab ) {
			echo '<table class="form-table"><tbody><tr><th>' . esc_html__( 'Request page', 'decorchi-connect' ) . '</th><td>';
			wp_dropdown_pages( array( 'name' => $name . '[request_page]', 'selected' => (int) $s['request_page'], 'show_option_none' => __( '— none —', 'decorchi-connect' ), 'option_none_value' => '0' ) );
			echo '<p class="description">' . esc_html__( 'Create a page containing the shortcode [decorchi_request] and select it. Product pages then show a "Request a quote" button.', 'decorchi-connect' ) . '</p></td></tr>';
			echo '<tr><th>' . esc_html__( 'Email the shop admin', 'decorchi-connect' ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '[request_email]" value="1"' . checked( ! empty( $s['request_email'] ), true, false ) . '> ' . esc_html__( 'Enabled', 'decorchi-connect' ) . '</label></td></tr></tbody></table>';
		}
		submit_button();
		echo '</form>';
		if ( 'customers' === $tab ) {
			echo '<p>';
			self::action_form( 'webhook', __( 'Set webhook', 'decorchi-connect' ) );
			self::action_form( 'unwebhook', __( 'Remove webhook', 'decorchi-connect' ) );
			echo '</p>';
		}
		echo '</div>';
	}

	private static function tab_log() {
		$log = Log::all();
		echo '<p>';
		self::action_form( 'clearlog', __( 'Clear log', 'decorchi-connect' ) );
		echo '</p>';
		if ( ! $log ) {
			echo '<p>' . esc_html__( 'Nothing sent yet.', 'decorchi-connect' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Time', 'decorchi-connect' ) . '</th><th>' . esc_html__( 'Event', 'decorchi-connect' ) . '</th><th>' . esc_html__( 'Chat', 'decorchi-connect' ) . '</th><th>' . esc_html__( 'Result', 'decorchi-connect' ) . '</th></tr></thead><tbody>';
		foreach ( $log as $r ) {
			echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i:s', $r['t'] ) ) . '</td><td>' . esc_html( $r['e'] ) . ( $r['a'] ? ' (#' . (int) $r['a'] . ')' : '' ) . '</td><td dir="ltr">' . esc_html( $r['c'] ) . '</td><td>' . ( $r['ok'] ? '✅' : '❌ ' . esc_html( $r['m'] ) ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
