<?php
/**
 * Plugin Name: Decorchi Account Module Guard
 * Description: Restricts direct access to disabled Decorchi account sections.
 * Version: 1.0.0
 */

namespace Decorchi\Local\AccountModuleGuard;

use Decorchi\Core\Helpers;
use Decorchi\Core\Panel\Account;
use Decorchi\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Run before the account export and template callbacks.
 * Native WooCommerce endpoints and personal quote requests are not affected.
 */
function guard_account_route() {
	if (
		! function_exists( 'is_account_page' ) ||
		! is_account_page() ||
		! is_user_logged_in() ||
		! defined( Account::class . '::ENDPOINTS' ) ||
		! is_callable( array( Settings::class, 'get' ) )
	) {
		return;
	}

	global $wp;

	if ( ! isset( $wp->query_vars ) || ! is_array( $wp->query_vars ) ) {
		return;
	}

	$enabled = (array) Settings::get( 'modules' );

	foreach ( Account::ENDPOINTS as $endpoint => $module ) {
		// An account endpoint can be present with an empty string as its value.
		if ( ! array_key_exists( $endpoint, $wp->query_vars ) ) {
			continue;
		}

		$allowed = in_array( $module, $enabled, true );

		if ( $allowed && 'company' === $module ) {
			$company_id = is_callable( array( Helpers::class, 'user_company' ) )
				? absint( Helpers::user_company( get_current_user_id() ) )
				: 0;

			$allowed = $company_id > 0
				&& 'dc_company' === get_post_type( $company_id )
				&& 'publish' === get_post_status( $company_id );
		}

		if ( $allowed ) {
			continue;
		}

		$message = 'این بخش برای حساب شما فعال نیست.';
		$url     = wc_get_page_permalink( 'myaccount' );

		nocache_headers();

		if ( $url && wp_validate_redirect( $url, '' ) ) {
			wc_add_notice( $message, 'notice' );
			if ( wp_safe_redirect( $url ) ) {
				exit;
			}
		}

		wp_die( esc_html( $message ), '', array( 'response' => 403 ) );
	}
}

add_action( 'template_redirect', __NAMESPACE__ . '\\guard_account_route', 1 );