<?php
/**
 * One-time code issuing and checking.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp;

use AsimSaleem\WooCodOtp\Otp\Provider\OtpProviderInterface;
use AsimSaleem\WooCodOtp\Otp\Store\OtpStoreInterface;
use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;
use AsimSaleem\WooCodOtp\Support\ClockInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Issues and checks phone verification codes.
 *
 * Security rules, independent of the delivery provider:
 * - Codes come from random_int() and are never stored. Only an HMAC of
 *   "phone|code" keyed with a site secret is kept, so a leaked database or
 *   object cache does not reveal live codes.
 * - Codes expire (ttl), allow a limited number of wrong guesses
 *   (max_attempts), and are single use.
 * - Resending is throttled per phone (resend_cooldown) and the number of
 *   sends is capped per phone and per IP address in a fixed window, which
 *   limits SMS cost abuse ("SMS pumping") and brute force.
 * - Store keys are HMACs too, so phone numbers and IPs are not readable from
 *   transient names.
 */
final class OtpService {

	/**
	 * Seconds a challenge is kept after it expires, so the customer sees
	 * "expired" instead of "no code was sent".
	 *
	 * @var int
	 */
	const GRACE = 600;

	/**
	 * Default configuration.
	 *
	 * @var array
	 */
	const DEFAULTS = array(
		'code_length'         => 6,
		'ttl'                 => 300,
		'max_attempts'        => 5,
		'resend_cooldown'     => 60,
		'max_sends_per_phone' => 5,
		'max_sends_per_ip'    => 10,
		'rate_window'         => 3600,
		'verified_ttl'        => 1800,
		'shop_name'           => 'our store',
		'message'             => '{code} is your {shop} verification code. It expires in {minutes} minutes. Do not share it with anyone.',
	);

	/**
	 * Store.
	 *
	 * @var OtpStoreInterface
	 */
	private $store;

	/**
	 * Delivery provider.
	 *
	 * @var OtpProviderInterface
	 */
	private $provider;

	/**
	 * Clock.
	 *
	 * @var ClockInterface
	 */
	private $clock;

	/**
	 * HMAC key.
	 *
	 * @var string
	 */
	private $secret;

	/**
	 * Effective configuration.
	 *
	 * @var array
	 */
	private $config;

	/**
	 * Code generator: function ( int $length ): string.
	 *
	 * @var callable
	 */
	private $generator;

	/**
	 * Constructor.
	 *
	 * @param OtpStoreInterface    $store     Store.
	 * @param OtpProviderInterface $provider  Delivery provider.
	 * @param ClockInterface       $clock     Clock.
	 * @param string               $secret    Site secret for HMACs (for example wp_salt( 'auth' )).
	 * @param array                $config    Overrides for DEFAULTS.
	 * @param callable|null        $generator Optional code generator, for tests.
	 *
	 * @throws \InvalidArgumentException When the secret is too short.
	 */
	public function __construct( OtpStoreInterface $store, OtpProviderInterface $provider, ClockInterface $clock, $secret, array $config = array(), $generator = null ) {
		if ( ! is_string( $secret ) || strlen( $secret ) < 16 ) {
			throw new \InvalidArgumentException( 'The OTP secret must be at least 16 characters.' );
		}
		$this->store     = $store;
		$this->provider  = $provider;
		$this->clock     = $clock;
		$this->secret    = $secret;
		$this->config    = array_merge( self::DEFAULTS, $config );
		$this->generator = null === $generator ? array( __CLASS__, 'random_code' ) : $generator;

		$this->config['code_length'] = max( 4, min( 10, (int) $this->config['code_length'] ) );
		foreach ( array( 'ttl', 'max_attempts', 'resend_cooldown', 'max_sends_per_phone', 'max_sends_per_ip', 'rate_window', 'verified_ttl' ) as $key ) {
			$this->config[ $key ] = max( 0, (int) $this->config[ $key ] );
		}
		$this->config['ttl']          = max( 30, $this->config['ttl'] );
		$this->config['max_attempts'] = max( 1, $this->config['max_attempts'] );
	}

