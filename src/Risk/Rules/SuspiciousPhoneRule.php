<?php
/**
 * Rule: the phone looks invalid or made up.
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
 * The rider must be able to call the customer, so:
 * - a number that is not a Pakistani phone at all scores highest,
 * - a landline scores a little (no OTP or WhatsApp possible),
 * - a mobile whose 7-digit subscriber part is one repeated digit
 *   (0300 0000000) or a straight run (0300 2345678, 0300 8765432) scores
 *   as a likely placeholder.
 */
final class SuspiciousPhoneRule implements RuleInterface {

	/**
	 * Points by finding.
	 *
	 * @var array<string, int>
	 */
	private $scores;

	/**
	 * Constructor.
	 *
	 * @param array<string, int> $scores Overrides for keys invalid, landline, pattern.
	 */
	public function __construct( array $scores = array() ) {
		$this->scores = array_map(
			'intval',
			array_merge(
				array(
					'invalid'  => 40,
					'landline' => 15,
					'pattern'  => 30,
				),
				$scores
			)
		);
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'suspicious_phone';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( null === $context->phone_e164 ) {
			return new RuleResult( $this->id(), $this->scores['invalid'], 'Phone is not a valid Pakistani number' );
		}
		if ( ! PhoneNormalizer::is_mobile( $context->phone_e164 ) ) {
			return new RuleResult( $this->id(), $this->scores['landline'], 'Phone is a landline, so it cannot receive a code or WhatsApp message' );
		}
		$subscriber = substr( $context->phone_e164, -7 );
		if ( self::is_placeholder( $subscriber ) ) {
			return new RuleResult( $this->id(), $this->scores['pattern'], 'Phone looks like a placeholder (' . PhoneNormalizer::to_local( $context->phone_e164 ) . ')' );
		}
		return null;
	}

	/**
	 * Repeated digit or straight run up / down.
	 *
	 * @param string $digits Digits.
	 * @return bool
	 */
	public static function is_placeholder( $digits ) {
		if ( 1 === preg_match( '/^(\d)\1+$/', $digits ) ) {
			return true;
		}
		$up   = true;
		$down = true;
		$len  = strlen( $digits );
		for ( $i = 1; $i < $len; $i++ ) {
			$diff = ( (int) $digits[ $i ] - (int) $digits[ $i - 1 ] + 10 ) % 10;
			$up   = $up && 1 === $diff;
			$down = $down && 9 === $diff;
		}
		return $len > 1 && ( $up || $down );
	}
}
