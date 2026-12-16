<?php
/**
 * Whether cash on delivery can be offered.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Cod;

defined( 'ABSPATH' ) || exit;

/**
 * Result of CodRules::availability().
 */
final class CodAvailability {

	const OK                 = 'ok';
	const BELOW_MINIMUM      = 'below_minimum';
	const ABOVE_MAXIMUM      = 'above_maximum';
	const ABOVE_NEW_CUSTOMER = 'above_new_customer_maximum';
	const BLOCKED_BY_RISK    = 'blocked_by_risk';

	/**
	 * Available or not.
	 *
	 * @var bool
	 */
	public $available;

	/**
	 * One of the constants above.
	 *
	 * @var string
	 */
	public $reason;

	/**
	 * Limit that applied (amount), or 0.
	 *
	 * @var float
	 */
	public $limit;

	/**
	 * Constructor.
	 *
	 * @param string $reason Reason.
	 * @param float  $limit  Limit that applied.
	 */
	public function __construct( $reason, $limit = 0.0 ) {
		$this->reason    = $reason;
		$this->available = self::OK === $reason;
		$this->limit     = (float) $limit;
	}
}
