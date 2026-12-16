<?php
/**
 * Result of RiskEngine::assess().
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

defined( 'ABSPATH' ) || exit;

/**
 * Total score, decision and the rules that matched.
 */
final class Assessment {

	/**
	 * Score from 0 to 100.
	 *
	 * @var int
	 */
	public $score;

	/**
	 * One of the Decision constants.
	 *
	 * @var string
	 */
	public $decision;

	/**
	 * Matched rules.
	 *
	 * @var RuleResult[]
	 */
	public $results;

	/**
	 * Constructor.
	 *
	 * @param int          $score    Score.
	 * @param string       $decision Decision.
	 * @param RuleResult[] $results  Matched rules.
	 */
	public function __construct( $score, $decision, array $results ) {
		$this->score    = (int) $score;
		$this->decision = $decision;
		$this->results  = $results;
	}

	/**
	 * Reasons, highest score first.
	 *
	 * @return string[]
	 */
	public function reasons() {
		$results = $this->results;
		usort(
			$results,
			static function ( RuleResult $a, RuleResult $b ) {
				return $b->score - $a->score;
			}
		);
		return array_map(
			static function ( RuleResult $r ) {
				return sprintf( '%s (%+d)', $r->reason, $r->score );
			},
			$results
		);
	}

	/**
	 * Whether a rule matched.
	 *
	 * @param string $rule_id Rule id.
	 * @return bool
	 */
	public function matched( $rule_id ) {
		foreach ( $this->results as $result ) {
			if ( $result->rule === $rule_id ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Array form, for order meta and logs.
	 *
	 * @return array
	 */
	public function to_array() {
		return array(
			'score'    => $this->score,
			'decision' => $this->decision,
			'results'  => array_map(
				static function ( RuleResult $r ) {
					return $r->to_array();
				},
				$this->results
			),
		);
	}
}
