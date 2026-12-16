<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;
use PHPUnit\Framework\TestCase;

abstract class RuleTestCase extends TestCase {

	/**
	 * A clean order that no built-in rule flags.
	 */
	protected function ctx( array $overrides = array() ) {
		return OrderContext::from_array(
			array_merge(
				array(
					'phone'   => '0300 0000003',
					'email'   => 'customer@example.com',
					'city'    => 'Karachi',
					'address' => 'House 12, Street 4, Block B, Gulshan-e-Iqbal',
					'total'   => 3500,
				),
				$overrides
			)
		);
	}

	protected function assertScore( $expected, RuleInterface $rule, OrderContext $ctx ) {
		$result = $rule->evaluate( $ctx );
		$this->assertInstanceOf( RuleResult::class, $result );
		$this->assertSame( $rule->id(), $result->rule );
		$this->assertSame( $expected, $result->score );
		$this->assertNotSame( '', $result->reason );
		return $result;
	}
}