	/**
	 * Create a code and deliver it.
	 *
	 * @param string $phone Phone as typed.
	 * @param string $ip    Client IP address, or '' to skip the IP limit.
	 * @return SendResult
	 */
	public function send( $phone, $ip = '' ) {
		$e164 = PhoneNormalizer::normalize( $phone );
		if ( null === $e164 || ! PhoneNormalizer::is_mobile( $e164 ) ) {
			return new SendResult( SendResult::INVALID_PHONE );
		}
		$now = $this->clock->now();

		$challenge = $this->store->get( $this->key( 'otp', $e164 ) );
		if ( null !== $challenge ) {
			$wait = (int) $challenge['sent_at'] + $this->config['resend_cooldown'] - $now;
			if ( $wait > 0 ) {
				return new SendResult( SendResult::COOLDOWN, $wait );
			}
		}

		$limits = array( array( $this->key( 'rate-phone', $e164 ), $this->config['max_sends_per_phone'] ) );
		if ( '' !== (string) $ip ) {
			$limits[] = array( $this->key( 'rate-ip', (string) $ip ), $this->config['max_sends_per_ip'] );
		}
		foreach ( $limits as $limit ) {
			$counter = $this->counter( $limit[0] );
			if ( $limit[1] > 0 && $counter['count'] >= $limit[1] ) {
				return new SendResult( SendResult::RATE_LIMITED, max( 1, $counter['window_ends'] - $now ) );
			}
		}
		foreach ( $limits as $limit ) {
			$this->bump( $limit[0] );
		}

		$code    = (string) call_user_func( $this->generator, $this->config['code_length'] );
		$message = strtr(
			$this->config['message'],
			array(
				'{code}'    => $code,
				'{shop}'    => $this->config['shop_name'],
				'{minutes}' => (string) (int) ceil( $this->config['ttl'] / 60 ),
			)
		);

		if ( ! $this->provider->send( $e164, $message ) ) {
			return new SendResult( SendResult::PROVIDER_FAILED );
		}

		$this->store->set(
			$this->key( 'otp', $e164 ),
			array(
				'hash'     => $this->hash_code( $e164, $code ),
				'sent_at'  => $now,
				'expires'  => $now + $this->config['ttl'],
				'attempts' => 0,
			),
			max( $this->config['ttl'], $this->config['resend_cooldown'] ) + self::GRACE
		);

		return new SendResult( SendResult::SENT, $this->config['resend_cooldown'], $this->config['ttl'] );
	}

	/**
	 * Check a code typed by the customer.
	 *
	 * @param string $phone Phone as typed.
	 * @param string $code  Code as typed (spaces and dashes are ignored, Urdu
	 *                      and Arabic-Indic digits count as 0-9).
	 * @return VerifyResult
	 */
	public function verify( $phone, $code ) {
		$e164 = PhoneNormalizer::normalize( $phone );
		if ( null === $e164 ) {
			return new VerifyResult( VerifyResult::INVALID_PHONE );
		}
		$key       = $this->key( 'otp', $e164 );
		$challenge = $this->store->get( $key );
		$now       = $this->clock->now();
		$max       = $this->config['max_attempts'];

		if ( null === $challenge ) {
			return new VerifyResult( VerifyResult::NOT_FOUND );
		}
		if ( $now >= (int) $challenge['expires'] ) {
			$this->store->delete( $key );
			return new VerifyResult( VerifyResult::EXPIRED );
		}
		if ( (int) $challenge['attempts'] >= $max ) {
			return new VerifyResult( VerifyResult::TOO_MANY_ATTEMPTS );
		}

		$code = preg_replace( '/[\s\-]/', '', self::ascii_digits( (string) $code ) );
		if ( 1 === preg_match( '/^[0-9]+$/', $code ) && hash_equals( (string) $challenge['hash'], $this->hash_code( $e164, $code ) ) ) {
			$this->store->delete( $key );
			$this->store->set( $this->key( 'verified', $e164 ), array( 'at' => $now ), max( 1, $this->config['verified_ttl'] ) );
			return new VerifyResult( VerifyResult::VERIFIED );
		}

		$challenge['attempts'] = (int) $challenge['attempts'] + 1;
		// Keep the locked challenge until it expires so a new code still has to wait for the cooldown.
		$this->store->set( $key, $challenge, max( 1, max( (int) $challenge['expires'], (int) $challenge['sent_at'] + $this->config['resend_cooldown'] ) + self::GRACE - $now ) );
		$left = $max - $challenge['attempts'];

		return $left > 0
			? new VerifyResult( VerifyResult::INVALID_CODE, $left )
			: new VerifyResult( VerifyResult::TOO_MANY_ATTEMPTS );
	}

