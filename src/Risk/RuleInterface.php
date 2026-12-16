<?php
/**
 * Risk rule contract.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

defined( 'ABSPATH' ) || exit;

/**
 * A single, explainable signal. Keep rules small: one question, one score,
 * one reason. Return null when the rule does not apply.
 */
interface RuleInterface {

	/**
	 * Stable id, for example "blacklisted_phone".
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context );
}
