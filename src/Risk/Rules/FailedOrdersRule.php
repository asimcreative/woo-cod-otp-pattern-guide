<?php
/**
 * Rule: earlier orders were refused or failed.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * The strongest signal a store has: this phone already refused a parcel.
 * Points per failed order, capped.
 */
final class FailedOrdersRule implements RuleInterface {

	/**
	 * Points per failed order.
	 *
	 * @var int
	 */
	private $per_order;

	/**
	 * Maximum points.
	 *
	 * @var int
	 */
	private $max;

	/**
	 * Constructor.
	 *
	 * @param int $per_order Points per failed order.
	 * @param int $max       Cap.
	 */
	public function __construct( $per_order = 30, $max = 90 ) {
		$this->per_order = (int) $per_order;
		$this->max       = (int) $max;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'failed_orders';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( $context->failed_orders < 1 ) {
			return null;
		}
		$score = min( $this->max, $context->failed_orders * $this->per_order );
		return new RuleResult(
			$this->id(),
			$score,
			sprintf( '%d earlier order(s) from this phone were refused, returned or failed', $context->failed_orders )
		);
	}
}
