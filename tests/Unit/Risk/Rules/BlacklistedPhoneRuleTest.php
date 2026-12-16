<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Risk\Rules\BlacklistedPhoneRule;

final class BlacklistedPhoneRuleTest extends RuleTestCase {

	public function test_listed_phone_scores_with_note() {
		$rule   = new BlacklistedPhoneRule( Blacklist::from_text( '+92 300 0000005 # refused twice' ) );
		$result = $this->assertScore( 100, $rule, $this->ctx() );
		$this->assertSame( 'Phone is on the blacklist: refused twice', $result->reason );
	}

	public function test_unlisted_or_invalid_phone_is_ignored() {
		$rule = new BlacklistedPhoneRule( Blacklist::from_text( '0311 0000004' ), 60 );
		$this->assertNull( $rule->evaluate( $this->ctx() ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'phone' => 'none' ) ) ) );
		$this->assertScore( 60, $rule, $this->ctx( array( 'phone' => '03110000004' ) ) );
	}
}
