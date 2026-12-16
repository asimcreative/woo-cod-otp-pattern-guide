<?php
/**
 * Provider that sends nothing.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * The safe default when no real provider is configured. It refuses every
 * message, so OtpService reports "provider_failed" and the checkout falls
 * back to manual confirmation instead of pretending a code was sent.
 */
final class NullProvider implements OtpProviderInterface {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'null';
	}

	/**
	 * {@inheritDoc}
	 */
	public function send( $phone_e164, $message ) {
		return false;
	}
}
