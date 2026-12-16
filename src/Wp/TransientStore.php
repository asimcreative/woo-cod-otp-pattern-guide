<?php
/**
 * OTP store backed by WordPress transients.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

use AsimSaleem\WooCodOtp\Otp\Store\OtpStoreInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Uses the object cache when one is installed (Redis, Memcached), otherwise
 * the options table. Transients can disappear early; that only means a
 * customer asks for a new code, never that a check is skipped.
 */
final class TransientStore implements OtpStoreInterface {

	/**
	 * Read a value.
	 *
	 * @param string $key Key.
	 * @return array|null
	 */
	public function get( $key ) {
		$value = get_transient( $key );
		return is_array( $value ) ? $value : null;
	}

	/**
	 * Write a value.
	 *
	 * @param string $key   Key.
	 * @param array  $value Value.
	 * @param int    $ttl   Lifetime in seconds.
	 * @return void
	 */
	public function set( $key, array $value, $ttl ) {
		set_transient( $key, $value, max( 1, (int) $ttl ) );
	}

	/**
	 * Remove a value.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	public function delete( $key ) {
		delete_transient( $key );
	}
}
