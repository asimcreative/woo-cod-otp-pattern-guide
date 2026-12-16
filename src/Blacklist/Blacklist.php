<?php
/**
 * Phone blacklist.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Blacklist;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable list of blocked phone numbers, keyed by E.164 so "0300 0000001"
 * and "+92-300-1234567" are the same entry.
 *
 * Stored in WordPress as a plain textarea option, one number per line, with
 * an optional note after "#":
 *
 *   0300 0000001  # refused 3 parcels, Dec 2026
 *   +92 311 7654321
 */
final class Blacklist {

	/**
	 * E.164 => note.
	 *
	 * @var array<string, string>
	 */
	private $entries = array();

	/**
	 * Constructor.
	 *
	 * @param array<string, string> $entries Phone (any format) => note.
	 */
	public function __construct( array $entries = array() ) {
		foreach ( $entries as $phone => $note ) {
			$e164 = PhoneNormalizer::normalize( (string) $phone );
			if ( null !== $e164 ) {
				$this->entries[ $e164 ] = trim( (string) $note );
			}
		}
		ksort( $this->entries );
	}

	/**
	 * Parse textarea text. Blank lines, lines starting with "#" and invalid
	 * numbers are skipped.
	 *
	 * @param string $text Option value.
	 * @return self
	 */
	public static function from_text( $text ) {
		$entries = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || '#' === $line[0] ) {
				continue;
			}
			$parts = explode( '#', $line, 2 );
			$phone = trim( $parts[0] );
			$note  = isset( $parts[1] ) ? trim( $parts[1] ) : '';
			if ( null !== PhoneNormalizer::normalize( $phone ) ) {
				$entries[ $phone ] = $note;
			}
		}
		return new self( $entries );
	}

	/**
	 * Lines from from_text() that could not be read as a phone number, so the
	 * settings screen can warn about them.
	 *
	 * @param string $text Option value.
	 * @return string[]
	 */
	public static function invalid_lines( $text ) {
		$invalid = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || '#' === $line[0] ) {
				continue;
			}
			$parts = explode( '#', $line, 2 );
			if ( null === PhoneNormalizer::normalize( trim( $parts[0] ) ) ) {
				$invalid[] = $line;
			}
		}
		return $invalid;
	}

	/**
	 * Serialise back to textarea text, sorted, in local format.
	 *
	 * @return string
	 */
	public function to_text() {
		$lines = array();
		foreach ( $this->entries as $e164 => $note ) {
			$lines[] = PhoneNormalizer::to_local( $e164 ) . ( '' !== $note ? '  # ' . $note : '' );
		}
		return implode( "\n", $lines );
	}

	/**
	 * Whether the phone is blocked.
	 *
	 * @param string $phone Any format.
	 * @return bool
	 */
	public function contains( $phone ) {
		$e164 = PhoneNormalizer::normalize( (string) $phone );
		return null !== $e164 && isset( $this->entries[ $e164 ] );
	}

	/**
	 * Note stored for a phone, or null when not listed.
	 *
	 * @param string $phone Any format.
	 * @return string|null
	 */
	public function note( $phone ) {
		$e164 = PhoneNormalizer::normalize( (string) $phone );
		return null !== $e164 && isset( $this->entries[ $e164 ] ) ? $this->entries[ $e164 ] : null;
	}

	/**
	 * Copy with a phone added (or its note replaced).
	 *
	 * @param string $phone Any format.
	 * @param string $note  Optional note. "#" and line breaks are removed.
	 * @return self
	 *
	 * @throws \InvalidArgumentException When the phone is not valid.
	 */
	public function with( $phone, $note = '' ) {
		$e164 = PhoneNormalizer::normalize( (string) $phone );
		if ( null === $e164 ) {
			throw new \InvalidArgumentException( 'Not a valid Pakistani phone number.' );
		}
		$entries          = $this->entries;
		$entries[ $e164 ] = trim( str_replace( array( '#', "\r", "\n" ), ' ', (string) $note ) );
		return new self( $entries );
	}

	/**
	 * Copy without a phone.
	 *
	 * @param string $phone Any format.
	 * @return self
	 */
	public function without( $phone ) {
		$entries = $this->entries;
		$e164    = PhoneNormalizer::normalize( (string) $phone );
		if ( null !== $e164 ) {
			unset( $entries[ $e164 ] );
		}
		return new self( $entries );
	}

	/**
	 * Number of entries.
	 *
	 * @return int
	 */
	public function count() {
		return count( $this->entries );
	}

	/**
	 * E.164 => note.
	 *
	 * @return array<string, string>
	 */
	public function all() {
		return $this->entries;
	}
}
