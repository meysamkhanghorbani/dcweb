<?php
/**
 * Independent affiliate access decisions.
 *
 * @package DecorchiCore
 */

namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

final class Access {

	const META_KEY = '_dc_affiliate_access';
	const ACTIVE   = 'active';
	const INACTIVE = 'inactive';

	/**
	 * Decide whether this user may participate in the affiliate program.
	 *
	 * An explicit decision takes precedence. If there is no decision yet,
	 * keep the existing account's eligibility as supplied by the caller.
	 * This method does not change roles, prices, commissions or user meta.
	 *
	 * @param int  $user_id         WordPress user ID.
	 * @param bool $legacy_eligible Eligibility under the previous rules.
	 * @return bool
	 */
	public static function is_allowed( $user_id, $legacy_eligible = false ) {
		$user_id = (int) $user_id;

		if ( $user_id < 1 || ! get_userdata( $user_id ) ) {
			return false;
		}

		if ( ! metadata_exists( 'user', $user_id, self::META_KEY ) ) {
			return true === $legacy_eligible;
		}

		return self::ACTIVE === get_user_meta( $user_id, self::META_KEY, true );
	}
}