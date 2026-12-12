<?php
namespace Decorchi\Builder\Header;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves which header preset applies to the current request.
 *
 * Rules are evaluated by specificity: role, then singular context, then
 * broad context, then the site default.
 */
class Assignments {

	const OPTION = 'dcb_header_rules';

	/**
	 * Return the stored rule set.
	 *
	 * Structure:
	 * array(
	 *   'default'   => 12,
	 *   'contexts'  => array( 'shop' => 13, 'product' => 14, 'front' => 15 ),
	 *   'roles'     => array( 'dc_partner' => 16 ),
	 * )
	 *
	 * @return array
	 */
	public static function rules() {
		$rules = get_option( self::OPTION, array() );

		if ( ! is_array( $rules ) ) {
			$rules = array();
		}

		return wp_parse_args(
			$rules,
			array(
				'default'  => 0,
				'contexts' => array(),
				'roles'    => array(),
			)
		);
	}

	/**
	 * Save a rule set.
	 *
	 * @param array $rules Rules.
	 * @return void
	 */
	public static function save( array $rules ) {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$clean = array(
			'default'  => absint( isset( $rules['default'] ) ? $rules['default'] : 0 ),
			'contexts' => array(),
			'roles'    => array(),
		);

		$allowed_contexts = array( 'front', 'shop', 'product', 'cart', 'checkout', 'account', 'blog' );

		if ( isset( $rules['contexts'] ) && is_array( $rules['contexts'] ) ) {
			foreach ( $rules['contexts'] as $context => $preset_id ) {
				$context = sanitize_key( $context );

				if ( in_array( $context, $allowed_contexts, true ) && absint( $preset_id ) ) {
					$clean['contexts'][ $context ] = absint( $preset_id );
				}
			}
		}

		if ( isset( $rules['roles'] ) && is_array( $rules['roles'] ) ) {
			$editable = array_keys( get_editable_roles() );

			foreach ( $rules['roles'] as $role => $preset_id ) {
				$role = sanitize_key( $role );

				if ( in_array( $role, $editable, true ) && absint( $preset_id ) ) {
					$clean['roles'][ $role ] = absint( $preset_id );
				}
			}
		}

		update_option( self::OPTION, $clean, false );
	}

	/**
	 * Remove a preset from all rules when it is deleted.
	 *
	 * @param int $preset_id Preset ID.
	 * @return void
	 */
	public static function remove_preset( $preset_id ) {
		$preset_id = absint( $preset_id );
		$rules     = self::rules();

		if ( (int) $rules['default'] === $preset_id ) {
			$rules['default'] = 0;
		}

		foreach ( array( 'contexts', 'roles' ) as $group ) {
			foreach ( $rules[ $group ] as $key => $value ) {
				if ( absint( $value ) === $preset_id ) {
					unset( $rules[ $group ][ $key ] );
				}
			}
		}

		update_option( self::OPTION, $rules, false );
	}

	/**
	 * Resolve the preset id for the current request.
	 *
	 * @return int
	 */
	public static function resolve() {
		$rules = self::rules();

		// 1. Role based, most specific.
		if ( is_user_logged_in() && $rules['roles'] ) {
			$user = wp_get_current_user();

			foreach ( (array) $user->roles as $role ) {
				if ( isset( $rules['roles'][ $role ] ) ) {
					return (int) $rules['roles'][ $role ];
				}
			}
		}

		// 2. Context based.
		$context = self::current_context();

		if ( $context && isset( $rules['contexts'][ $context ] ) ) {
			return (int) $rules['contexts'][ $context ];
		}

		// 3. Site default.
		return (int) $rules['default'];
	}

	/**
	 * Determine the current context key.
	 *
	 * @return string
	 */
	private static function current_context() {
		if ( is_front_page() ) {
			return 'front';
		}

		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() ) ) {
			return 'shop';
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}

		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return 'cart';
		}

		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			return 'checkout';
		}

		if ( function_exists( 'is_account_page' ) && is_account_page() ) {
			return 'account';
		}

		if ( is_home() || is_singular( 'post' ) || is_category() || is_tag() ) {
			return 'blog';
		}

		return '';
	}
}