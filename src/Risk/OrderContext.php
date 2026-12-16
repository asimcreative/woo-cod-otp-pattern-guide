<?php
/**
 * Everything the risk rules may look at.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

use AsimSaleem\WooCodOtp\Phone\PhoneNormalizer;

defined( 'ABSPATH' ) || exit;

/**
 * Plain value object built from checkout data and order history. The
 * WooCommerce glue fills it; rules never touch WordPress.
 */
final class OrderContext {

	/**
	 * Phone as typed.
	 *
	 * @var string
	 */
	public $phone = '';

	/**
	 * E.164 phone, or null when it could not be read.
	 *
	 * @var string|null
	 */
	public $phone_e164 = null;

	/**
	 * Billing email.
	 *
	 * @var string
	 */
	public $email = '';

	/**
	 * Billing (or shipping) city.
	 *
	 * @var string
	 */
	public $city = '';

	/**
	 * Street address lines joined with a space.
	 *
	 * @var string
	 */
	public $address = '';

	/**
	 * Order or cart total in the store currency.
	 *
	 * @var float
	 */
	public $total = 0.0;

	/**
	 * Earlier orders from this phone, any status.
	 *
	 * @var int
	 */
	public $previous_orders = 0;

	/**
	 * Earlier orders from this phone that were completed (delivered and paid).
	 *
	 * @var int
	 */
	public $completed_orders = 0;

	/**
	 * Earlier orders from this phone that were refused, returned, failed or
	 * cancelled as fake.
	 *
	 * @var int
	 */
	public $failed_orders = 0;

	/**
	 * Orders from this phone in the recent window (for example 24 hours).
	 *
	 * @var int
	 */
	public $recent_orders = 0;

	/**
	 * Client IP address.
	 *
	 * @var string
	 */
	public $ip = '';

	/**
	 * Build from an array with the same keys as the properties.
	 *
	 * @param array $data Data.
	 * @return self
	 */
	public static function from_array( array $data ) {
		$ctx = new self();
		foreach ( array( 'phone', 'email', 'city', 'address', 'ip' ) as $key ) {
			if ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
				$ctx->$key = trim( (string) $data[ $key ] );
			}
		}
		foreach ( array( 'previous_orders', 'completed_orders', 'failed_orders', 'recent_orders' ) as $key ) {
			if ( isset( $data[ $key ] ) && is_numeric( $data[ $key ] ) ) {
				$ctx->$key = max( 0, (int) $data[ $key ] );
			}
		}
		if ( isset( $data['total'] ) && is_numeric( $data['total'] ) ) {
			$ctx->total = max( 0.0, (float) $data['total'] );
		}
		$ctx->previous_orders = max( $ctx->previous_orders, $ctx->completed_orders + $ctx->failed_orders );
		$ctx->phone_e164      = PhoneNormalizer::normalize( $ctx->phone );
		return $ctx;
	}

	/**
	 * Whether this phone has never ordered before.
	 *
	 * @return bool
	 */
	public function is_first_order() {
		return 0 === $this->previous_orders;
	}
}
