<?php
/**
 * Rule: several orders from the same phone in a short time.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * Pranks and competitors tend to place the same order again and again.
 * OrderContext::$recent_orders counts earlier orders from this phone inside
 * the window the glue code uses (24 hours by default).
 */
final class RepeatOrdersRule implements RuleInterface {

	/**
	 * Recent orders before the rule applies.
	 *
	 * @var int
	 */
	private $min_orders;

	/**
	 * Points per recent order.
	 *
	 * @var int
	 */
	private $per_order;

	/**
	 * Cap.
	 *
	 * @var int
	 */
	private $max;

	/**
	 * Constructor.
	 *
	 * @param int $min_orders Recent orders before the rule applies.
	 * @param int $per_order  Points per recent order.
	 * @param int $max        Cap.
	 */
	public function __construct( $min_orders = 1, $per_order = 15, $max = 45 ) {
		$this->min_orders = max( 1, (int) $min_orders );
		$this->per_order  = (int) $per_order;
		$this->max        = (int) $max;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'repeat_orders';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( $context->recent_orders < $this->min_orders ) {
			return null;
		}
		return new RuleResult(
			$this->id(),
			min( $this->max, $context->recent_orders * $this->per_order ),
			sprintf( '%d other order(s) from this phone in the last 24 hours', $context->recent_orders )
		);
	}
}
