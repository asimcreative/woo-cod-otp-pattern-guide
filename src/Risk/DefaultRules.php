<?php
/**
 * The built-in rule set.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Risk;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Risk\Rules\BlacklistedPhoneRule;
use AsimSaleem\WooCodOtp\Risk\Rules\CityPhoneMismatchRule;
use AsimSaleem\WooCodOtp\Risk\Rules\DisposableEmailRule;
use AsimSaleem\WooCodOtp\Risk\Rules\FailedOrdersRule;
use AsimSaleem\WooCodOtp\Risk\Rules\FirstOrderHighValueRule;
use AsimSaleem\WooCodOtp\Risk\Rules\RepeatOrdersRule;
use AsimSaleem\WooCodOtp\Risk\Rules\ShortAddressRule;
use AsimSaleem\WooCodOtp\Risk\Rules\SuspiciousPhoneRule;
use AsimSaleem\WooCodOtp\Risk\Rules\TrustedCustomerRule;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the default rules with their default scores.
 */
final class DefaultRules {

	/**
	 * Default rules.
	 *
	 * @param Blacklist $blacklist           Phone blacklist.
	 * @param float     $high_value_threshold First-order amount that counts as high value.
	 * @return RuleInterface[]
	 */
	public static function create( Blacklist $blacklist, $high_value_threshold = 15000 ) {
		return array(
			new BlacklistedPhoneRule( $blacklist ),
			new FailedOrdersRule(),
			new FirstOrderHighValueRule( $high_value_threshold ),
			new SuspiciousPhoneRule(),
			new CityPhoneMismatchRule(),
			new RepeatOrdersRule(),
			new DisposableEmailRule(),
			new ShortAddressRule(),
			new TrustedCustomerRule(),
		);
	}
}
