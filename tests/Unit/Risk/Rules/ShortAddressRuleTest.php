<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\Rules\ShortAddressRule;

final class ShortAddressRuleTest extends RuleTestCase {

	/**
	 * @dataProvider addresses
	 */
	public function test_addresses( $address, $flagged ) {
		$result = ( new ShortAddressRule() )->evaluate( $this->ctx( array( 'address' => $address ) ) );
		$this->assertSame( $flagged, null !== $result, $address );
	}

	public function addresses() {
		return array(
			'full'             => array( 'House 12, Street 4, Block B, Gulshan-e-Iqbal', false ),
			'urdu'             => array( 'مکان نمبر 12، گلی 4، بلاک بی، گلشن اقبال', false ),
			'city only'        => array( 'Karachi', true ),
			'empty'            => array( '', true ),
			'two long words'   => array( 'Gulshanabadcolony Karachiwala', true ),
			'digits only'      => array( '123 456 789 101112 13', true ),
			'padded spaces'    => array( "   abc    \n  def   ", true ),
		);
	}

	public function test_reason_and_custom_limits() {
		$result = $this->assertScore( 15, new ShortAddressRule(), $this->ctx( array( 'address' => 'Gulberg' ) ) );
		$this->assertSame( 'Address is too short to deliver to (7 characters, 1 words)', $result->reason );
		$this->assertNull( ( new ShortAddressRule( 5, 1 ) )->evaluate( $this->ctx( array( 'address' => 'Gulberg' ) ) ) );
	}
}
