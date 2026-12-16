<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\CityPhoneMismatchRule;

final class CityPhoneMismatchRuleTest extends RuleTestCase {

	public function test_junk_city() {
		$rule = new CityPhoneMismatchRule();
		$this->assertScore( 20, $rule, $this->ctx( array( 'city' => 'xy' ) ) );
		$this->assertScore( 20, $rule, $this->ctx( array( 'city' => '12345' ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'city' => '' ) ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'city' => 'کراچی' ) ) ) );
	}

	public function test_mobile_numbers_are_not_tied_to_a_city() {
		$this->assertNull( ( new CityPhoneMismatchRule() )->evaluate( $this->ctx( array( 'city' => 'Quetta' ) ) ) );
	}

	public function test_landline_area_code_against_city() {
		$rule = new CityPhoneMismatchRule( 10, 25 );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'phone' => '021 34567890', 'city' => 'Karachi' ) ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'phone' => '051 2345678', 'city' => 'Rawalpindi Cantt' ) ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'phone' => '0992 123456', 'city' => 'Abbottabad' ) ) ) );
		$this->assertNull( $rule->evaluate( $this->ctx( array( 'phone' => '0244 123456', 'city' => 'Nawabshah' ) ) ), 'Unknown area codes are ignored' );

		$result = $this->assertScore( 25, $rule, $this->ctx( array( 'phone' => '042 35761234', 'city' => 'Karachi' ) ) );
		$this->assertSame( 'Landline area code 042 is Lahore, but the city is "Karachi"', $result->reason );
	}
}
