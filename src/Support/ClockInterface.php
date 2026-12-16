<?php
/**
 * Clock contract.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Source of the current time, injected so expiry and cooldown rules can be
 * tested without sleeping.
 */
interface ClockInterface {

	/**
	 * Current Unix timestamp in seconds.
	 *
	 * @return int
	 */
	public function now();
}
