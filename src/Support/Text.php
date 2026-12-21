<?php
/**
 * Text clean-up for typed and pasted numbers.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Small helpers that need neither WordPress nor the mbstring extension.
 */
final class Text {

	/**
	 * Convert Urdu (Extended Arabic-Indic, U+06F0-U+06F9) and Arabic-Indic
	 * (U+0660-U+0669) digits to ASCII.
	 *
	 * @param string $text Text as typed.
	 * @return string
	 */
	public static function ascii_digits( $text ) {
		$map = array();
		for ( $i = 0; $i <= 9; $i++ ) {
			$map[ html_entity_decode( '&#' . ( 0x06F0 + $i ) . ';', ENT_QUOTES, 'UTF-8' ) ] = (string) $i;
			$map[ html_entity_decode( '&#' . ( 0x0660 + $i ) . ';', ENT_QUOTES, 'UTF-8' ) ] = (string) $i;
		}
		return strtr( $text, $map );
	}

	/**
	 * Undo what copying does to a phone number: remove invisible characters
	 * (WhatsApp and contact cards wrap numbers in direction marks), and turn
	 * non-breaking spaces and long dashes into plain ones.
	 *
	 * @param string $text Text as pasted.
	 * @return string Unchanged when it is not valid UTF-8.
	 */
	public static function plain( $text ) {
		$plain = preg_replace( array( '/\p{Cf}+/u', '/\p{Zs}/u', '/\p{Pd}/u' ), array( '', ' ', '-' ), $text );
		return null === $plain ? $text : $plain;
	}
}
