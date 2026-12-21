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
			'no trunk zero'      => array( '3000000001' ),
			'e164'               => array( '+923000000001' ),
			'e164 spaced'        => array( '+92 300 0000001' ),
			'country no plus'    => array( '923000000001' ),
			'international 0092' => array( '0092 300 0000001' ),
			'stray zero'         => array( '+92 0300 0000001' ),
			'dots and brackets'  => array( '(0300) 000.0001' ),
			'direction marks'    => array( "\u{202A}+92 300 0000001\u{202C}" ),
			'non-breaking space' => array( "0300\u{00A0}0000001" ),
			'zero-width space'   => array( "\u{200B}03000000001" ),
			'en dash'            => array( "0300\u{2013}0000001" ),
			'urdu digits'        => array( "\u{06F0}\u{06F3}\u{06F0}\u{06F0} \u{06F0}\u{06F0}\u{06F0}\u{06F0}\u{06F0}\u{06F0}\u{06F1}" ),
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
			'too short'      => array( '0300 00000' ),
			'too long'       => array( '0300 00000001' ),
			'other country'  => array( '+44 7700 900123' ),
			'plus in middle' => array( '0300+0000001' ),
			'not utf-8'      => array( "0300 000000\xC3" ),
			'array'          => array( array( '03000000001' ) ),
			'null'           => array( null ),
		);
	}

	public function test_normalizes_landlines() {
		$this->assertSame( '+922130000001', PhoneNormalizer::normalize( '(021) 3000 0001' ) );
		$this->assertSame( '+924230000002', PhoneNormalizer::normalize( '042-30000002' ) );
	}

	public function test_is_mobile() {
		$this->assertTrue( PhoneNormalizer::is_mobile( '0345 0000001' ) );
		$this->assertFalse( PhoneNormalizer::is_mobile( '021 30000001' ) );
		$this->assertFalse( PhoneNormalizer::is_mobile( 'nope' ) );
	}

	public function test_local_format() {
		$this->assertSame( '0300 0000001', PhoneNormalizer::to_local( '+923000000001' ) );
		$this->assertSame( '021 30000001', PhoneNormalizer::to_local( '+922130000001' ) );
		$this->assertSame( '0992 300004', PhoneNormalizer::to_local( '0992 300004' ) );
		$this->assertNull( PhoneNormalizer::to_local( 'x' ) );
	}

	public function test_whatsapp_digits() {
		$this->assertSame( '923000000001', PhoneNormalizer::to_whatsapp( '0300 0000001' ) );
		$this->assertNull( PhoneNormalizer::to_whatsapp( '123' ) );
	}

	public function test_mask_hides_middle_digits() {
		$this->assertSame( '+92 300 ***0001', PhoneNormalizer::mask( '03000000001' ) );
		$this->assertSame( '***', PhoneNormalizer::mask( 'bad' ) );
	}

	public function test_landline_area_code() {
		$this->assertSame( '21', PhoneNormalizer::landline_area_code( '021 30000001' ) );
		$this->assertSame( '992', PhoneNormalizer::landline_area_code( '0992 300004' ) );
		$this->assertNull( PhoneNormalizer::landline_area_code( '0300 0000001' ) );
	}
}
