<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Ring buffer of the last 100 send attempts. */
class Log {

	public static function add( $event, $chat, $ok, $msg = '', $attempt = 0 ) {
		$log = get_option( 'dcc_log', array() );
		$log = is_array( $log ) ? $log : array();
		array_unshift( $log, array( 't' => time(), 'e' => (string) $event, 'c' => substr( (string) $chat, 0, 8 ) . '…', 'ok' => $ok ? 1 : 0, 'm' => mb_substr( (string) $msg, 0, 160 ), 'a' => (int) $attempt ) );
		update_option( 'dcc_log', array_slice( $log, 0, 100 ), false );
	}

	public static function all() {
		$l = get_option( 'dcc_log', array() );
		return is_array( $l ) ? $l : array();
	}
}
