<?php
/**
 * Rule: city field is junk, or a landline belongs to another city.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * Pakistani mobile numbers are not tied to a city (people keep their 03XX
 * number when they move), so only two things are checked:
 * - the city has no letters or is shorter than 3 characters ("x", "123"),
 * - a landline's area code belongs to a different city than the billing
 *   city (021 is Karachi, 042 is Lahore and so on).
 */
final class CityPhoneMismatchRule implements RuleInterface {

	/**
	 * Points for a junk city.
	 *
	 * @var int
	 */
	private $junk_score;

	/**
	 * Points for a landline from another city.
	 *
	 * @var int
	 */
	private $mismatch_score;

	/**
	 * Constructor.
	 *
	 * @param int $junk_score     Points for a junk city.
	 * @param int $mismatch_score Points for a mismatch.
	 */
	public function __construct( $junk_score = 20, $mismatch_score = 20 ) {
		$this->junk_score     = (int) $junk_score;
		$this->mismatch_score = (int) $mismatch_score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'city_phone_mismatch';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		$city = trim( $context->city );
		if ( '' === $city ) {
			return null; // Required-field validation is WooCommerce's job.
		}
		if ( self::length( $city ) < 3 || 1 !== preg_match( '/\p{L}/u', $city ) ) {
			return new RuleResult( $this->id(), $this->junk_score, sprintf( 'City "%s" does not look like a real city', $city ) );
		}

		$area = null === $context->phone_e164 ? null : PhoneNormalizer::landline_area_code( $context->phone_e164 );
		if ( null === $area ) {
			return null;
		}
		$normalized = strtolower( preg_replace( '/[^a-z]/i', '', $city ) );
		if ( '' === $normalized ) {
			return null; // City written in Urdu or another script: no list to compare with.
		}
		foreach ( PhoneNormalizer::AREA_CODES[ $area ] as $known ) {
			if ( false !== strpos( $normalized, str_replace( ' ', '', $known ) ) ) {
				return null;
			}
		}
		return new RuleResult(
			$this->id(),
			$this->mismatch_score,
			sprintf( 'Landline area code 0%s is %s, but the city is "%s"', $area, ucfirst( PhoneNormalizer::AREA_CODES[ $area ][0] ), $city )
		);
	}

	/**
	 * Multibyte-safe length.
	 *
	 * @param string $text Text.
	 * @return int
	 */
	private static function length( $text ) {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : strlen( $text );
	}
}
