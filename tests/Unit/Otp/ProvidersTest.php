<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Otp;

use AsimSaleem\WooCodOtp\Otp\Provider\LogProvider;
use AsimSaleem\WooCodOtp\Otp\Provider\NullProvider;
use PHPUnit\Framework\TestCase;

final class ProvidersTest extends TestCase {

	public function test_log_provider_passes_line_to_logger() {
		$received = array();
		$provider = new LogProvider(
			static function ( $line ) use ( &$received ) {
				$received[] = $line;
			}
		);

		$this->assertSame( 'log', $provider->id() );
		$this->assertTrue( $provider->send( '+923000000001', '123456 is your code' ) );
		$this->assertSame( array( '[wcop-otp] To +923000000001: ****56 is your code' ), $received );
		$this->assertSame( $received, $provider->lines() );
	}

	public function test_log_provider_never_logs_the_plain_code_by_default() {
		$received = array();
		$provider = new LogProvider(
			static function ( $line ) use ( &$received ) {
				$received[] = $line;
			}
		);
		$provider->send( '+923000000001', 'Code 98765432 for Example Store 2. It expires in 5 minutes.' );

		$this->assertStringNotContainsString( '98765432', $received[0] );
		$this->assertStringContainsString( 'Code ******32 for Example Store 2. It expires in 5 minutes.', $received[0] );
	}

	public function test_mask_codes() {
		$this->assertSame( '**34 and ********90', LogProvider::mask_codes( '1234 and 1234567890' ) );
		$this->assertSame( 'expires in 5 or 120 minutes', LogProvider::mask_codes( 'expires in 5 or 120 minutes' ) );
		$this->assertSame( '', LogProvider::mask_codes( '' ) );
	}

	public function test_full_codes_only_on_request_and_never_to_error_log() {
		$received = array();
		$provider = new LogProvider(
			static function ( $line ) use ( &$received ) {
				$received[] = $line;
			},
			true
		);
		$provider->send( '+923000000001', '123456 is your code' );
		$this->assertSame( array( '[wcop-otp] To +923000000001: 123456 is your code' ), $received );

	}

	public function test_error_log_gets_masked_codes_even_when_full_codes_are_requested() {
		$file     = tempnam( sys_get_temp_dir(), 'wcop' );
		$previous = ini_set( 'error_log', $file );
		try {
			( new LogProvider( null, true ) )->send( '+923000000001', '123456 is your code' );
		} finally {
			ini_set( 'error_log', (string) $previous );
		}
		$logged = (string) file_get_contents( $file );
		unlink( $file );

		$this->assertStringContainsString( '[wcop-otp] To +923000000001: ****56 is your code', $logged );
		$this->assertStringNotContainsString( '123456', $logged );
	}

	public function test_null_provider_refuses_everything() {
		$provider = new NullProvider();
		$this->assertSame( 'null', $provider->id() );
		$this->assertFalse( $provider->send( '+923000000001', 'hello' ) );
	}
}
