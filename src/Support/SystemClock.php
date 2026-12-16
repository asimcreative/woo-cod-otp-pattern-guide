<?php
/**
 * Real clock.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Wall-clock time.
 */
final class SystemClock implements ClockInterface {

	/**
	 * {@inheritDoc}
	 */
	public function now() {
		return time();
	}
}
