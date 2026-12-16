<?php
/**
 * OTP delivery provider contract.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Otp\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Anything that can deliver a short text message to a phone: an SMS gateway,
 * a WhatsApp Business API account, a voice call service, or a fake provider
 * for testing.
 *
 * Providers only deliver. They never generate, store or check codes; that is
 * the OtpService's job, so swapping provider never weakens the security rules.
 */
interface OtpProviderInterface {

	/**
	 * Short machine id, for example "log", "null" or "my-sms-gateway".
	 *
	 * @return string
	 */
	public function id();

	/**
	 * Deliver a message.
	 *
	 * @param string $phone_e164 Recipient in E.164 format (+923000000001).
	 * @param string $message    Full message text, code included.
	 * @return bool True when the provider accepted the message.
	 */
	public function send( $phone_e164, $message );
}
