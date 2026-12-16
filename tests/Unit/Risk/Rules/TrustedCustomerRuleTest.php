<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\TrustedCustomerRule;

final class TrustedCustomerRuleTest extends RuleTestCase {

	public function test_lowers_score_for_clean_history() {
		$rule = new TrustedCustomerRule();
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'completed_orders' => 2 ) ) ) );
		$this->assertScore( -20, $rule, $this->ctx( array( 'completed_orders' => 3 ) ) );
	}

	public function test_any_refusal_cancels_trust() {
		$this->assertNull( ( new TrustedCustomerRule() )->evaluate( $this->ctx( array( 'completed_orders' => 10, 'failed_orders' => 1 ) ) ) );
	}
}
