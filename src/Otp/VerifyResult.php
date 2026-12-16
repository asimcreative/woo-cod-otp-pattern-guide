<?php
/**
 * Outcome of OtpService::verify().
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result of a verification attempt.
 */
final class VerifyResult {

	const VERIFIED          = 'verified';
	const INVALID_CODE      = 'invalid_code';
	const EXPIRED           = 'expired';
	const TOO_MANY_ATTEMPTS = 'too_many_attempts';
	const NOT_FOUND         = 'not_found';
	const INVALID_PHONE     = 'invalid_phone';

	/**
	 * One of the constants above.
	 *
	 * @var string
	 */
	public $status;

	/**
	 * Wrong guesses left before the code is locked.
	 *
	 * @var int
	 */
	public $attempts_left;

	/**
	 * Constructor.
	 *
	 * @param string $status        Status.
	 * @param int    $attempts_left Attempts left.
	 */
	public function __construct( $status, $attempts_left = 0 ) {
		$this->status        = $status;
		$this->attempts_left = (int) $attempts_left;
	}

	/**
	 * Whether the code matched.
	 *
	 * @return bool
	 */
	public function is_verified() {
		return self::VERIFIED === $this->status;
	}
}
