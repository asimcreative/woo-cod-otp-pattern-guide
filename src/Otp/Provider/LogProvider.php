<?php
/**
 * Provider that writes messages to a log instead of sending them.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * For local development and staging only: the message is passed to a logger
 * callable. In WordPress the plugin wires the logger to WooCommerce > Status
 * > Logs (source "wcop-otp"), falling back to error_log().
 *
 * Codes are masked before they are logged: every run of 4 or more digits in
 * the message keeps only its last 2 digits ("****56"), so a log file that
 * leaks does not hand out working codes. A logger that is not error_log()
 * may ask for full codes with $reveal_codes (the plugin only does that when
 * WCOP_OTP_LOG_FULL_CODE is true and WooCommerce logs are available).
 *
 * Never enable it on a live store.
 */
final class LogProvider implements OtpProviderInterface {

	/**
	 * Receives one formatted line per message.
	 *
	 * @var callable
	 */
	private $logger;

	/**
	 * Lines written so far (handy in tests).
	 *
	 * @var string[]
	 */
	private $lines = array();

	/**
	 * Whether full codes are logged.
	 *
	 * @var bool
	 */
	private $reveal_codes;

	/**
	 * Constructor.
	 *
	 * @param callable|null $logger       function ( string $line ): void. Defaults to error_log().
	 * @param bool          $reveal_codes Log full codes instead of masked ones. Ignored for error_log().
	 */
	public function __construct( $logger = null, $reveal_codes = false ) {
		$this->logger       = null === $logger ? 'error_log' : $logger;
		$this->reveal_codes = (bool) $reveal_codes && 'error_log' !== $this->logger;
	}

	/**
	 * Mask every run of 4 or more digits, keeping the last 2:
	 * "123456 is your code" becomes "****56 is your code".
	 *
	 * @param string $message Message text.
	 * @return string
	 */
	public static function mask_codes( $message ) {
		return (string) preg_replace_callback(
			'/\d{4,}/',
			static function ( $m ) {
				return str_repeat( '*', strlen( $m[0] ) - 2 ) . substr( $m[0], -2 );
			},
			(string) $message
		);
	}

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'log';
	}

	/**
	 * Deliver a message.
	 *
	 * @param string $phone_e164 Recipient in E.164 format.
	 * @param string $message    Message text.
	 * @return bool
	 */
	public function send( $phone_e164, $message ) {
		$text          = $this->reveal_codes ? (string) $message : self::mask_codes( $message );
		$line          = sprintf( '[wcop-otp] To %s: %s', $phone_e164, $text );
		$this->lines[] = $line;
		call_user_func( $this->logger, $line );
		return true;
	}

	/**
	 * Lines logged by this instance, exactly as the logger received them.
	 *
	 * @return string[]
	 */
	public function lines() {
		return $this->lines;
	}
}
