<?php
/**
 * Array-backed store.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Store;

use AsimSaleem\WooCodOtp\Support\ClockInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps values for the current PHP process only. Meant for tests.
 */
final class InMemoryStore implements OtpStoreInterface {

	/**
	 * Clock used for expiry.
	 *
	 * @var ClockInterface
	 */
	private $clock;

	/**
	 * Entries: key => array( 'value' => array, 'expires' => int ).
	 *
	 * @var array
	 */
	private $items = array();

	/**
	 * Constructor.
	 *
	 * @param ClockInterface $clock Clock.
	 */
	public function __construct( ClockInterface $clock ) {
		$this->clock = $clock;
	}

	/**
	 * Read a value.
	 *
	 * @param string $key Key.
	 * @return array|null
	 */
	public function get( $key ) {
		if ( ! isset( $this->items[ $key ] ) ) {
			return null;
		}
		if ( $this->items[ $key ]['expires'] <= $this->clock->now() ) {
			unset( $this->items[ $key ] );
			return null;
		}
		return $this->items[ $key ]['value'];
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
		$this->items[ $key ] = array(
			'value'   => $value,
			'expires' => $this->clock->now() + max( 1, (int) $ttl ),
		);
	}

	/**
	 * Remove a value.
	 *
	 * @param string $key Key.
	 * @return void
	 */
	public function delete( $key ) {
		unset( $this->items[ $key ] );
	}

	/**
	 * All stored keys and values that have not expired (for assertions).
	 *
	 * @return array
	 */
	public function all() {
		$out = array();
		foreach ( array_keys( $this->items ) as $key ) {
			$value = $this->get( $key );
			if ( null !== $value ) {
				$out[ $key ] = $value;
			}
		}
		return $out;
	}
}
