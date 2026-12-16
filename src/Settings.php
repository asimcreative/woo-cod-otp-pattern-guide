<?php
/**
 * Option names and defaults.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp;

defined( 'ABSPATH' ) || exit;

/**
 * Every setting is its own option named "wcop_<key>", which is how the
 * WooCommerce settings API saves fields.
 */
final class Settings {

	const PREFIX = 'wcop_';

	/**
	 * Key => default.
	 *
	 * @var array<string, mixed>
	 */
	const DEFAULTS = array(
		'enabled'                => 'yes',
		'otp_provider'           => 'null',
		'otp_length'             => 6,
		'otp_ttl'                => 300,
		'otp_max_attempts'       => 5,
		'otp_resend_cooldown'    => 60,
		'threshold_otp'          => 20,
		'threshold_confirm'      => 50,
		'threshold_block'        => 80,
		'high_value'             => 15000,
		'recent_window_hours'    => 24,
		'min_total'              => '',
		'max_total'              => '',
		'max_total_new_customer' => '',
		'fee_flat'               => '',
		'fee_percent'            => '',
		'fee_min'                => '',
		'fee_max'                => '',
		'fee_free_above'         => '',
		'fee_label'              => 'Cash on delivery fee',
		'whatsapp_template'      => '',
		'blacklist'              => '',
	);

	/**
	 * Read a setting.
	 *
	 * @param string $key Key without prefix.
	 * @return mixed
	 */
	public static function get( $key ) {
		$default = array_key_exists( $key, self::DEFAULTS ) ? self::DEFAULTS[ $key ] : null;
		$value   = get_option( self::PREFIX . $key, $default );
		return ( '' === $value || null === $value || false === $value ) && '' !== $default ? $default : $value;
	}

	/**
	 * Read a setting as a number (0 when empty).
	 *
	 * @param string $key Key without prefix.
	 * @return float
	 */
	public static function number( $key ) {
		$value = str_replace( ',', '', (string) self::get( $key ) );
		return is_numeric( $value ) ? max( 0.0, (float) $value ) : 0.0;
	}

	/**
	 * Option names, for uninstall.
	 *
	 * @return string[]
	 */
	public static function option_names() {
		return array_map(
			static function ( $key ) {
				return self::PREFIX . $key;
			},
			array_keys( self::DEFAULTS )
		);
	}
}
