<?php
/**
 * Provider that writes messages to a log instead of sending them.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * For local development and staging only: the message, code included, is
 * passed to a logger callable. In WordPress the plugin wires the logger to
 * WooCommerce > Status > Logs (source "wcop-otp"), falling back to error_log().
 *
 * Never enable it on a live store: anyone who can read the logs can read codes.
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
	 * Constructor.
	 *
	 * @param callable|null $logger function ( string $line ): void. Defaults to error_log().
	 */
	public function __construct( $logger = null ) {
		$this->logger = null === $logger ? 'error_log' : $logger;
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
		$line          = sprintf( '[wcop-otp] To %s: %s', $phone_e164, $message );
		$this->lines[] = $line;
		call_user_func( $this->logger, $line );
		return true;
	}

	/**
	 * Lines logged by this instance.
	 *
	 * @return string[]
	 */
	public function lines() {
		return $this->lines;
	}
}
