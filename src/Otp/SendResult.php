<?php
/**
 * Outcome of OtpService::send().
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of a send request.
 */
final class SendResult {

	const SENT            = 'sent';
	const COOLDOWN        = 'cooldown';
	const RATE_LIMITED    = 'rate_limited';
	const INVALID_PHONE   = 'invalid_phone';
	const PROVIDER_FAILED = 'provider_failed';

	/**
	 * One of the constants above.
	 *
	 * @var string
	 */
	public $status;

	/**
	 * Seconds until the customer may ask again (cooldown / rate limit).
	 *
	 * @var int
	 */
	public $retry_after;

	/**
	 * Seconds until the code expires (when sent).
	 *
	 * @var int
	 */
	public $expires_in;

	/**
	 * Constructor.
	 *
	 * @param string $status      Status.
	 * @param int    $retry_after Seconds.
	 * @param int    $expires_in  Seconds.
	 */
	public function __construct( $status, $retry_after = 0, $expires_in = 0 ) {
		$this->status      = $status;
		$this->retry_after = (int) $retry_after;
		$this->expires_in  = (int) $expires_in;
	}

	/**
	 * Whether a code went out.
	 *
	 * @return bool
	 */
	public function is_sent() {
		return self::SENT === $this->status;
	}
}
