<?php
/**
 * What to do with a COD order.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

defined( 'ABSPATH' ) || exit;

/**
 * Decisions, from least to most strict. Each level includes the ones below
 * it: "require_confirmation" also requires the OTP.
 */
final class Decision {

	const ALLOW                = 'allow';
	const REQUIRE_OTP          = 'require_otp';
	const REQUIRE_CONFIRMATION = 'require_confirmation';
	const BLOCK_COD            = 'block_cod';

	/**
	 * Order of strictness.
	 *
	 * @var string[]
	 */
	const LEVELS = array( self::ALLOW, self::REQUIRE_OTP, self::REQUIRE_CONFIRMATION, self::BLOCK_COD );

	/**
	 * Whether $decision is at least as strict as $minimum.
	 *
	 * @param string $decision Decision.
	 * @param string $minimum  Level to compare with.
	 * @return bool
	 */
	public static function at_least( $decision, $minimum ) {
		$a = array_search( $decision, self::LEVELS, true );
		$b = array_search( $minimum, self::LEVELS, true );
		return false !== $a && false !== $b && $a >= $b;
	}

	/**
	 * The stricter of two decisions.
	 *
	 * @param string $a Decision.
	 * @param string $b Decision.
	 * @return string
	 */
	public static function stricter( $a, $b ) {
		return self::at_least( $a, $b ) ? $a : $b;
	}
}
