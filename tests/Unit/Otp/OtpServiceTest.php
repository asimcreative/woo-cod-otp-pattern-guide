<?php
/**
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Tests\Unit\Otp;

use AsimSaleem\WooCodOtp\Otp\OtpService;
use AsimSaleem\WooCodOtp\Otp\Provider\LogProvider;
use AsimSaleem\WooCodOtp\Otp\Provider\NullProvider;
use AsimSaleem\WooCodOtp\Otp\SendResult;
use AsimSaleem\WooCodOtp\Otp\Store\InMemoryStore;
use AsimSaleem\WooCodOtp\Otp\VerifyResult;
use AsimSaleem\WooCodOtp\Support\FixedClock;
use PHPUnit\Framework\TestCase;

final class OtpServiceTest extends TestCase {

	const SECRET = 'test-secret-0123456789abcdef';
	const PHONE  = '0300 0000001';

	/** @var FixedClock */
	private $clock;

	/** @var InMemoryStore */
	private $store;

	/** @var LogProvider */
	private $provider;

	/** @var string[] */
	private $codes;

	protected function setUp(): void {
		$this->clock    = new FixedClock();
		$this->store    = new InMemoryStore( $this->clock );
		$this->provider = new LogProvider( static function () {} );
		$this->codes    = array( '123456', '654321', '111111', '222222', '333333', '444444', '555555' );
	}

	private function service( array $config = array() ) {
		$codes = &$this->codes;
		return new OtpService(
			$this->store,
			$this->provider,
			$this->clock,
			self::SECRET,
			$config,
			static function () use ( &$codes ) {
				return array_shift( $codes );
			}
		);
	}

	public function test_send_and_verify_happy_path() {
		$otp  = $this->service( array( 'shop_name' => 'Example Store' ) );
		$sent = $otp->send( self::PHONE, '203.0.113.5' );

		$this->assertTrue( $sent->is_sent() );
		$this->assertSame( 300, $sent->expires_in );
		$this->assertSame( 60, $sent->retry_after );
		$this->assertSame(
			array( '[wcop-otp] To +923000000001: ****56 is your Example Store verification code. It expires in 5 minutes. Do not share it with anyone.' ),
			$this->provider->lines()
		);

		$this->assertFalse( $otp->is_verified( self::PHONE ) );
		$this->assertTrue( $otp->verify( '+92 300 0000001', '123 456' )->is_verified() );
		$this->assertTrue( $otp->is_verified( '03000000001' ) );
	}

	public function test_plain_code_and_phone_are_never_stored() {
		$otp = $this->service();
		$otp->send( self::PHONE, '203.0.113.5' );

		$dump = json_encode( $this->store->all() ) . implode( ' ', array_keys( $this->store->all() ) );
		$this->assertStringNotContainsString( '123456', $dump );
		$this->assertStringNotContainsString( '3000000001', $dump );
		$this->assertStringNotContainsString( '203.0.113.5', $dump );

		foreach ( array_keys( $this->store->all() ) as $key ) {
			$this->assertLessThanOrEqual( 48, strlen( $key ) );
		}
	}

	public function test_code_is_single_use() {
		$otp = $this->service();
		$otp->send( self::PHONE );
		$this->assertTrue( $otp->verify( self::PHONE, '123456' )->is_verified() );
		$this->assertSame( VerifyResult::NOT_FOUND, $otp->verify( self::PHONE, '123456' )->status );
	}

	public function test_code_expires() {
		$otp = $this->service( array( 'ttl' => 120 ) );
		$otp->send( self::PHONE );
		$this->clock->advance( 120 );
		$this->assertSame( VerifyResult::EXPIRED, $otp->verify( self::PHONE, '123456' )->status );
	}

	public function test_wrong_code_counts_attempts_then_locks() {
		$otp = $this->service( array( 'max_attempts' => 3 ) );
		$otp->send( self::PHONE );

		$first = $otp->verify( self::PHONE, '000000' );
		$this->assertSame( VerifyResult::INVALID_CODE, $first->status );
		$this->assertSame( 2, $first->attempts_left );
		$this->assertSame( 1, $otp->verify( self::PHONE, '000001' )->attempts_left );
		$this->assertSame( VerifyResult::TOO_MANY_ATTEMPTS, $otp->verify( self::PHONE, '000002' )->status );

		// Even the right code is refused once locked.
		$this->assertSame( VerifyResult::TOO_MANY_ATTEMPTS, $otp->verify( self::PHONE, '123456' )->status );
		$this->assertFalse( $otp->is_verified( self::PHONE ) );
	}

	public function test_non_numeric_code_is_a_wrong_attempt() {
		$otp = $this->service();
		$otp->send( self::PHONE );
		$this->assertSame( VerifyResult::INVALID_CODE, $otp->verify( self::PHONE, 'abc' )->status );
	}

	public function test_urdu_and_arabic_indic_digits_are_accepted() {
		$otp = $this->service();
		$otp->send( self::PHONE );
		$this->assertTrue( $otp->verify( self::PHONE, "\u{06F1}\u{06F2}\u{06F3} \u{06F4}\u{06F5}\u{06F6}" )->is_verified() );

		$this->clock->advance( 60 );
		$otp->send( self::PHONE );
		$this->assertTrue( $otp->verify( self::PHONE, "\u{0666}\u{0665}\u{0664}\u{0663}\u{0662}\u{0661}" )->is_verified() );
	}

		public function test_code_for_another_phone_does_not_match() {
		$otp = $this->service();
		$otp->send( self::PHONE );
		$this->assertSame( VerifyResult::NOT_FOUND, $otp->verify( '0311 0000002', '123456' )->status );
	}

	public function test_resend_cooldown() {
		$otp = $this->service( array( 'resend_cooldown' => 60 ) );
		$otp->send( self::PHONE );

		$this->clock->advance( 20 );
		$again = $otp->send( self::PHONE );
		$this->assertSame( SendResult::COOLDOWN, $again->status );
		$this->assertSame( 40, $again->retry_after );

		$this->clock->advance( 40 );
		$this->assertTrue( $otp->send( self::PHONE )->is_sent() );

		// The new code replaces the old one.
		$this->assertSame( VerifyResult::INVALID_CODE, $otp->verify( self::PHONE, '123456' )->status );
		$this->assertTrue( $otp->verify( self::PHONE, '654321' )->is_verified() );
	}

	public function test_lockout_still_respects_cooldown() {
		$otp = $this->service( array( 'max_attempts' => 1, 'resend_cooldown' => 60 ) );
		$otp->send( self::PHONE );
		$otp->verify( self::PHONE, '000000' );
		$this->assertSame( SendResult::COOLDOWN, $otp->send( self::PHONE )->status );
	}

	public function test_rate_limit_per_phone() {
		$otp = $this->service( array( 'resend_cooldown' => 0, 'max_sends_per_phone' => 3, 'rate_window' => 600 ) );
		for ( $i = 0; $i < 3; $i++ ) {
			$this->assertTrue( $otp->send( self::PHONE )->is_sent() );
			$this->clock->advance( 10 );
		}
		$limited = $otp->send( self::PHONE );
		$this->assertSame( SendResult::RATE_LIMITED, $limited->status );
		$this->assertSame( 570, $limited->retry_after );

		$this->clock->advance( 570 );
		$this->assertTrue( $otp->send( self::PHONE )->is_sent() );
	}

	public function test_rate_limit_per_ip_across_phones() {
		$otp    = $this->service( array( 'max_sends_per_ip' => 2 ) );
		$phones = array( '03000000011', '03000000012', '03000000013' );

		$this->assertTrue( $otp->send( $phones[0], '198.51.100.7' )->is_sent() );
		$this->assertTrue( $otp->send( $phones[1], '198.51.100.7' )->is_sent() );
		$this->assertSame( SendResult::RATE_LIMITED, $otp->send( $phones[2], '198.51.100.7' )->status );
		$this->assertTrue( $otp->send( $phones[2], '198.51.100.8' )->is_sent() );
	}

	public function test_rejects_landlines_and_invalid_numbers() {
		$otp = $this->service();
		$this->assertSame( SendResult::INVALID_PHONE, $otp->send( '021 30000001' )->status );
		$this->assertSame( SendResult::INVALID_PHONE, $otp->send( 'not a phone' )->status );
		$this->assertSame( VerifyResult::INVALID_PHONE, $otp->verify( 'not a phone', '1' )->status );
		$this->assertSame( array(), $this->provider->lines() );
	}

	public function test_provider_failure_stores_no_challenge() {
		$otp    = new OtpService( $this->store, new NullProvider(), $this->clock, self::SECRET );
		$result = $otp->send( self::PHONE );

		$this->assertSame( SendResult::PROVIDER_FAILED, $result->status );
		$this->assertSame( VerifyResult::NOT_FOUND, $otp->verify( self::PHONE, '123456' )->status );
	}

	public function test_verification_expires_and_can_be_consumed() {
		$otp = $this->service( array( 'verified_ttl' => 600 ) );
		$otp->send( self::PHONE );
		$otp->verify( self::PHONE, '123456' );

		$otp->consume_verification( self::PHONE );
		$this->assertFalse( $otp->is_verified( self::PHONE ) );

		$this->clock->advance( 60 );
		$otp->send( self::PHONE );
		$otp->verify( self::PHONE, '654321' );
		$this->clock->advance( 600 );
		$this->assertFalse( $otp->is_verified( self::PHONE ) );
	}

	public function test_short_secret_is_refused() {
		$this->expectException( \InvalidArgumentException::class );
		new OtpService( $this->store, $this->provider, $this->clock, 'short' );
	}

	public function test_random_code_has_requested_length_and_digits_only() {
		for ( $i = 0; $i < 50; $i++ ) {
			$this->assertMatchesRegularExpression( '/^[0-9]{6}$/', OtpService::random_code( 6 ) );
		}
	}

	public function test_config_is_clamped() {
		$config = $this->service(
			array(
				'code_length'  => 2,
				'ttl'          => 5,
				'max_attempts' => 0,
			)
		)->config();
		$this->assertSame( 4, $config['code_length'] );
		$this->assertSame( 30, $config['ttl'] );
		$this->assertSame( 1, $config['max_attempts'] );
	}
}
