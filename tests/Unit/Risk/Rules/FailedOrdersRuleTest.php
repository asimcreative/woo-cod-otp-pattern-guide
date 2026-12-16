<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\FailedOrdersRule;

final class FailedOrdersRuleTest extends RuleTestCase {

	public function test_scores_per_failed_order_up_to_cap() {
		$rule = new FailedOrdersRule();
		$this->assertNull( $rule->evaluate( $this->ctx() ) );
		$this->assertScore( 30, $rule, $this->ctx( array( 'failed_orders' => 1 ) ) );
		$this->assertScore( 60, $rule, $this->ctx( array( 'failed_orders' => 2 ) ) );
		$this->assertScore( 90, $rule, $this->ctx( array( 'failed_orders' => 7 ) ) );
	}

	public function test_custom_scores() {
		$result = $this->assertScore( 50, new FailedOrdersRule( 25, 50 ), $this->ctx( array( 'failed_orders' => 3 ) ) );
		$this->assertStringContainsString( '3 earlier order(s)', $result->reason );
	}
}
