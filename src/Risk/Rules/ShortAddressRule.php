<?php
/**
 * Rule: address too short to deliver to.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * "Karachi" or "abc" as a street address cannot be delivered. A real one has
 * a house or shop number, a street or block and an area, for example
 * "House 12, Street 4, Block B, Gulshan-e-Iqbal". Works with Urdu text too.
 */
final class ShortAddressRule implements RuleInterface {

	/**
	 * Minimum characters.
	 *
	 * @var int
	 */
	private $min_length;

	/**
	 * Minimum words.
	 *
	 * @var int
	 */
	private $min_words;

	/**
	 * Points.
	 *
	 * @var int
	 */
	private $score;

	/**
	 * Constructor.
	 *
	 * @param int $min_length Minimum characters.
	 * @param int $min_words  Minimum words.
	 * @param int $score      Points.
	 */
	public function __construct( $min_length = 15, $min_words = 3, $score = 15 ) {
		$this->min_length = (int) $min_length;
		$this->min_words  = (int) $min_words;
		$this->score      = (int) $score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'short_address';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		$address = trim( preg_replace( '/\s+/u', ' ', $context->address ) );
		$length  = function_exists( 'mb_strlen' ) ? mb_strlen( $address, 'UTF-8' ) : strlen( $address );
		$words   = '' === $address ? 0 : count( preg_split( '/[\s,\-\/]+/u', $address, -1, PREG_SPLIT_NO_EMPTY ) );

		if ( $length >= $this->min_length && $words >= $this->min_words && 1 === preg_match( '/\p{L}/u', $address ) ) {
			return null;
		}
		return new RuleResult(
			$this->id(),
			$this->score,
			sprintf( 'Address is too short to deliver to (%d characters, %d words)', $length, $words )
		);
	}
}
