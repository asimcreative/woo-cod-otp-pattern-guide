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
		$this->assertSame( array( '[wcop-otp] To +923000000001: 123456 is your code' ), $received );
		$this->assertSame( $received, $provider->lines() );
	}

	public function test_null_provider_refuses_everything() {
		$provider = new NullProvider();
		$this->assertSame( 'null', $provider->id() );
		$this->assertFalse( $provider->send( '+923000000001', 'hello' ) );
	}
}
