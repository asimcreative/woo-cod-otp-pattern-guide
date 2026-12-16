<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Blacklist;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use PHPUnit\Framework\TestCase;

final class BlacklistTest extends TestCase {

	const TEXT = "# Blocked after refused parcels\n0300 0000001  # refused 3 parcels\n\n+92 311 7654321\r\nnot a number\n0300-0000001 # duplicate, later note wins\n";

	public function test_parses_textarea_and_matches_any_format() {
		$list = Blacklist::from_text( self::TEXT );

		$this->assertSame( 2, $list->count() );
		$this->assertTrue( $list->contains( '+923000000001' ) );
		$this->assertTrue( $list->contains( '92 300 1234567' ) );
		$this->assertTrue( $list->contains( '03000000009' ) );
		$this->assertFalse( $list->contains( '0333 0000000' ) );
		$this->assertFalse( $list->contains( '' ) );
		$this->assertSame( 'duplicate, later note wins', $list->note( '03000000001' ) );
		$this->assertSame( '', $list->note( '03000000009' ) );
		$this->assertNull( $list->note( '03330000000' ) );
	}

	public function test_reports_invalid_lines() {
		$this->assertSame( array( 'not a number' ), Blacklist::invalid_lines( self::TEXT ) );
	}

	public function test_round_trips_to_sorted_local_text() {
		$text = Blacklist::from_text( self::TEXT )->to_text();
		$this->assertSame( "0300 0000001  # duplicate, later note wins\n0300 0000009", $text );
		$this->assertSame( $text, Blacklist::from_text( $text )->to_text() );
	}

	public function test_with_and_without_return_copies() {
		$empty = new Blacklist();
		$one   = $empty->with( '0300 0000002', "fake # order\nagain" );

		$this->assertSame( 0, $empty->count() );
		$this->assertSame( array( '+923000000002' => 'fake   order again' ), $one->all() );
		$this->assertSame( 0, $one->without( '+92 345 1112223' )->count() );
		$this->assertSame( 1, $one->without( 'garbage' )->count() );
	}

	public function test_with_rejects_invalid_phone() {
		$this->expectException( \InvalidArgumentException::class );
		( new Blacklist() )->with( '12345' );
	}
}
