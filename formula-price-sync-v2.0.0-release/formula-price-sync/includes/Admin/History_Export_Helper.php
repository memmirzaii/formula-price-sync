<?php
/**
 * Helpers for validating history filters and producing spreadsheet-safe CSV cells.
 *
 * @package FormulaPriceSync
 */

namespace FormulaPriceSync\Admin;

/**
 * Calendar and CSV helpers used exclusively by the history export.
 */
final class History_Export_Helper {

	/**
	 * Normalize Persian/Arabic digits and validate an exact Gregorian date.
	 * An empty value is intentionally represented by null (no date filter).
	 *
	 * @param string $date Date supplied by the history filter.
	 * @return string|false|null Valid date, false for invalid input, or null for no filter.
	 */
	public static function validate_gregorian_date( string $date ) {
		$date = self::normalize_digits( trim( $date ) );
		if ( '' === $date ) {
			return null;
		}

		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $matches ) ) {
			return false;
		}

		$year  = (int) $matches[1];
		$month = (int) $matches[2];
		$day   = (int) $matches[3];
		if ( $year < 1 || ! checkdate( $month, $day, $year ) ) {
			return false;
		}

		return sprintf( '%04d-%02d-%02d', $year, $month, $day );
	}

	/**
	 * Convert Persian and Arabic-Indic digits to ASCII digits.
	 *
	 * @param string $value Text to normalize.
	 * @return string
	 */
	public static function normalize_digits( string $value ): string {
		return strtr(
			$value,
			array(
				'۰' => '0',
				'۱' => '1',
				'۲' => '2',
				'۳' => '3',
				'۴' => '4',
				'۵' => '5',
				'۶' => '6',
				'۷' => '7',
				'۸' => '8',
				'۹' => '9',
				'٠' => '0',
				'١' => '1',
				'٢' => '2',
				'٣' => '3',
				'٤' => '4',
				'٥' => '5',
				'٦' => '6',
				'٧' => '7',
				'٨' => '8',
				'٩' => '9',
			)
		);
	}

	/**
	 * Prefix formula-like text with an apostrophe for spreadsheet applications.
	 * Numeric cells must be validated separately and must not use this method.
	 *
	 * @param mixed $value Cell value.
	 * @return string
	 */
	public static function safe_text_cell( $value ): string {
		$text = is_scalar( $value ) || null === $value ? (string) $value : '';
		if ( preg_match( '/^[\p{Z}\s]*[=+\-@]/u', $text ) ) {
			return "'" . $text;
		}
		return $text;
	}

	/**
	 * Return a validated numeric cell unchanged, or a safe text fallback.
	 *
	 * @param mixed $value Numeric field from the log table.
	 * @return string
	 */
	public static function numeric_cell( $value ): string {
		$text = is_scalar( $value ) ? (string) $value : '';
		return '' !== $text && is_numeric( $text ) ? $text : self::safe_text_cell( $text );
	}

	/**
	 * Return the UTF-8 byte-order mark for a CSV response.
	 *
	 * @return string UTF-8 byte-order mark.
	 */
	public static function get_utf8_bom(): string {
		return "\xEF\xBB\xBF";
	}

	/**
	 * Convert a valid Jalali date to Gregorian components.
	 *
	 * @param int $year Jalali year.
	 * @param int $month Jalali month (1-12).
	 * @param int $day Jalali day.
	 * @return array|false Gregorian components [year, month, day].
	 */
	public static function jalali_to_gregorian( int $year, int $month, int $day ) {
		if ( $year < 1 || $year > 3177 || $month < 1 || $month > 12 || $day < 1 ) {
			return false;
		}
		$month_days = $month <= 6 ? 31 : ( $month <= 11 ? 30 : ( self::jalali_leap( $year ) ? 30 : 29 ) );
		if ( $day > $month_days ) {
			return false;
		}

		$jal_cal = self::jalali_calendar( $year );
		$day_no  = self::gregorian_to_jdn( $jal_cal['gy'], 3, $jal_cal['march'] );
		$day_no += ( $month - 1 ) * 31 - intdiv( $month, 7 ) * ( $month - 7 ) + $day - 1;
		return self::jdn_to_gregorian( $day_no );
	}

	/**
	 * Convert valid Gregorian components to Jalali components.
	 *
	 * @param int $year Gregorian year.
	 * @param int $month Gregorian month.
	 * @param int $day Gregorian day.
	 * @return array|false Jalali components [year, month, day].
	 */
	public static function gregorian_to_jalali( int $year, int $month, int $day ) {
		if ( $year < 1 || ! checkdate( $month, $day, $year ) ) {
			return false;
		}

		$day_no = self::gregorian_to_jdn( $year, $month, $day );
		$jy     = $year - 621;
		$cal    = self::jalali_calendar( $jy );
		$first  = self::gregorian_to_jdn( $year, 3, $cal['march'] );
		$offset = $day_no - $first;
		if ( $offset >= 0 ) {
			if ( $offset <= 185 ) {
				return array( $jy, 1 + intdiv( $offset, 31 ), ( $offset % 31 ) + 1 );
			}
			$offset -= 186;
		} else {
			--$jy;
			$offset += 179;
			if ( 1 === $cal['leap'] ) {
				++$offset;
			}
		}
		return array( $jy, 7 + intdiv( $offset, 30 ), ( $offset % 30 ) + 1 );
	}

	/**
	 * Determine Jalali leap years using the standard 33-year cycle breaks.
	 *
	 * @param int $year Jalali year.
	 * @return bool
	 */
	public static function jalali_leap( int $year ): bool {
		return 0 === self::jalali_calendar( $year )['leap'];
	}

	/**
	 * Calculate the Jalali calendar position for a year.
	 *
	 * @param int $year Jalali year.
	 * @return array{leap:int,gy:int,march:int} Calendar data.
	 */
	private static function jalali_calendar( int $year ): array {
		$breaks = array( -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178 );
		$gy     = $year + 621;
		$leap_j = -14;
		$jp     = $breaks[0];
		$jump   = 0;

		$break_count = count( $breaks );
		for ( $index = 1; $index < $break_count; ++$index ) {
			$jm   = $breaks[ $index ];
			$jump = $jm - $jp;
			if ( $jm > $year ) {
				break;
			}
			$leap_j += intdiv( $jump, 33 ) * 8 + intdiv( $jump % 33, 4 );
			$jp      = $jm;
		}
		$n       = $year - $jp;
		$leap_j += intdiv( $n, 33 ) * 8 + intdiv( ( $n % 33 ) + 3, 4 );
		if ( 4 === $jump % 33 && 4 === $jump - $n ) {
			++$leap_j;
		}
		$leap_g = intdiv( $gy, 4 ) - intdiv( ( intdiv( $gy, 100 ) + 1 ) * 3, 4 ) - 150;
		$march  = 20 + $leap_j - $leap_g;
		if ( 6 > $jump - $n ) {
			$n = $n - $jump + intdiv( $jump + 4, 33 ) * 33;
		}
		$leap = ( ( ( $n + 1 ) % 33 ) - 1 ) % 4;
		if ( -1 === $leap ) {
			$leap = 4;
		}
		return array(
			'leap'  => $leap,
			'gy'    => $gy,
			'march' => $march,
		);
	}

	/**
	 * Convert a Gregorian calendar date to its Julian day number.
	 *
	 * @param int $year Gregorian year.
	 * @param int $month Gregorian month.
	 * @param int $day Gregorian day.
	 * @return int Julian day number.
	 */
	private static function gregorian_to_jdn( int $year, int $month, int $day ): int {
		$a = intdiv( 14 - $month, 12 );
		$y = $year + 4800 - $a;
		$m = $month + 12 * $a - 3;
		return $day + intdiv( 153 * $m + 2, 5 ) + 365 * $y + intdiv( $y, 4 ) - intdiv( $y, 100 ) + intdiv( $y, 400 ) - 32045;
	}

	/**
	 * Convert a Julian day number to Gregorian components.
	 *
	 * @param int $jdn Julian day number.
	 * @return array{0:int,1:int,2:int} Gregorian components.
	 */
	private static function jdn_to_gregorian( int $jdn ): array {
		$l  = $jdn + 68569;
		$n  = intdiv( 4 * $l, 146097 );
		$l  = $l - intdiv( 146097 * $n + 3, 4 );
		$i  = intdiv( 4000 * ( $l + 1 ), 1461001 );
		$l  = $l - intdiv( 1461 * $i, 4 ) + 31;
		$j  = intdiv( 80 * $l, 2447 );
		$gd = $l - intdiv( 2447 * $j, 80 );
		$l  = intdiv( $j, 11 );
		$gm = $j + 2 - 12 * $l;
		$gy = 100 * ( $n - 49 ) + $i + $l;
		return array( $gy, $gm, $gd );
	}
}
