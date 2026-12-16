<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit;

use AsimSaleem\WooCodOtp\Settings;
use PHPUnit\Framework\TestCase;

/**
 * uninstall.php keeps its own list (it runs without the plugin loaded), so
 * make sure it matches Settings::DEFAULTS.
 */
final class UninstallTest extends TestCase {

	public function test_uninstall_removes_every_option() {
		$source = (string) file_get_contents( dirname( __DIR__, 2 ) . '/uninstall.php' );
		foreach ( array_keys( Settings::DEFAULTS ) as $key ) {
			$this->assertStringContainsString( "'" . $key . "'", $source, $key );
		}
		$this->assertSame( 22, count( Settings::option_names() ) );
		$this->assertSame( 'wcop_blacklist', Settings::option_names()[21] );
	}
}
