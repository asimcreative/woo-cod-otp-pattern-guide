<?php
/**
 * Short-lived key/value storage for OTP challenges and counters.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Store;

defined( 'ABSPATH' ) || exit;

/**
 * Keys are already hashed by OtpService and are at most 48 characters, so
 * they fit WordPress transient names, Redis keys or a database column.
 * Values are small arrays of scalars.
 */
interface OtpStoreInterface {

	/**
	 * Read a value, or null when missing or expired.
	 *
	 * @param string $key Key.
	 * @return array|null
	 */
	public function get( $key );

	/**
	 * Write a value that expires after $ttl seconds.
	 *
	 * @param string $key   Key.
	 * @param array  $value Value.
	 * @param int    $ttl   Lifetime in seconds (at least 1).
	 * @return void
	 */
	public function set( $key, array $value, $ttl );

	/**
	 * Remove a value.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	public function delete( $key );
}
