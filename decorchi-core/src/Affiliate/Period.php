<?php
namespace Decorchi\Core\Affiliate;

defined( 'ABSPATH' ) || exit;

/**
 * Jalali month periods for affiliate commission tiers.
 *
 * Commission tiers are monthly and the shop runs on the Iranian
 * calendar, so a period is a Jalali year-month such as "1405-09".
 * The conversion is self-contained; no external library is required.
 */
class Period {

	/**
	 * Convert a Gregorian date to Jalali.
	 *
	 * @param int $gy Gregorian year.
	 * @param int $gm Gregorian month.
	 * @param int $gd Gregorian day.
	 * @return array array( jy, jm, jd )
	 */
	public static function to_jalali( $gy, $gm, $gd ) {
		$g_d_m = array( 0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334 );

		$gy2 = ( $gm > 2 ) ? ( $gy + 1 ) : $gy;

		$days = 355666
			+ ( 365 * $gy )
			+ (int) ( ( $gy2 + 3 ) / 4 )
			- (int) ( ( $gy2 + 99 ) / 100 )
			+ (int) ( ( $gy2 + 399 ) / 400 )
			+ $gd
			+ $g_d_m[ $gm - 1 ];

		$jy = -1595 + ( 33 * (int) ( $days / 12053 ) );

		$days %= 12053;

		$jy += 4 * (int) ( $days / 1461 );

		$days %= 1461;

		if ( $days > 365 ) {
			$jy  += (int) ( ( $days - 1 ) / 365 );
			$days = ( $days - 1 ) % 365;
		}

		if ( $days < 186 ) {
			$jm = 1 + (int) ( $days / 31 );
			$jd = 1 + ( $days % 31 );
		} else {
			$jm = 7 + (int) ( ( $days - 186 ) / 30 );
			$jd = 1 + ( ( $days - 186 ) % 30 );
		}

		return array( $jy, $jm, $jd );
	}

	/**
	 * Convert a Jalali date to Gregorian.
	 *
	 * @param int $jy Jalali year.
	 * @param int $jm Jalali month.
	 * @param int $jd Jalali day.
	 * @return array array( gy, gm, gd )
	 */
	public static function to_gregorian( $jy, $jm, $jd ) {
		$jy -= 979;
		$jm -= 1;
		$jd -= 1;

		$j_day_no = ( 365 * $jy )
			+ ( (int) ( $jy / 33 ) * 8 )
			+ (int) ( ( ( $jy % 33 ) + 3 ) / 4 );

		for ( $i = 0; $i < $jm; $i++ ) {
			$j_day_no += ( $i < 6 ) ? 31 : 30;
		}

		$j_day_no += $jd;

		$g_day_no = $j_day_no + 79;

		$gy = 1600 + ( 400 * (int) ( $g_day_no / 146097 ) );

		$g_day_no %= 146097;

		$leap = true;

		if ( $g_day_no >= 36525 ) {
			$g_day_no--;
			$gy       += 100 * (int) ( $g_day_no / 36524 );
			$g_day_no %= 36524;

			if ( $g_day_no >= 365 ) {
				$g_day_no++;
			} else {
				$leap = false;
			}
		}

		$gy += 4 * (int) ( $g_day_no / 1461 );

		$g_day_no %= 1461;

		if ( $g_day_no >= 366 ) {
			$leap = false;
			$g_day_no--;
			$gy       += (int) ( $g_day_no / 365 );
			$g_day_no %= 365;
		}

		$months = array(
			31,
			( $leap ? 29 : 28 ),
			31,
			30,
			31,
			30,
			31,
			31,
			30,
			31,
			30,
			31,
		);

		$gm = 0;

		while ( $gm < 12 && $g_day_no >= $months[ $gm ] ) {
			$g_day_no -= $months[ $gm ];
			$gm++;
		}

		return array( $gy, $gm + 1, $g_day_no + 1 );
	}

	/**
	 * Period key for a timestamp, e.g. "1405-09".
	 *
	 * @param int|null $timestamp Unix timestamp, defaults to now.
	 * @return string
	 */
	public static function key( $timestamp = null ) {
		$timestamp = $timestamp ? (int) $timestamp : time();

		$y = (int) wp_date( 'Y', $timestamp );
		$m = (int) wp_date( 'n', $timestamp );
		$d = (int) wp_date( 'j', $timestamp );

		list( $jy, $jm ) = self::to_jalali( $y, $m, $d );

		return sprintf( '%04d-%02d', $jy, $jm );
	}

	/**
	 * Period key of the previous Jalali month.
	 *
	 * @param string $key Current key.
	 * @return string
	 */
	public static function previous( $key ) {
		list( $jy, $jm ) = array_map( 'intval', explode( '-', $key ) );

		$jm--;

		if ( $jm < 1 ) {
			$jm = 12;
			$jy--;
		}

		return sprintf( '%04d-%02d', $jy, $jm );
	}

	/**
	 * Human label for a period key, e.g. "آذر ۱۴۰۵".
	 *
	 * @param string $key Period key.
	 * @return string
	 */
	public static function label( $key ) {
		$names = array(
			1  => 'فروردین',
			2  => 'اردیبهشت',
			3  => 'خرداد',
			4  => 'تیر',
			5  => 'مرداد',
			6  => 'شهریور',
			7  => 'مهر',
			8  => 'آبان',
			9  => 'آذر',
			10 => 'دی',
			11 => 'بهمن',
			12 => 'اسفند',
		);

		$parts = explode( '-', (string) $key );

		if ( count( $parts ) !== 2 ) {
			return (string) $key;
		}

		$jy = (int) $parts[0];
		$jm = (int) $parts[1];

		$name = isset( $names[ $jm ] ) ? $names[ $jm ] : $jm;

		return $name . ' ' . number_format_i18n( $jy, 0 );
	}

	/**
	 * Whether a period has already ended.
	 *
	 * @param string $key Period key.
	 * @return bool
	 */
	public static function is_closed( $key ) {
		return $key < self::key();
	}
}