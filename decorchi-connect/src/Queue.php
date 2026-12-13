<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/** Asynchronous sending with retries (WP-Cron) and a short log. Use a real server cron for reliable timing. */
class Queue {

	const HOOK = 'dcc_send';

	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'deliver' ), 10, 5 );
	}

	/** Send a message to several chats. */
	public static function dispatch( $event, array $chat_ids, $text ) {
		$text = Format::finalize( $text );
		if ( '' === trim( $text ) ) {
			return;
		}
		$i = 0;
		foreach ( array_values( array_unique( array_filter( array_map( 'strval', $chat_ids ) ) ) ) as $cid ) {
			if ( 'sync' === Settings::get( 'send_mode' ) ) {
				self::deliver( $event, $cid, $text, 0 );
			} else {
				wp_schedule_single_event( time() + (int) floor( $i / 20 ), self::HOOK, array( $event, $cid, $text, 0, wp_generate_password( 6, false ) ) );
			}
			++$i;
		}
		if ( $i && 'sync' !== Settings::get( 'send_mode' ) ) {
			spawn_cron();
		}
	}

	public static function deliver( $event, $chat_id, $text, $attempt = 0, $nonce = '' ) {
		$r = Client::send( $chat_id, $text );
		Log::add( $event, $chat_id, $r['ok'], $r['ok'] ? '' : $r['error'], $attempt );
		if ( ! $r['ok'] && ! $r['permanent'] && $attempt < 3 ) {
			$delays = array( 30, 120, 600 );
			wp_schedule_single_event( time() + max( $delays[ $attempt ], (int) $r['retry'] ), self::HOOK, array( $event, $chat_id, $text, $attempt + 1, wp_generate_password( 6, false ) ) );
		}
		return $r;
	}

	/** Chat IDs for an admin event: its selected chats, or the first configured chat. */
	public static function targets( $event ) {
		$chats = Settings::chats();
		$ev    = Settings::get( 'events' );
		$sel   = isset( $ev[ $event ]['chats'] ) ? $ev[ $event ]['chats'] : array();
		$ids   = array();
		foreach ( $sel as $label ) {
			if ( isset( $chats[ $label ] ) ) {
				$ids[] = $chats[ $label ];
			}
		}
		if ( ! $ids && $chats ) {
			$ids[] = reset( $chats );
		}
		return $ids;
	}
}
