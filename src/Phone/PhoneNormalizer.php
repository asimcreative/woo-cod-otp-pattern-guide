<?php
/**
 * Pakistani phone number normalisation.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Phone;

use AsimSaleem\WooCodOtp\Support\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the many ways customers type a Pakistani number into one canonical
 * E.164 string (+923000000001), so the same phone always matches the same
 * blacklist entry, OTP challenge and order history.
 *
 * Accepted input (spaces, dashes, dots and brackets are ignored):
 *   0300 0000001, 03000000001, 300-0000001, +92 300 0000001, 92 300 0000001,
 *   0092 300 0000001, (021) 3000 0001 (landline).
 *
 * Invisible characters from copying a number out of WhatsApp or a contact card
 * are ignored too, and Urdu or Arabic-Indic digits count as 0-9.
 *
 * Mobile numbers are 3XX followed by 7 digits (10 national digits). Landlines
 * have an area code (2 to 4 digits, never starting with 3) and are 9 to 10
 * national digits in total.
 */
final class PhoneNormalizer {

	/**
	 * Common landline area codes (without the leading 0) and the cities they
	 * belong to, lowercase. Used to spot a landline that does not match the
	 * billing city.
	 *
	 * @var array<string, string[]>
	 */
	const AREA_CODES = array(
		'21'  => array( 'karachi' ),
		'22'  => array( 'hyderabad', 'jamshoro', 'kotri' ),
		'41'  => array( 'faisalabad' ),
		'42'  => array( 'lahore' ),
		'51'  => array( 'islamabad', 'rawalpindi' ),
		'52'  => array( 'sialkot' ),
		'53'  => array( 'gujrat' ),
		'55'  => array( 'gujranwala' ),
		'61'  => array( 'multan' ),
		'62'  => array( 'bahawalpur' ),
		'71'  => array( 'sukkur' ),
		'81'  => array( 'quetta' ),
		'91'  => array( 'peshawar' ),
		'992' => array( 'abbottabad' ),
	);

	/**
	 * Normalise to E.164 (+92...). Returns null when the input is not a
	 * plausible Pakistani mobile or landline number.
	 *
	 * @param string $input Raw phone as typed.
	 * @return string|null
	 */
	public static function normalize( $input ) {
		$national = self::national_digits( $input );
		if ( null === $national ) {
			return null;
		}
		return '+92' . $national;
	}

	/**
	 * Whether the number is a Pakistani mobile (3XX XXXXXXX).
	 *
	 * @param string $input Raw or normalised phone.
	 * @return bool
	 */
	public static function is_mobile( $input ) {
		$national = self::national_digits( $input );
		return null !== $national && 1 === preg_match( '/^3[0-9]{9}$/', $national );
	}

	/**
	 * Local display format: "0300 0000001" for mobiles, "021 30000001" for
	 * landlines in the known area code list, otherwise "0" + national digits.
	 *
	 * @param string $input Raw or normalised phone.
	 * @return string|null
	 */
	public static function to_local( $input ) {
		$national = self::national_digits( $input );
		if ( null === $national ) {
			return null;
		}
		if ( '3' === $national[0] ) {
			return '0' . substr( $national, 0, 3 ) . ' ' . substr( $national, 3 );
		}
		$area = self::area_code( $national );
		if ( null !== $area ) {
			return '0' . $area . ' ' . substr( $national, strlen( $area ) );
		}
		return '0' . $national;
	}

	/**
	 * Digits for wa.me links: country code without "+" (923000000001).
	 *
	 * @param string $input Raw or normalised phone.
	 * @return string|null
	 */
	public static function to_whatsapp( $input ) {
		$e164 = self::normalize( $input );
		return null === $e164 ? null : substr( $e164, 1 );
	}

	/**
	 * Masked form for logs and screens: "+92 300 ***0001".
	 *
	 * @param string $input Raw or normalised phone.
	 * @return string
	 */
	public static function mask( $input ) {
		$national = self::national_digits( $input );
		if ( null === $national ) {
			return '***';
		}
		return '+92 ' . substr( $national, 0, 3 ) . ' ***' . substr( $national, -4 );
	}

	/**
	 * Landline area code (without 0), or null for mobiles and unknown codes.
	 *
	 * @param string $input Raw or normalised phone, or national digits.
	 * @return string|null
	 */
	public static function landline_area_code( $input ) {
		$national = self::national_digits( $input );
		if ( null === $national || '3' === $national[0] ) {
			return null;
		}
		return self::area_code( $national );
	}

	/**
	 * National significant digits (without country code or trunk 0), or null.
	 *
	 * @param string $input Raw phone.
	 * @return string|null
	 */
	public static function national_digits( $input ) {
		if ( ! is_string( $input ) && ! is_int( $input ) ) {
			return null;
		}
		$raw = trim( Text::ascii_digits( Text::plain( (string) $input ) ) );
		if ( '' === $raw ) {
			return null;
		}
		// Only digits, one leading "+", and common separators are allowed.
		if ( 1 !== preg_match( '/^\+?[0-9\s\-\.\(\)\/]+$/', $raw ) ) {
			return null;
		}
		$plus   = '+' === $raw[0];
		$digits = preg_replace( '/[^0-9]/', '', $raw );

		if ( $plus ) {
			if ( 0 !== strpos( $digits, '92' ) ) {
				return null; // Another country.
			}
			$digits = substr( $digits, 2 );
		} elseif ( 0 === strpos( $digits, '0092' ) ) {
			$digits = substr( $digits, 4 );
		} elseif ( 0 === strpos( $digits, '92' ) && strlen( $digits ) >= 11 ) {
			$digits = substr( $digits, 2 );
		}

		// Trunk prefix: 0300..., or a stray 0 after +92 (+92 0300...).
		if ( '' !== $digits && '0' === $digits[0] ) {
			$digits = substr( $digits, 1 );
		}

		if ( 1 === preg_match( '/^3[0-9]{9}$/', $digits ) ) {
			return $digits;
		}
		if ( 1 === preg_match( '/^[1-24-9][0-9]{8,9}$/', $digits ) ) {
			return $digits;
		}
		return null;
	}

	/**
	 * Known area code at the start of national digits.
	 *
	 * @param string $national National digits.
	 * @return string|null
	 */
	private static function area_code( $national ) {
		foreach ( array( 3, 2 ) as $length ) {
			$code = substr( $national, 0, $length );
			if ( isset( self::AREA_CODES[ $code ] ) ) {
				return $code;
			}
		}
		return null;
	}
}
