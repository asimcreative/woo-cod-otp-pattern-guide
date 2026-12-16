<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Otp;

use AsimSaleem\WooCodOtp\Otp\Store\InMemoryStore;
use AsimSaleem\WooCodOtp\Support\FixedClock;
use PHPUnit\Framework\TestCase;

final class InMemoryStoreTest extends TestCase {

	public function test_values_expire_with_the_clock() {
		$clock = new FixedClock( 1000 );
		$store = new InMemoryStore( $clock );

		$store->set( 'a', array( 'n' => 1 ), 30 );
		$this->assertSame( array( 'n' => 1 ), $store->get( 'a' ) );

		$clock->advance( 29 );
		$this->assertNotNull( $store->get( 'a' ) );
		$clock->advance( 1 );
		$this->assertNull( $store->get( 'a' ) );
	}

	public function test_delete_and_all() {
		$store = new InMemoryStore( new FixedClock() );
		$store->set( 'a', array( 1 ), 10 );
		$store->set( 'b', array( 2 ), 10 );
		$store->delete( 'a' );
		$this->assertSame( array( 'b' => array( 2 ) ), $store->all() );
		$this->assertNull( $store->get( 'missing' ) );
	}
}
