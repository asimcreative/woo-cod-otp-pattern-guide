<?php
/**
 * COD fee and order limits.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Cod;

use AsimSaleem\WooCodOtp\Risk\Decision;

defined( 'ABSPATH' ) || exit;

/**
 * Pure rules for the "Cash on delivery" gateway:
 *
 * - Minimum and maximum cart total for COD, and a lower maximum for first-time
 *   customers (a refused Rs. 60,000 parcel hurts more than a Rs. 2,000 one).
 * - COD is withdrawn when the risk decision is block_cod.
 * - A handling fee: flat + percentage, with a minimum and a cap, waived above
 *   a cart total, rounded up to a whole unit (PKR prices have no paisa).
 *
 * Amounts are in the store currency. 0 means "no limit" / "no fee".
 */
final class CodRules {

	/**
	 * Defaults.
	 *
	 * @var array<string, float>
	 */
	const DEFAULTS = array(
		'min_total'              => 0,
		'max_total'              => 0,
		'max_total_new_customer' => 0,
		'fee_flat'               => 0,
		'fee_percent'            => 0,
		'fee_min'                => 0,
		'fee_max'                => 0,
		'fee_free_above'         => 0,
		'fee_round_to'           => 1,
	);

	/**
	 * Configuration.
	 *
	 * @var array<string, float>
	 */
	private $config;

	/**
	 * Constructor.
	 *
	 * @param array $config Overrides for DEFAULTS. Negative and non-numeric values become 0.
	 */
	public function __construct( array $config = array() ) {
		$this->config = array();
		foreach ( self::DEFAULTS as $key => $default ) {
			$value                = isset( $config[ $key ] ) && is_numeric( $config[ $key ] ) ? (float) $config[ $key ] : (float) $default;
			$this->config[ $key ] = max( 0.0, $value );
		}
	}

	/**
	 * Whether COD can be offered.
	 *
	 * @param float  $cart_total     Cart total (before the COD fee).
	 * @param string $decision       Risk decision (Decision::*).
	 * @param bool   $is_new_customer Whether this phone has never ordered.
	 * @return CodAvailability
	 */
	public function availability( $cart_total, $decision = Decision::ALLOW, $is_new_customer = false ) {
		$total = (float) $cart_total;
		$c     = $this->config;

		if ( Decision::BLOCK_COD === $decision ) {
			return new CodAvailability( CodAvailability::BLOCKED_BY_RISK );
		}
		if ( $c['min_total'] > 0 && $total < $c['min_total'] ) {
			return new CodAvailability( CodAvailability::BELOW_MINIMUM, $c['min_total'] );
		}
		if ( $c['max_total'] > 0 && $total > $c['max_total'] ) {
			return new CodAvailability( CodAvailability::ABOVE_MAXIMUM, $c['max_total'] );
		}
		if ( $is_new_customer && $c['max_total_new_customer'] > 0 && $total > $c['max_total_new_customer'] ) {
			return new CodAvailability( CodAvailability::ABOVE_NEW_CUSTOMER, $c['max_total_new_customer'] );
		}
		return new CodAvailability( CodAvailability::OK );
	}

	/**
	 * COD handling fee for a cart total.
	 *
	 * @param float $cart_total Cart total (before the fee).
	 * @return float
	 */
	public function fee( $cart_total ) {
		$total = max( 0.0, (float) $cart_total );
		$c     = $this->config;

		if ( $c['fee_free_above'] > 0 && $total >= $c['fee_free_above'] ) {
			return 0.0;
		}
		$fee = $c['fee_flat'] + $total * $c['fee_percent'] / 100;
		if ( $fee <= 0 ) {
			return 0.0;
		}
		if ( $c['fee_min'] > 0 ) {
			$fee = max( $fee, $c['fee_min'] );
		}
		if ( $c['fee_max'] > 0 ) {
			$fee = min( $fee, $c['fee_max'] );
		}
		if ( $c['fee_round_to'] > 0 ) {
			// Round up to the unit, ignoring float noise like 120.00000001.
			$fee = ceil( round( $fee / $c['fee_round_to'], 6 ) ) * $c['fee_round_to'];
		}
		return round( $fee, 2 );
	}

	/**
	 * Effective configuration.
	 *
	 * @return array<string, float>
	 */
	public function config() {
		return $this->config;
	}
}
