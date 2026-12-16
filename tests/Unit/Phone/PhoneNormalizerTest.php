<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Phone;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;
use PHPUnit\Framework\TestCase;

final class PhoneNormalizerTest extends TestCase {

	/**
	 * @dataProvider mobile_inputs
	 */
	public function test_normalizes_common_mobile_formats( $input ) {
		$this->assertSame( '+923000000001', PhoneNormalizer::normalize( $input ) );
	}

	public function mobile_inputs() {
		return array(
			'local'              => array( '03000000001' ),
			'local spaced'       => array( '0300 0000001' ),
			'local dashed'       => array( '0300-0000001' ),
			'no trunk zero'      => array( '3001234567' ),
			'e164'               => array( '+923000000001' ),
			'e164 spaced'        => array( '+92 300 1234567' ),
			'country no plus'    => array( '923000000001' ),
			'international 0092' => array( '0092 300 1234567' ),
			'stray zero'         => array( '+92 0300 0000001' ),
			'dots and brackets'  => array( '(0300) 123.4567' ),
		);
	}

	/**
	 * @dataProvider invalid_inputs
	 */
	public function test_rejects_invalid_numbers( $input ) {
		$this->assertNull( PhoneNormalizer::normalize( $input ) );
	}

	public function invalid_inputs() {
		return array(
			'empty'          => array( '' ),
			'letters'        => array( '0300-CALLNOW' ),
			'too short'      => array( '0300 12345' ),
			'too long'       => array( '0300 00000018' ),
			'other country'  => array( '+44 7700 900123' ),
			'plus in middle' => array( '0300+1234567' ),
			'array'          => array( array( '03000000001' ) ),
			'null'           => array( null ),
		);
	}

	public function test_normalizes_landlines() {
		$this->assertSame( '+922134567890', PhoneNormalizer::normalize( '(021) 3456 7890' ) );
		$this->assertSame( '+924235761234', PhoneNormalizer::normalize( '042-35761234' ) );
	}

	public function test_is_mobile() {
		$this->assertTrue( PhoneNormalizer::is_mobile( '0300 0000012' ) );
		$this->assertFalse( PhoneNormalizer::is_mobile( '021 34567890' ) );
		$this->assertFalse( PhoneNormalizer::is_mobile( 'nope' ) );
	}

	public function test_local_format() {
		$this->assertSame( '0300 0000001', PhoneNormalizer::to_local( '+923000000001' ) );
		$this->assertSame( '021 34567890', PhoneNormalizer::to_local( '+922134567890' ) );
		$this->assertSame( '0992 123456', PhoneNormalizer::to_local( '0992 123456' ) );
		$this->assertNull( PhoneNormalizer::to_local( 'x' ) );
	}

	public function test_whatsapp_digits() {
		$this->assertSame( '923000000001', PhoneNormalizer::to_whatsapp( '0300 0000001' ) );
		$this->assertNull( PhoneNormalizer::to_whatsapp( '123' ) );
	}

	public function test_mask_hides_middle_digits() {
		$this->assertSame( '+92 300 ***4567', PhoneNormalizer::mask( '03000000001' ) );
		$this->assertSame( '***', PhoneNormalizer::mask( 'bad' ) );
	}

	public function test_landline_area_code() {
		$this->assertSame( '21', PhoneNormalizer::landline_area_code( '021 34567890' ) );
		$this->assertSame( '992', PhoneNormalizer::landline_area_code( '0992 123456' ) );
		$this->assertNull( PhoneNormalizer::landline_area_code( '0300 0000001' ) );
	}
}
