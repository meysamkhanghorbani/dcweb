<?php
namespace Decorchi\Connect;

use Decorchi\Connect\Events\Registry;

defined( 'ABSPATH' ) || exit;

/** One option array (dcc_settings). The bot token can also come from the DCONNECT_BOT_TOKEN constant. */
class Settings {

	const OPTION = 'dcc_settings';

	public static function tabs() {
		return array(
			'connection' => __( 'Connection', 'decorchi-connect' ),
			'events'     => __( 'Admin events', 'decorchi-connect' ),
			'customers'  => __( 'Customers and channel', 'decorchi-connect' ),
			'requests'   => __( 'Requests', 'decorchi-connect' ),
			'log'        => __( 'Log', 'decorchi-connect' ),
		);
	}

	public static function defaults() {
		$events = array();

		foreach ( Registry::events() as $k => $e ) {
			$events[ $k ] = array(
				'on'    => $e['on'] ? 1 : 0,
				'chats' => array(),
				'tpl'   => $e['tpl'],
			);
		}

		$events['order_status']['statuses'] = array( 'completed', 'refunded' );

		$cust = array();

		foreach ( Registry::customer_defaults() as $st => $tpl ) {
			$cust[ $st ] = array(
				'on'  => 1,
				'tpl' => $tpl,
			);
		}

		return array(
			'provider'            => 'telegram',
			'api_base'            => '',
			'token'               => '',
			'parse'               => 'auto',
			'send_mode'           => 'async',
			'persian_digits'      => 1,
			'silent'              => 0,
			'chats_text'          => '',
			'webhook_secret'      => '',
			'events'              => $events,
			'link_enabled'        => 1,
			'cust'                => $cust,
			'channel_on'          => 0,
			'channel_chat'        => '',
			'channel_tpl'         => Registry::channel_default(),
			'notify_linked_new'   => 1,
			'daily_hour'          => 21,
			'request_page'        => 0,
			'request_email'       => 1,
			'delete_on_uninstall' => 0,
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$d   = self::defaults();
		$out = array_merge( $d, $saved );

		foreach ( array( 'events', 'cust' ) as $k ) {
			$out[ $k ] = array_merge(
				$d[ $k ],
				isset( $saved[ $k ] ) && is_array( $saved[ $k ] )
					? $saved[ $k ]
					: array()
			);
		}

		return $out;
	}

	public static function get( $key ) {
		$a = self::all();

		return isset( $a[ $key ] ) ? $a[ $key ] : null;
	}

	public static function token() {
		if ( defined( 'DCONNECT_BOT_TOKEN' ) && DCONNECT_BOT_TOKEN ) {
			return (string) DCONNECT_BOT_TOKEN;
		}

		return (string) self::get( 'token' );
	}

	public static function secret() {
		$s = (string) self::get( 'webhook_secret' );

		if ( ! $s ) {
			$s = wp_generate_password( 32, false );

			$a                   = self::all();
			$a['webhook_secret'] = $s;

			update_option( self::OPTION, $a, false );
		}

		return $s;
	}

	private static function host_is_private( $host ) {
		$host = strtolower( trim( (string) $host ) );

		if ( '' === $host || 'localhost' === $host || '.localhost' === substr( $host, -10 ) ) {
			return true;
		}

		if ( false !== strpos( $host, "\0" ) ) {
			return true;
		}

		if ( preg_match( '/(^|\.)local$/', $host ) ) {
			return true;
		}

		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return ! filter_var(
				$host,
				FILTER_VALIDATE_IP,
				FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
			);
		}

		if ( function_exists( 'gethostbynamel' ) ) {
			$ips = gethostbynamel( $host );

			if ( is_array( $ips ) ) {
				foreach ( $ips as $ip ) {
					if (
						filter_var( $ip, FILTER_VALIDATE_IP ) &&
						! filter_var(
							$ip,
							FILTER_VALIDATE_IP,
							FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
						)
					) {
						return true;
					}
				}
			}
		}

		return false;
	}

	public static function safe_api_base( $url ) {
		$url = trim( (string) $url );
		$url = esc_url_raw( $url );

		if ( '' === $url || 0 !== strpos( $url, 'https://' ) ) {
			return '';
		}

		$parts = wp_parse_url( $url );

		if (
			! is_array( $parts ) ||
			empty( $parts['scheme'] ) ||
			'https' !== strtolower( $parts['scheme'] ) ||
			empty( $parts['host'] )
		) {
			return '';
		}

		if ( self::host_is_private( $parts['host'] ) ) {
			return '';
		}

		$base = 'https://' . $parts['host'];

		if ( ! empty( $parts['port'] ) ) {
			$port = absint( $parts['port'] );

			if ( $port && 443 !== $port ) {
				$base .= ':' . $port;
			}
		}

		if ( ! empty( $parts['path'] ) ) {
			$base .= '/' . trim( $parts['path'], '/' );
		}

		return rtrim( $base, '/' );
	}

