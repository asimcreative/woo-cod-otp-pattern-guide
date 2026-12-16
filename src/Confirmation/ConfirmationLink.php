<?php
/**
 * WhatsApp and phone links for order confirmation.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Confirmation;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * Builds click-to-chat links (https://wa.me/<number>?text=...) and tel:
 * links so staff can confirm an order from the order screen with one click.
 * No WhatsApp Business API, no paid service: the message opens in the staff
 * member's own WhatsApp, ready to send.
 */
final class ConfirmationLink {

	/**
	 * Default message (English and Roman Urdu, which most customers read).
	 *
	 * @var string
	 */
	const DEFAULT_TEMPLATE = "Assalam o Alaikum {name}, thank you for your order #{order} from {shop}.\nTotal: {total} (cash on delivery)\nItems: {items}\nPlease reply YES to confirm or NO to cancel. Shukriya!";

	/**
	 * Fill a template. Unknown placeholders are left as they are.
	 *
	 * @param string               $template Template with {placeholders}.
	 * @param array<string, mixed> $values   Placeholder => value (name, order, total, shop, items, ...).
	 * @return string
	 */
	public static function message( $template, array $values ) {
		$pairs = array();
		foreach ( $values as $key => $value ) {
			$pairs[ '{' . $key . '}' ] = trim( preg_replace( '/[ \t]+/', ' ', (string) $value ) );
		}
		return strtr( (string) $template, $pairs );
	}

	/**
	 * WhatsApp click-to-chat link, or null when the phone is not a mobile number.
	 *
	 * @param string $phone   Phone in any format.
	 * @param string $message Prefilled text.
	 * @return string|null
	 */
	public static function whatsapp_url( $phone, $message = '' ) {
		if ( ! PhoneNormalizer::is_mobile( (string) $phone ) ) {
			return null;
		}
		$url = 'https://wa.me/' . PhoneNormalizer::to_whatsapp( (string) $phone );
		if ( '' !== (string) $message ) {
			$url .= '?text=' . rawurlencode( (string) $message );
		}
		return $url;
	}

	/**
	 * Phone link (tel:) in E.164, or null when the phone is not valid.
	 *
	 * @param string $phone Phone in any format.
	 * @return string|null
	 */
	public static function tel_url( $phone ) {
		$e164 = PhoneNormalizer::normalize( (string) $phone );
		return null === $e164 ? null : 'tel:' . $e164;
	}
}
