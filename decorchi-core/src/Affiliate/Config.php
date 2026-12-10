<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Affiliate program settings.
 *
 * Everything is configurable from the admin: the default base rate,
 * per-category overrides, the monthly tier bonuses, the hold period
 * before a commission becomes withdrawable and the payout minimum.
 */
class Config {

	const OPTION = 'dccore_affiliate';

	/**
	 * Per-request cache.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'        => 1,
			'default_rate'   => 6.0,
			'max_rate'       => 25.0,
			'hold_days'      => 14,
			'min_payout'     => 500000,
			'base'           => 'net',
			'allow_self'     => 0,
			'statuses'       => array( 'completed' ),
			'tiers'          => array(
				array(
					'min'   => 0,
					'bonus' => 0.0,
				),
				array(
					'min'   => 20000000,
					'bonus' => 1.0,
				),
				array(
					'min'   => 60000000,
					'bonus' => 2.0,
				),
			),
		);
	}

	/**
	 * All settings.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$stored = get_option( self::OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		self::$cache = wp_parse_args( $stored, self::defaults() );

		if ( empty( self::$cache['tiers'] ) || ! is_array( self::$cache['tiers'] ) ) {
			self::$cache['tiers'] = self::defaults()['tiers'];
		}

		return self::$cache;
	}

	/**
	 * One setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $key, $default = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $default;
	}

	/**
	 * Save settings after sanitizing.
	 *
	 * @param array $input Raw input.
	 * @return void
	 */
	public static function save( array $input ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$defaults = self::defaults();

		$clean = array(
			'enabled'      => empty( $input['enabled'] ) ? 0 : 1,
			'allow_self'   => empty( $input['allow_self'] ) ? 0 : 1,
			'default_rate' => self::clamp_rate( isset( $input['default_rate'] ) ? $input['default_rate'] : $defaults['default_rate'] ),
			'max_rate'     => min( 60.0, max( 1.0, (float) ( isset( $input['max_rate'] ) ? $input['max_rate'] : $defaults['max_rate'] ) ) ),
			'hold_days'    => min( 180, max( 0, absint( isset( $input['hold_days'] ) ? $input['hold_days'] : $defaults['hold_days'] ) ) ),
			'min_payout'   => max( 0, absint( isset( $input['min_payout'] ) ? $input['min_payout'] : $defaults['min_payout'] ) ),
			'base'         => ( isset( $input['base'] ) && 'gross' === $input['base'] ) ? 'gross' : 'net',
			'statuses'     => array(),
			'tiers'        => array(),
		);

		$allowed_statuses = array( 'processing', 'completed' );
		$statuses         = isset( $input['statuses'] ) ? (array) $input['statuses'] : array();

		foreach ( $statuses as $status ) {
			$status = sanitize_key( $status );

			if ( in_array( $status, $allowed_statuses, true ) ) {
				$clean['statuses'][] = $status;
			}
		}

		if ( ! $clean['statuses'] ) {
			$clean['statuses'] = array( 'completed' );
		}

		$tiers = isset( $input['tiers'] ) ? $input['tiers'] : '';

		$clean['tiers'] = self::parse_tiers( $tiers );

		update_option( self::OPTION, $clean, false );

		self::$cache = null;
	}

	/**
	 * Parse tiers from a textarea ("min|bonus" per line) or an array.
	 *
	 * @param mixed $raw Raw tiers.
	 * @return array
	 */
	public static function parse_tiers( $raw ) {
		$rows = array();

		if ( is_array( $raw ) ) {
			foreach ( $raw as $row ) {
				if ( isset( $row['min'] ) ) {
					$rows[] = array(
						'min'   => max( 0, (float) $row['min'] ),
						'bonus' => self::clamp_rate( isset( $row['bonus'] ) ? $row['bonus'] : 0 ),
					);
				}
			}
		} else {
			foreach ( preg_split( '/\r\n|\r|\n/', (string) $raw ) as $line ) {
				$line = trim( $line );

				if ( '' === $line || false === strpos( $line, '|' ) ) {
					continue;
				}

				list( $min, $bonus ) = array_map( 'trim', explode( '|', $line, 2 ) );

				$rows[] = array(
					'min'   => max( 0, (float) preg_replace( '/[^0-9.]/', '', $min ) ),
					'bonus' => self::clamp_rate( preg_replace( '/[^0-9.]/', '', $bonus ) ),
				);
			}
		}

		if ( ! $rows ) {
			return self::defaults()['tiers'];
		}

		usort(
			$rows,
			static function ( $a, $b ) {
				return $a['min'] <=> $b['min'];
			}
		);

		if ( $rows[0]['min'] > 0 ) {
			array_unshift(
				$rows,
				array(
					'min'   => 0,
					'bonus' => 0.0,
				)
			);
		}

		return array_slice( $rows, 0, 8 );
	}

	/**
	 * Clamp a percentage to a sane range.
	 *
	 * @param mixed $rate Raw rate.
	 * @return float
	 */
	public static function clamp_rate( $rate ) {
		$rate = (float) $rate;

		return min( 60.0, max( 0.0, round( $rate, 2 ) ) );
	}

	/**
	 * Bonus percentage for a monthly sales volume.
	 *
	 * @param float $volume Monthly eligible volume.
	 * @return float
	 */
	public static function bonus_for_volume( $volume ) {
		$volume = (float) $volume;
		$bonus  = 0.0;

		foreach ( self::get( 'tiers', array() ) as $tier ) {
			if ( $volume >= (float) $tier['min'] ) {
				$bonus = (float) $tier['bonus'];
			}
		}

		return $bonus;
	}

	/**
	 * Tier index for a volume, for display purposes.
	 *
	 * @param float $volume Monthly volume.
	 * @return int
	 */
	public static function tier_index( $volume ) {
		$index = 0;
		$i     = 0;

		foreach ( self::get( 'tiers', array() ) as $tier ) {
			if ( $volume >= (float) $tier['min'] ) {
				$index = $i;
			}

			$i++;
		}

		return $index;
	}

	/**
	 * The next tier a partner has not reached yet.
	 *
	 * @param float $volume Monthly volume.
	 * @return array|null array( min, bonus, remaining )
	 */
	public static function next_tier( $volume ) {
		foreach ( self::get( 'tiers', array() ) as $tier ) {
			if ( $volume < (float) $tier['min'] ) {
				return array(
					'min'       => (float) $tier['min'],
					'bonus'     => (float) $tier['bonus'],
					'remaining' => (float) $tier['min'] - $volume,
				);
			}
		}

		return null;
	}
}