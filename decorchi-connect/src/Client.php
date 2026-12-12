<?php
namespace Decorchi\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Bot API client for Telegram-compatible APIs.
 */
class Client {

	public static function base() {
		switch ( Settings::get( 'provider' ) ) {
			case 'bale':
				return 'https://tapi.bale.ai';

			case 'custom':
				return Settings::safe_api_base( Settings::get( 'api_base' ) );

			default:
				return 'https://api.telegram.org';
		}
	}

	private static function html_mode() {
		$p = Settings::get( 'parse' );

		if ( 'auto' === $p ) {
			return 'bale' !== Settings::get( 'provider' );
		}

		return 'html' === $p;
	}

	private static function valid_method( $method ) {
		$method = (string) $method;

		return preg_match( '/^[A-Za-z][A-Za-z0-9_]{1,64}$/', $method )
			? $method
			: '';
	}

	/** @return array ok, result?, error?, retry seconds, permanent bool */
	public static function call( $method, $params = array() ) {
		$method = self::valid_method( $method );
		$token  = Settings::token();
		$base   = self::base();

		if ( ! $method ) {
			return array(
				'ok'        => false,
				'error'     => __( 'Invalid API method.', 'decorchi-connect' ),
				'retry'     => 0,
				'permanent' => true,
			);
		}

		if ( ! $token || ! $base ) {
			return array(
				'ok'        => false,
				'error'     => __( 'Bot token or API address is missing.', 'decorchi-connect' ),
				'retry'     => 0,
				'permanent' => true,
			);
		}

		$url = $base . '/bot' . rawurlencode( $token ) . '/' . $method;

		$res = wp_remote_post(
			$url,
			array(
				'timeout'             => 8,
				'redirection'         => 0,
				'sslverify'           => true,
				'limit_response_size' => 1024 * 1024,
				'user-agent'          => 'DecorchiConnect/' . DCC_VERSION . '; ' . home_url( '/' ),
				'headers'             => array(
					'Content-Type' => 'application/json; charset=utf-8',
				),
				'body'                => wp_json_encode(
					is_array( $params ) ? $params : array(),
					JSON_UNESCAPED_UNICODE
				),
			)
		);

		if ( is_wp_error( $res ) ) {
			return array(
				'ok'        => false,
				'error'     => str_replace( $token, '***', $res->get_error_message() ),
				'retry'     => 60,
				'permanent' => false,
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );

		if ( 200 === $code && is_array( $body ) && ! empty( $body['ok'] ) ) {
			return array(
				'ok'        => true,
				'result'    => isset( $body['result'] ) ? $body['result'] : null,
				'retry'     => 0,
				'permanent' => false,
			);
		}

		$desc = is_array( $body ) && isset( $body['description'] )
			? (string) $body['description']
			: 'HTTP ' . $code;

		return array(
			'ok'        => false,
			'error'     => str_replace( $token, '***', $desc ),
			'retry'     => is_array( $body ) && isset( $body['parameters']['retry_after'] )
				? (int) $body['parameters']['retry_after']
				: ( 429 === $code ? 10 : 0 ),
			'permanent' => in_array( $code, array( 400, 401, 403, 404 ), true ),
		);
	}

	public static function send( $chat_id, $text, $extra = array() ) {
		$text = mb_substr( (string) $text, 0, 4000 );

		$params = array(
			'chat_id'                  => $chat_id,
			'text'                     => $text,
			'disable_web_page_preview' => false,
		);

		if ( self::html_mode() ) {
			$params['parse_mode'] = 'HTML';
		} else {
			$params['text'] = html_entity_decode(
				wp_strip_all_tags( $text ),
				ENT_QUOTES,
				'UTF-8'
			);
		}

		if ( Settings::get( 'silent' ) ) {
			$params['disable_notification'] = true;
		}

		return self::call(
			'sendMessage',
			array_merge(
				$params,
				is_array( $extra ) ? $extra : array()
			)
		);
	}

	public static function me() {
		$r = self::call( 'getMe' );

		if ( $r['ok'] && ! empty( $r['result']['username'] ) ) {
			update_option(
				'dcc_bot_username',
				sanitize_text_field( $r['result']['username'] ),
				false
			);
		}

		return $r;
	}

	public static function set_webhook() {
		$params = array(
			'url'             => rest_url( 'decorchi-connect/v1/hook/' . Settings::secret() ),
			'allowed_updates' => array( 'message' ),
		);

		if ( 'bale' !== Settings::get( 'provider' ) ) {
			$params['secret_token'] = substr(
				preg_replace( '/[^A-Za-z0-9_\-]/', '', Settings::secret() ),
				0,
				64
			);
		}

		return self::call( 'setWebhook', $params );
	}

	public static function delete_webhook() {
		return self::call( 'deleteWebhook' );
	}
}