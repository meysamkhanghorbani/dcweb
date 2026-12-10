<?php
namespace Decorchi\Core\Affiliate;

use Decorchi\Core\Helpers;

defined( 'ABSPATH' ) || exit;

/**
 * Referral link and code management.
 *
 * Each approved partner gets a unique short code and a unique long code.
 * The short code is 5 characters from an unambiguous alphabet, seeded
 * from the user ID so it is deterministic. The long code is a random
 * 16-character token stored in user meta.
 */
class Referral {

	const META_CODE   = '_dc_ref_code';
	const PARAM_SHORT = 'dc_ref';
	const PARAM_LONG  = 'dc_via';

	/**
	 * Unambiguous alphabet: no 0/O, 1/I, to avoid spoken mistakes.
	 */
	const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

	/**
	 * Deterministic 5-character short code for a partner.
	 *
	 * The user ID and salt are hashed, then mapped onto a 32-letter
	 * alphabet five times. Always exactly five characters.
	 *
	 * @param int $user_id Partner user ID.
	 * @return string
	 */
	public static function short_code( $user_id ) {
		$user_id = absint( $user_id );
		$salt    = defined( 'AUTH_KEY' ) ? substr( AUTH_KEY, 0, 16 ) : 'dccore';
		$hash    = hexdec( substr( md5( $salt . ':' . $user_id ), 0, 12 ) );
		$len     = strlen( self::ALPHABET );
		$code    = '';

		for ( $i = 0; $i < 5; $i++ ) {
			$code .= self::ALPHABET[ $hash % $len ];
			$hash  = (int) ( $hash / $len );
		}

		return $code;
	}

	/**
	 * Long token for a partner.
	 *
	 * @param int $user_id Partner user ID.
	 * @return string
	 */
	public static function long_code( $user_id ) {
		$user_id = absint( $user_id );
		$code    = get_user_meta( $user_id, self::META_CODE, true );

		if ( ! $code || strlen( $code ) < 12 ) {
			$code = self::generate_code();
			update_user_meta( $user_id, self::META_CODE, $code );
		}

		return (string) $code;
	}

	/**
	 * Generate a new random long code.
	 *
	 * @return string
	 */
	public static function generate_code() {
		return strtolower( substr( bin2hex( random_bytes( 10 ) ), 0, 16 ) );
	}

	/**
	 * Regenerate a partner's long code.
	 *
	 * @param int $user_id Partner user ID.
	 * @return string New code.
	 */
	public static function regenerate( $user_id ) {
		$code = self::generate_code();
		update_user_meta( absint( $user_id ), self::META_CODE, $code );

		return $code;
	}

	/**
	 * Full referral URL.
	 *
	 * @param int    $user_id Partner user ID.
	 * @param string $target  Target URL, defaults to home.
	 * @return string
	 */
	public static function url( $user_id, $target = '' ) {
		if ( ! $target ) {
			$target = home_url( '/' );
		}

		return add_query_arg( self::PARAM_LONG, self::long_code( $user_id ), esc_url_raw( $target ) );
	}

	/**
	 * Short referral URL using the short code.
	 *
	 * @param int    $user_id Partner user ID.
	 * @param string $target  Target URL, defaults to home.
	 * @return string
	 */
	public static function short_url( $user_id, $target = '' ) {
		if ( ! $target ) {
			$target = home_url( '/' );
		}

		return add_query_arg( self::PARAM_SHORT, self::short_code( $user_id ), esc_url_raw( $target ) );
	}

	/**
	 * Find a partner by their long code.
	 *
	 * @param string $code Raw code.
	 * @return int User ID or 0.
	 */
	public static function find_by_long( $code ) {
		$code = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $code ) );

		if ( strlen( $code ) < 12 ) {
			return 0;
		}

		$users = get_users(
			array(
				'meta_key'   => self::META_CODE, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => $code, // phpcs:ignore WordPress.DB.SlowDBQuery
				'number'     => 1,
				'fields'     => 'ids',
			)
		);

		return $users ? (int) $users[0] : 0;
	}

	/**
	 * Find a partner by their short code.
	 *
	 * @param string $code Raw code.
	 * @return int User ID or 0.
	 */
	public static function find_by_short( $code ) {
		$code = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', (string) $code ) );

		if ( strlen( $code ) < 4 ) {
			return 0;
		}

		$users = get_users(
			array(
				'role'   => 'dc_partner',
				'number' => 2000,
				'fields' => 'ids',
			)
		);

		foreach ( $users as $uid ) {
			if ( self::short_code( $uid ) === $code ) {
				return (int) $uid;
			}
		}

		return 0;
	}

	/**
	 * Whether a user is an approved partner.
	 *
	 * @param int $user_id User ID.
	 * @return bool
	 */
	public static function is_active_partner( $user_id ) {
		$user = get_userdata( absint( $user_id ) );

		if ( ! $user ) {
			return false;
		}

		if ( in_array( 'dc_partner', (array) $user->roles, true ) ) {
			return true;
		}

		if ( class_exists( '\Decorchi\Core\Helpers' ) && method_exists( '\Decorchi\Core\Helpers', 'is_partner' ) ) {
			return Helpers::is_partner( $user_id );
		}

		return (bool) get_user_meta( $user_id, '_dc_partner_approved', true );
	}
}