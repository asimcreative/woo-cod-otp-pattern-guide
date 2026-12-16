<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\SuspiciousPhoneRule;

final class SuspiciousPhoneRuleTest extends RuleTestCase {

	public function test_findings_and_scores() {
		$rule = new SuspiciousPhoneRule();
		$this->assertNull( $rule->evaluate( $this->ctx() ) );
		$this->assertScore( 40, $rule, $this->ctx( array( 'phone' => '12345' ) ) );
		$this->assertScore( 15, $rule, $this->ctx( array( 'phone' => '021 30000001' ) ) );

		$result = $this->assertScore( 30, $rule, $this->ctx( array( 'phone' => '0300 0000000' ) ) );
		$this->assertSame( 'Phone looks like a placeholder (0300 0000000)', $result->reason );
		$this->assertScore( 30, $rule, $this->ctx( array( 'phone' => '0333 2345678' ) ) );
		$this->assertScore( 30, $rule, $this->ctx( array( 'phone' => '0345 8765432' ) ) );
	}

	public function test_custom_scores() {
		$rule = new SuspiciousPhoneRule( array( 'landline' => 0 ) );
		$this->assertSame( 0, $rule->evaluate( $this->ctx( array( 'phone' => '042 30000002' ) ) )->score );
	}

	/**
	 * @dataProvider patterns
	 */
	public function test_placeholder_detection( $digits, $expected ) {
		$this->assertSame( $expected, SuspiciousPhoneRule::is_placeholder( $digits ) );
	}

	public function patterns() {
		return array(
			array( '0000000', true ),
			array( '9999999', true ),
			array( '1234567', true ),
			array( '7890123', true ),
			array( '7654321', true ),
			array( '4567812', false ),
			array( '1234568', false ),
			array( '1', false ),
		);
	}
}
