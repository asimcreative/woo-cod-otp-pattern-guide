<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\RepeatOrdersRule;

final class RepeatOrdersRuleTest extends RuleTestCase {

	public function test_scores_recent_orders() {
		$rule = new RepeatOrdersRule();
		$this->assertNull( $rule->evaluate( $this->ctx() ) );
		$this->assertScore( 15, $rule, $this->ctx( array( 'recent_orders' => 1 ) ) );
		$this->assertScore( 45, $rule, $this->ctx( array( 'recent_orders' => 5 ) ) );
	}

	public function test_minimum_orders() {
		$rule = new RepeatOrdersRule( 2, 10, 100 );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'recent_orders' => 1 ) ) ) );
		$this->assertScore( 20, $rule, $this->ctx( array( 'recent_orders' => 2 ) ) );
	}
}
