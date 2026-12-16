<?php
/**
 * Rule: throwaway email address.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk\Rules;

use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RuleInterface;
use AsimSaleem\WooCodOtp\Risk\RuleResult;

defined( 'ABSPATH' ) || exit;

/**
 * Temporary inbox domains. Subdomains match too (x.mailinator.com). The list
 * is short on purpose; pass your own for wider coverage.
 */
final class DisposableEmailRule implements RuleInterface {

	/**
	 * Built-in domains.
	 *
	 * @var string[]
	 */
	const DEFAULT_DOMAINS = array(
		'10minutemail.com',
		'discard.email',
		'dispostable.com',
		'emailondeck.com',
		'fakeinbox.com',
		'getnada.com',
		'guerrillamail.com',
		'maildrop.cc',
		'mailinator.com',
		'mailnesia.com',
		'mintemail.com',
		'mohmal.com',
		'sharklasers.com',
		'temp-mail.org',
		'tempmail.com',
		'tempmailo.com',
		'throwawaymail.com',
		'trashmail.com',
		'yopmail.com',
	);

	/**
	 * Lowercase domains.
	 *
	 * @var string[]
	 */
	private $domains;

	/**
	 * Points.
	 *
	 * @var int
	 */
	private $score;

	/**
	 * Constructor.
	 *
	 * @param string[]|null $domains Domains, or null for the built-in list.
	 * @param int           $score   Points.
	 */
	public function __construct( $domains = null, $score = 20 ) {
		$list          = null === $domains ? self::DEFAULT_DOMAINS : (array) $domains;
		$this->domains = array_values( array_filter( array_map( 'strtolower', array_map( 'trim', $list ) ) ) );
		$this->score   = (int) $score;
	}

	/**
	 * Rule id.
	 *
	 * @return string
	 */
	public function id() {
		return 'disposable_email';
	}

	/**
	 * Evaluate the order.
	 *
	 * @param OrderContext $context Order data.
	 * @return RuleResult|null
	 */
	public function evaluate( OrderContext $context ) {
		$at = strrpos( $context->email, '@' );
		if ( false === $at ) {
			return null;
		}
		$domain = strtolower( rtrim( substr( $context->email, $at + 1 ), '.' ) );
		foreach ( $this->domains as $blocked ) {
			if ( $domain === $blocked || substr( $domain, -strlen( '.' . $blocked ) ) === '.' . $blocked ) {
				return new RuleResult( $this->id(), $this->score, sprintf( 'Email uses a disposable domain (%s)', $domain ) );
			}
		}
		return null;
	}
}
