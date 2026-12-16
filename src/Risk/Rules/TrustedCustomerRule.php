<?php
/**
 * Rule: returning customer with a clean record.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * Negative points for customers who already took delivery several times and
 * never refused, so loyal buyers are not asked for a code on every order.
 */
final class TrustedCustomerRule implements RuleInterface {

	/**
	 * Completed orders needed.
	 *
	 * @var int
	 */
	private $min_completed;

	/**
	 * Points (negative).
	 *
	 * @var int
	 */
	private $score;

	/**
	 * Constructor.
	 *
	 * @param int $min_completed Completed orders needed.
	 * @param int $score         Points, usually negative.
	 */
	public function __construct( $min_completed = 3, $score = -20 ) {
		$this->min_completed = max( 1, (int) $min_completed );
		$this->score         = (int) $score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'trusted_customer';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( $context->failed_orders > 0 || $context->completed_orders < $this->min_completed ) {
			return null;
		}
		return new RuleResult(
			$this->id(),
			$this->score,
			sprintf( '%d completed orders from this phone and none refused', $context->completed_orders )
		);
	}
}
