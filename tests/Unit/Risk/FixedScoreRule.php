<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

/**
 * Test double: always returns the same score (or null, or throws).
 */
final class FixedScoreRule implements RuleInterface {

	private $id;
	private $score;
	private $throws;

	public function __construct( $id, $score, $throws = false ) {
		$this->id     = $id;
		$this->score  = $score;
		$this->throws = $throws;
	}

	public function id() {
		return $this->id;
	}

	public function evaluate( OrderContext $context ) {
		if ( $this->throws ) {
			throw new \RuntimeException( 'boom' );
		}
		return null === $this->score ? null : new RuleResult( $this->id, $this->score, 'Reason ' . $this->id );
	}
}
