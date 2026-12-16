<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Cod;

use AsimSaleem\WooCodOtp\Cod\CodAvailability;
use AsimSaleem\WooCodOtp\Cod\CodRules;
use AsimSaleem\WooCodOtp\Risk\Decision;
use PHPUnit\Framework\TestCase;

final class CodRulesTest extends TestCase {

	public function test_defaults_allow_everything_for_free() {
		$rules = new CodRules();
		$this->assertTrue( $rules->availability( 999999 )->available );
		$this->assertSame( 0.0, $rules->fee( 5000 ) );
	}

	public function test_min_and_max_total() {
		$rules = new CodRules(
			array(
				'min_total' => 500,
				'max_total' => 50000,
			)
		);
		$below = $rules->availability( 499 );
		$this->assertFalse( $below->available );
		$this->assertSame( CodAvailability::BELOW_MINIMUM, $below->reason );
		$this->assertSame( 500.0, $below->limit );

		$this->assertTrue( $rules->availability( 500 )->available );
		$this->assertTrue( $rules->availability( 50000 )->available );
		$this->assertSame( CodAvailability::ABOVE_MAXIMUM, $rules->availability( 50000.01 )->reason );
	}

	public function test_lower_maximum_for_new_customers() {
		$rules = new CodRules( array( 'max_total_new_customer' => 20000 ) );
		$this->assertTrue( $rules->availability( 25000, Decision::ALLOW, false )->available );
		$result = $rules->availability( 25000, Decision::ALLOW, true );
		$this->assertSame( CodAvailability::ABOVE_NEW_CUSTOMER, $result->reason );
		$this->assertSame( 20000.0, $result->limit );
	}

	public function test_block_decision_wins() {
		$rules = new CodRules();
		$this->assertSame( CodAvailability::BLOCKED_BY_RISK, $rules->availability( 100, Decision::BLOCK_COD )->reason );
		$this->assertTrue( $rules->availability( 100, Decision::REQUIRE_CONFIRMATION )->available );
	}

	public function test_flat_fee() {
		$this->assertSame( 150.0, ( new CodRules( array( 'fee_flat' => 150 ) ) )->fee( 3000 ) );
	}

	public function test_percentage_fee_with_min_cap_and_rounding() {
		$rules = new CodRules(
			array(
				'fee_percent' => 2.5,
				'fee_min'     => 100,
				'fee_max'     => 500,
			)
		);
		$this->assertSame( 100.0, $rules->fee( 1000 ) );  // 25 -> raised to 100.
		$this->assertSame( 113.0, $rules->fee( 4510 ) );  // 112.75 -> rounded up.
		$this->assertSame( 120.0, $rules->fee( 4800 ) );  // Exactly 120, no float noise.
		$this->assertSame( 500.0, $rules->fee( 90000 ) ); // Capped.
	}

	public function test_flat_plus_percentage_and_custom_rounding() {
		$rules = new CodRules(
			array(
				'fee_flat'     => 50,
				'fee_percent'  => 1,
				'fee_round_to' => 10,
			)
		);
		$this->assertSame( 90.0, $rules->fee( 3333 ) ); // 83.33 -> 90.
		$this->assertSame( 83.33, ( new CodRules( array( 'fee_flat' => 50, 'fee_percent' => 1, 'fee_round_to' => 0 ) ) )->fee( 3333 ) );
	}

	public function test_fee_waived_above_threshold() {
		$rules = new CodRules(
			array(
				'fee_flat'       => 150,
				'fee_free_above' => 10000,
			)
		);
		$this->assertSame( 150.0, $rules->fee( 9999 ) );
		$this->assertSame( 0.0, $rules->fee( 10000 ) );
	}

	public function test_bad_config_values_become_zero() {
		$rules = new CodRules(
			array(
				'fee_flat'  => -50,
				'min_total' => 'abc',
			)
		);
		$this->assertSame( 0.0, $rules->config()['fee_flat'] );
		$this->assertSame( 0.0, $rules->config()['min_total'] );
		$this->assertSame( 0.0, $rules->fee( 1000 ) );
	}
}
