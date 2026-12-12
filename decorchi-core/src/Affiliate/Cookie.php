<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Attribution cookie.
 *
 * The cookie holds a JSON payload: partner_id, via (long|short|manual),
 * and ts (timestamp of attribution). Its lifetime is configurable. When
 * a session already has a cookie, the "last click wins" or "first click
 * wins" rule is applied depending on settings.
 */
class Cookie {

	const NAME       = 'dc_aff';
	const OPTION_TTL = 'dccore_aff_cookie_days';
	const OPTION_WIN = 'dccore_aff_cookie_wins';

	/**
	 * Cookie lifetime in days.
	 *
	 * @return int
	 */
	public static function ttl_days() {
		return max( 1, min( 365, (int) get_option( self::OPTION_TTL, 30 ) ) );
	}

	/**
	 * Attribution model.
	 *
	 * @return string "last" (default) or "first".
	 */
	public static function model() {
		return 'first' === get_option( self::OPTION_WIN, 'last' ) ? 'first' : 'last';
	}

	/**
	 * Write the attribution cookie.
	 *
	 * @param int    $partner_id Partner user ID.
	 * @param string $via        How the attribution was made: long|short|manual.
	 * @return void
	 */
	public static function set( $partner_id, $via = 'long' ) {
		$partner_id = absint( $partner_id );

		if ( ! $partner_id ) {
			return;
		}

		if ( headers_sent() ) {
			return;
		}

		if ( 'first' === self::model() && self::get() ) {
			return;
		}

		$existing = self::raw();

		if (
			$existing &&
			isset( $existing['partner_id'] ) &&
			(int) $existing['partner_id'] === $partner_id
		) {
			return;
		}

		$payload = array(
			'partner_id' => $partner_id,
			'via'        => in_array( $via, array( 'long', 'short', 'manual' ), true ) ? $via : 'long',
			'ts'         => time(),
		);

		$expires = time() + ( self::ttl_days() * DAY_IN_SECONDS );

		setcookie(
			self::NAME,
			wp_json_encode( $payload ),
			array(
				'expires'  => $expires,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Read the raw decoded payload or null.
	 *
	 * @return array|null
	 */
	public static function raw() {
		if ( ! isset( $_COOKIE[ self::NAME ] ) ) {
			return null;
		}

		$raw = sanitize_text_field( wp_unslash( $_COOKIE[ self::NAME ] ) );

		if ( strlen( $raw ) > 300 ) {
			return null;
		}

		$payload = json_decode( $raw, true );

		if (
			! is_array( $payload ) ||
			! isset( $payload['partner_id'] ) ||
			! isset( $payload['ts'] )
		) {
			return null;
		}

		$age = time() - (int) $payload['ts'];

		if ( $age > self::ttl_days() * DAY_IN_SECONDS ) {
			return null;
		}

		return $payload;
	}

	/**
	 * Partner ID in the current cookie, or 0.
	 *
	 * @return int
	 */
	public static function get() {
		$raw = self::raw();

		return $raw ? absint( $raw['partner_id'] ) : 0;
	}

	/**
	 * Clear the cookie.
	 *
	 * @return void
	 */
	public static function clear() {
		if ( headers_sent() ) {
			return;
		}

		setcookie(
			self::NAME,
			'',
			array(
				'expires'  => time() - HOUR_IN_SECONDS,
				'path'     => '/',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Whether the visitor arrived via a referral link in this session.
	 *
	 * @return bool
	 */
	public static function has_attribution() {
		return self::get() > 0;
	}
}