<?php
/**
 * End-to-end scenarios with the built-in rules.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Risk\Decision;
use AsimSaleem\WooCodOtp\Risk\DefaultRules;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RiskEngine;
use PHPUnit\Framework\TestCase;

final class DefaultRulesTest extends TestCase {

	private function assess( array $data ) {
		$engine = new RiskEngine( DefaultRules::create( Blacklist::from_text( '0300 0000010 # refused 3 parcels' ) ) );
		return $engine->assess(
			OrderContext::from_array(
				array_merge(
					array(
						'phone'   => '0300 0000003',
						'email'   => 'customer@example.com',
						'city'    => 'Lahore',
						'address' => 'House 7, Street 2, Model Town',
						'total'   => 4200,
					),
					$data
				)
			)
		);
	}

	public function test_registers_nine_rules() {
		$engine = new RiskEngine( DefaultRules::create( new Blacklist() ) );
		$this->assertCount( 9, $engine->rule_ids() );
	}

	public function test_normal_order_is_allowed() {
		$result = $this->assess( array() );
		$this->assertSame( 0, $result->score );
		$this->assertSame( Decision::ALLOW, $result->decision );
	}

	public function test_new_customer_big_order_needs_otp() {
		$result = $this->assess( array( 'total' => 22000 ) );
		$this->assertSame( 25, $result->score );
		$this->assertSame( Decision::REQUIRE_OTP, $result->decision );
	}

	public function test_one_refusal_plus_short_address_needs_confirmation() {
		$result = $this->assess(
			array(
				'failed_orders' => 1,
				'address'       => 'Model Town',
				'recent_orders' => 1,
			)
		);
		$this->assertSame( 60, $result->score );
		$this->assertSame( Decision::REQUIRE_CONFIRMATION, $result->decision );
	}

	public function test_blacklisted_phone_blocks_cod() {
		$result = $this->assess( array( 'phone' => '+92 311 7654329' ) );
		$this->assertSame( Decision::BLOCK_COD, $result->decision );
		$this->assertTrue( $result->matched( 'blacklisted_phone' ) );
	}

	public function test_fake_looking_order_blocks_cod() {
		$result = $this->assess(
			array(
				'phone'   => '0300 0000000',
				'email'   => 'x@yopmail.com',
				'city'    => 'aa',
				'address' => 'abc',
				'total'   => 30000,
			)
		);
		$this->assertSame( 100, $result->score );
		$this->assertSame( Decision::BLOCK_COD, $result->decision );
	}

	public function test_trusted_customer_skips_otp_on_a_big_order() {
		$result = $this->assess( array( 'completed_orders' => 4, 'total' => 22000 ) );
		$this->assertSame( 0, $result->score );
		$this->assertSame( Decision::ALLOW, $result->decision );
	}
}