	/** label => chat_id from the chats textarea: "label|chat_id" or just "chat_id" per line. */
	public static function chats() {
		$out = array();

		foreach ( preg_split( '/\r\n|\r|\n/', (string) self::get( 'chats_text' ) ) as $line ) {
			$line = trim( $line );

			if ( '' === $line ) {
				continue;
			}

			$p     = array_map( 'trim', explode( '|', $line, 2 ) );
			$id    = isset( $p[1] ) ? $p[1] : $p[0];
			$label = isset( $p[1] ) ? $p[0] : $p[0];

			if ( preg_match( '/^(-?\d{5,20}|@[A-Za-z0-9_]{4,64})$/', $id ) ) {
				$out[ $label ] = $id;
			}
		}

		return $out;
	}

	public static function kses_tpl( $t ) {
		return mb_substr(
			wp_kses(
				(string) $t,
				array(
					'b'      => array(),
					'strong' => array(),
					'i'      => array(),
					'em'     => array(),
					'u'      => array(),
					'code'   => array(),
					'pre'    => array(),
					'a'      => array(
						'href' => array(),
					),
				)
			),
			0,
			1500
		);
	}

	public static function sanitize( $in ) {
		$old = self::all();
		$in  = is_array( $in ) ? $in : array();
		$tab = isset( $in['_tab'] ) ? sanitize_key( $in['_tab'] ) : '';

		$g = function ( $k, $d = '' ) use ( $in ) {
			return isset( $in[ $k ] ) ? $in[ $k ] : $d;
		};

		if ( 'connection' === $tab ) {
			$old['provider'] = in_array( $g( 'provider' ), array( 'telegram', 'bale', 'custom' ), true )
				? $in['provider']
				: 'telegram';

			$old['api_base'] = self::safe_api_base( $g( 'api_base' ) );

			$tok = trim( sanitize_text_field( (string) $g( 'token' ) ) );

			if ( '' !== $tok ) {
				$old['token'] = preg_match( '/^[0-9A-Za-z:_\-]{20,120}$/', $tok )
					? $tok
					: $old['token'];
			}

			$old['parse'] = in_array( $g( 'parse' ), array( 'auto', 'html', 'plain' ), true )
				? $in['parse']
				: 'auto';

			$old['send_mode']           = 'sync' === $g( 'send_mode' ) ? 'sync' : 'async';
			$old['persian_digits']      = empty( $in['persian_digits'] ) ? 0 : 1;
			$old['silent']              = empty( $in['silent'] ) ? 0 : 1;
			$old['chats_text']          = mb_substr( sanitize_textarea_field( (string) $g( 'chats_text' ) ), 0, 1500 );
			$old['delete_on_uninstall'] = empty( $in['delete_on_uninstall'] ) ? 0 : 1;
		}

		if ( 'events' === $tab ) {
			$labels = array_keys( self::chats() );

			foreach ( Registry::events() as $k => $e ) {
				$c = isset( $in['events'][ $k ] ) && is_array( $in['events'][ $k ] )
					? $in['events'][ $k ]
					: array();

				$old['events'][ $k ] = array(
					'on'    => empty( $c['on'] ) ? 0 : 1,
					'chats' => array_values(
						array_intersect(
							array_map(
								'sanitize_text_field',
								isset( $c['chats'] ) ? (array) $c['chats'] : array()
							),
							$labels
						)
					),
					'tpl'   => self::kses_tpl( isset( $c['tpl'] ) ? $c['tpl'] : $e['tpl'] ),
				);
			}

			$sts = array();

			foreach ( array_keys( wc_get_order_statuses() ) as $s ) {
				$sts[] = str_replace( 'wc-', '', $s );
			}

			$old['events']['order_status']['statuses'] = array_values(
				array_intersect(
					array_map(
						'sanitize_key',
						isset( $in['order_statuses'] ) ? (array) $in['order_statuses'] : array()
					),
					$sts
				)
			);

			$old['daily_hour'] = max( 0, min( 23, (int) $g( 'daily_hour', 21 ) ) );

			wp_schedule_single_event( time() + 5, 'dcc_reschedule' );
		}

		if ( 'customers' === $tab ) {
			$old['link_enabled']      = empty( $in['link_enabled'] ) ? 0 : 1;
			$old['notify_linked_new'] = empty( $in['notify_linked_new'] ) ? 0 : 1;
			$old['channel_on']        = empty( $in['channel_on'] ) ? 0 : 1;

			$ch                  = trim( sanitize_text_field( (string) $g( 'channel_chat' ) ) );
			$old['channel_chat'] = preg_match( '/^(-?\d{5,20}|@[A-Za-z0-9_]{4,64})$/', $ch ) ? $ch : '';
			$old['channel_tpl']  = self::kses_tpl( $g( 'channel_tpl', Registry::channel_default() ) );

			foreach ( array_keys( wc_get_order_statuses() ) as $s ) {
				$st = str_replace( 'wc-', '', $s );
				$c  = isset( $in['cust'][ $st ] ) && is_array( $in['cust'][ $st ] )
					? $in['cust'][ $st ]
					: array();

				$old['cust'][ $st ] = array(
					'on'  => empty( $c['on'] ) ? 0 : 1,
					'tpl' => self::kses_tpl( isset( $c['tpl'] ) ? $c['tpl'] : '' ),
				);
			}
		}

		if ( 'requests' === $tab ) {
			$page = absint( $g( 'request_page', 0 ) );

			$old['request_page'] = $page && 'publish' === get_post_status( $page )
				? $page
				: 0;

			$old['request_email'] = empty( $in['request_email'] ) ? 0 : 1;
		}

		return $old;
	}
}