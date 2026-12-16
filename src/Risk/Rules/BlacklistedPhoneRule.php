<?php
/**
 * Rule: phone is on the blacklist.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * Blocked phones score 100 by default, which reaches the block_cod threshold
 * on its own.
 */
final class BlacklistedPhoneRule implements RuleInterface {

	/**
	 * Blacklist.
	 *
	 * @var Blacklist
	 */
	private $blacklist;

	/**
	 * Points.
	 *
	 * @var int
	 */
	private $score;

	/**
	 * Constructor.
	 *
	 * @param Blacklist $blacklist Blacklist.
	 * @param int       $score     Points.
	 */
	public function __construct( Blacklist $blacklist, $score = 100 ) {
		$this->blacklist = $blacklist;
		$this->score     = (int) $score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'blacklisted_phone';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		if ( null === $context->phone_e164 || ! $this->blacklist->contains( $context->phone_e164 ) ) {
			return null;
		}
		$note = (string) $this->blacklist->note( $context->phone_e164 );
		return new RuleResult( $this->id(), $this->score, 'Phone is on the blacklist' . ( '' !== $note ? ': ' . $note : '' ) );
	}
}
