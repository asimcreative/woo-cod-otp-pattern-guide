<?php
/**
 * Rule: a new customer places a large order.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * A refused high-value parcel costs the most (two-way courier charges and
 * stock held for days), so a first order above the threshold gets points.
 */
final class FirstOrderHighValueRule implements RuleInterface {

	/**
	 * Order total that counts as high value (store currency, for example PKR).
	 *
	 * @var float
	 */
	private $threshold;

	/**
	 * Points.
	 *
	 * @var int
	 */
	private $score;

	/**
	 * Constructor.
	 *
	 * @param float $threshold Order total.
	 * @param int   $score     Points.
	 */
	public function __construct( $threshold = 15000, $score = 25 ) {
		$this->threshold = (float) $threshold;
		$this->score     = (int) $score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'first_order_high_value';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( ! $context->is_first_order() || $context->total < $this->threshold ) {
			return null;
		}
		return new RuleResult(
			$this->id(),
			$this->score,
			sprintf( 'First order from this phone and total %s is at or above %s', self::amount( $context->total ), self::amount( $this->threshold ) )
		);
	}

	/**
	 * Amount without trailing ".00".
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	private static function amount( $amount ) {
		return number_format( $amount, floor( $amount ) === $amount ? 0 : 2, '.', ',' );
	}
}