	/**
	 * Whether the phone was verified recently (within verified_ttl).
	 *
	 * @param string $phone Phone as typed.
	 * @return bool
	 */
	public function is_verified( $phone ) {
		$e164 = PhoneNormalizer::normalize( $phone );
		return null !== $e164 && null !== $this->store->get( $this->key( 'verified', $e164 ) );
	}

	/**
	 * Use up a verification, for example once the order is placed.
	 *
	 * @param string $phone Phone as typed.
	 * @return void
	 */
	public function consume_verification( $phone ) {
		$e164 = PhoneNormalizer::normalize( $phone );
		if ( null !== $e164 ) {
			$this->store->delete( $this->key( 'verified', $e164 ) );
		}
	}

	/**
	 * Effective configuration.
	 *
	 * @return array
	 */
	public function config() {
		return $this->config;
	}

	/**
	 * Default generator: uniformly random digits, zero padded.
	 *
	 * @param int $length Number of digits.
	 * @return string
	 */
	public static function random_code( $length ) {
		$code = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$code .= (string) random_int( 0, 9 );
		}
		return $code;
	}

	/**
	 * HMAC of phone and code.
	 *
	 * @param string $e164 Phone.
	 * @param string $code Code.
	 * @return string
	 */
	/**
	 * Convert Urdu (Extended Arabic-Indic, U+06F0-U+06F9) and Arabic-Indic
	 * (U+0660-U+0669) digits to ASCII, so a code typed on an Urdu keyboard
	 * is not counted as a wrong attempt.
	 *
	 * @param string $text Text as typed.
	 * @return string
	 */
	private static function ascii_digits( $text ) {
		$map = array();
		for ( $i = 0; $i <= 9; $i++ ) {
			$map[ html_entity_decode( '&#' . ( 0x06F0 + $i ) . ';', ENT_QUOTES, 'UTF-8' ) ] = (string) $i;
			$map[ html_entity_decode( '&#' . ( 0x0660 + $i ) . ';', ENT_QUOTES, 'UTF-8' ) ] = (string) $i;
		}
		return strtr( $text, $map );
	}

		private function hash_code( $e164, $code ) {
		return hash_hmac( 'sha256', $e164 . '|' . $code, $this->secret );
	}

	/**
	 * Store key: prefix plus a truncated HMAC of the subject.
	 *
	 * @param string $prefix  Purpose.
	 * @param string $subject Phone or IP.
	 * @return string
	 */
	private function key( $prefix, $subject ) {
		return 'wcop_' . $prefix . '_' . substr( hash_hmac( 'sha256', $prefix . '|' . $subject, $this->secret ), 0, 24 );
	}

	/**
	 * Current fixed-window counter.
	 *
	 * @param string $key Key.
	 * @return array{count:int, window_ends:int}
	 */
	private function counter( $key ) {
		$value = $this->store->get( $key );
		if ( null === $value ) {
			return array(
				'count'       => 0,
				'window_ends' => $this->clock->now() + $this->config['rate_window'],
			);
		}
		return array(
			'count'       => (int) $value['count'],
			'window_ends' => (int) $value['window_ends'],
		);
	}

	/**
	 * Increment a counter, keeping its window.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	private function bump( $key ) {
		$counter = $this->counter( $key );
		++$counter['count'];
		$this->store->set( $key, $counter, max( 1, $counter['window_ends'] - $this->clock->now() ) );
	}
}
