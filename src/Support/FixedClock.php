<?php
/**
 * Manually advanced clock.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Support;

defined( 'ABSPATH' ) || exit;

/**
 * A clock that only moves when told to. Used by the tests and useful for
 * your own.
 */
final class FixedClock implements ClockInterface {

	/**
	 * Current time.
	 *
	 * @var int
	 */
	private $now;

	/**
	 * Constructor.
	 *
	 * @param int $now Starting timestamp.
	 */
	public function __construct( $now = 1765843200 ) {
		$this->now = (int) $now;
	}

	/**
	 * Current Unix timestamp.
	 *
	 * @return int
	 */
	public function now() {
		return $this->now;
	}

	/**
	 * Move forward.
	 *
	 * @param int $seconds Seconds to add.
	 * @return void
	 */
	public function advance( $seconds ) {
		$this->now += (int) $seconds;
	}
}
