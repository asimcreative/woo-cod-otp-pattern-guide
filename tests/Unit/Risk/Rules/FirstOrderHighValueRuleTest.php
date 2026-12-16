<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\FirstOrderHighValueRule;

final class FirstOrderHighValueRuleTest extends RuleTestCase {

	public function test_first_order_at_or_above_threshold() {
		$rule   = new FirstOrderHighValueRule( 15000, 25 );
		$result = $this->assertScore( 25, $rule, $this->ctx( array( 'total' => 15000 ) ) );
		$this->assertSame( 'First order from this phone and total 15,000 is at or above 15,000', $result->reason );
		$this->assertStringContainsString( '18,999.50', $rule->evaluate( $this->ctx( array( 'total' => 18999.5 ) ) )->reason );
	}

	public function test_ignores_small_or_returning_orders() {
		$rule = new FirstOrderHighValueRule( 15000 );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'total' => 14999 ) ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'total' => 40000, 'previous_orders' => 1 ) ) ) );
	}
}
