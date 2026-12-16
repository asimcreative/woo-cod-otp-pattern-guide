<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk;

use AsimSaleem\WooCodOtp\Risk\Decision;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RiskEngine;
use PHPUnit\Framework\TestCase;

final class RiskEngineTest extends TestCase {

	private function assess( array $rules, array $thresholds = array() ) {
		return ( new RiskEngine( $rules, $thresholds ) )->assess( OrderContext::from_array( array() ) );
	}

	public function test_no_rules_allows() {
		$result = $this->assess( array() );
		$this->assertSame( 0, $result->score );
		$this->assertSame( Decision::ALLOW, $result->decision );
		$this->assertSame( array(), $result->results );
	}

	public function test_scores_are_summed_and_skip_null_and_zero() {
		$result = $this->assess(
			array(
				new FixedScoreRule( 'a', 15 ),
				new FixedScoreRule( 'b', 10 ),
				new FixedScoreRule( 'c', null ),
				new FixedScoreRule( 'd', 0 ),
			)
		);
		$this->assertSame( 25, $result->score );
		$this->assertSame( Decision::REQUIRE_OTP, $result->decision );
		$this->assertTrue( $result->matched( 'a' ) );
		$this->assertFalse( $result->matched( 'c' ) );
		$this->assertFalse( $result->matched( 'd' ) );
	}

	/**
	 * @dataProvider thresholds
	 */
	public function test_default_thresholds( $score, $decision ) {
		$this->assertSame( $decision, ( new RiskEngine( array() ) )->decide( $score ) );
	}

	public function thresholds() {
		return array(
			array( 0, Decision::ALLOW ),
			array( 19, Decision::ALLOW ),
			array( 20, Decision::REQUIRE_OTP ),
			array( 49, Decision::REQUIRE_OTP ),
			array( 50, Decision::REQUIRE_CONFIRMATION ),
			array( 79, Decision::REQUIRE_CONFIRMATION ),
			array( 80, Decision::BLOCK_COD ),
			array( 100, Decision::BLOCK_COD ),
		);
	}

	public function test_score_is_clamped() {
		$this->assertSame( 100, $this->assess( array( new FixedScoreRule( 'a', 90 ), new FixedScoreRule( 'b', 90 ) ) )->score );
		$this->assertSame( 0, $this->assess( array( new FixedScoreRule( 'trusted', -30 ) ) )->score );
	}

	public function test_negative_rules_lower_the_score() {
		$result = $this->assess( array( new FixedScoreRule( 'risky', 30 ), new FixedScoreRule( 'trusted', -20 ) ) );
		$this->assertSame( 10, $result->score );
		$this->assertSame( Decision::ALLOW, $result->decision );
	}

	public function test_custom_thresholds() {
		$result = $this->assess( array( new FixedScoreRule( 'a', 30 ) ), array( Decision::REQUIRE_CONFIRMATION => 30 ) );
		$this->assertSame( Decision::REQUIRE_CONFIRMATION, $result->decision );
	}

	public function test_thresholds_must_be_ascending() {
		$this->expectException( \InvalidArgumentException::class );
		new RiskEngine( array(), array( Decision::REQUIRE_OTP => 60 ) );
	}

	public function test_rules_must_implement_interface() {
		$this->expectException( \InvalidArgumentException::class );
		new RiskEngine( array( new \stdClass() ) );
	}

	public function test_throwing_rule_is_skipped_and_reported() {
		$engine = new RiskEngine( array( new FixedScoreRule( 'broken', 50, true ), new FixedScoreRule( 'ok', 25 ) ) );
		$result = $engine->assess( OrderContext::from_array( array() ) );

		$this->assertSame( 25, $result->score );
		$this->assertSame( array( 'broken: boom' ), $engine->errors() );
	}

	public function test_same_rule_id_registered_twice_keeps_the_last() {
		$engine = new RiskEngine( array( new FixedScoreRule( 'a', 10 ), new FixedScoreRule( 'a', 40 ) ) );
		$this->assertSame( array( 'a' ), $engine->rule_ids() );
		$this->assertSame( 40, $engine->assess( OrderContext::from_array( array() ) )->score );
	}

	public function test_reasons_are_sorted_and_signed() {
		$result = $this->assess( array( new FixedScoreRule( 'low', 5 ), new FixedScoreRule( 'high', 40 ), new FixedScoreRule( 'neg', -10 ) ) );
		$this->assertSame( array( 'Reason high (+40)', 'Reason low (+5)', 'Reason neg (-10)' ), $result->reasons() );
		$this->assertSame( 35, $result->to_array()['score'] );
		$this->assertSame( array( 'rule' => 'low', 'score' => 5, 'reason' => 'Reason low' ), $result->to_array()['results'][0] );
	}

	public function test_decision_helpers() {
		$this->assertTrue( Decision::at_least( Decision::BLOCK_COD, Decision::REQUIRE_OTP ) );
		$this->assertFalse( Decision::at_least( Decision::ALLOW, Decision::REQUIRE_OTP ) );
		$this->assertFalse( Decision::at_least( 'unknown', Decision::ALLOW ) );
		$this->assertSame( Decision::REQUIRE_CONFIRMATION, Decision::stricter( Decision::REQUIRE_OTP, Decision::REQUIRE_CONFIRMATION ) );
	}

	public function test_order_context_from_array() {
		$ctx = OrderContext::from_array(
			array(
				'phone'            => ' 0300 0000001 ',
				'total'            => '4500.50',
				'completed_orders' => 2,
				'failed_orders'    => '1',
				'recent_orders'    => -3,
				'city'             => array( 'not scalar' ),
			)
		);
		$this->assertSame( '0300 0000001', $ctx->phone );
		$this->assertSame( '+923000000001', $ctx->phone_e164 );
		$this->assertSame( 4500.5, $ctx->total );
		$this->assertSame( 3, $ctx->previous_orders );
		$this->assertSame( 0, $ctx->recent_orders );
		$this->assertSame( '', $ctx->city );
		$this->assertFalse( $ctx->is_first_order() );
		$this->assertTrue( OrderContext::from_array( array() )->is_first_order() );
	}
}
