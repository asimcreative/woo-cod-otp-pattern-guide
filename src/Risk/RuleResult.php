<?php
/**
 * A rule that matched.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

defined( 'ABSPATH' ) || exit;

/**
 * Score and human-readable reason from one rule.
 */
final class RuleResult {

	/**
	 * Rule id.
	 *
	 * @var string
	 */
	public $rule;

	/**
	 * Points added (negative points lower the risk).
	 *
	 * @var int
	 */
	public $score;

	/**
	 * Reason shown to shop staff (never to the customer).
	 *
	 * @var string
	 */
	public $reason;

	/**
	 * Constructor.
	 *
	 * @param string $rule   Rule id.
	 * @param int    $score  Points.
	 * @param string $reason Reason.
	 */
	public function __construct( $rule, $score, $reason ) {
		$this->rule   = (string) $rule;
		$this->score  = (int) $score;
		$this->reason = (string) $reason;
	}

	/**
	 * Array form, for order meta.
	 *
	 * @return array{rule:string, score:int, reason:string}
	 */
	public function to_array() {
		return array(
			'rule'   => $this->rule,
			'score'  => $this->score,
			'reason' => $this->reason,
		);
	}
}
