<?php
/**
 * Builds the pure services from the saved settings.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Cod\CodRules;
use AsimSaleem\WooCodOtp\Otp\OtpService;
use AsimSaleem\WooCodOtp\Otp\Provider\LogProvider;
use AsimSaleem\WooCodOtp\Otp\Provider\NullProvider;
use AsimSaleem\WooCodOtp\Otp\Provider\OtpProviderInterface;
use AsimSaleem\WooCodOtp\Risk\Assessment;
use AsimSaleem\WooCodOtp\Risk\Decision;
use AsimSaleem\WooCodOtp\Risk\DefaultRules;
use AsimSaleem\WooCodOtp\Risk\OrderContext;
use AsimSaleem\WooCodOtp\Risk\RiskEngine;
use AsimSaleem\WooCodOtp\Support\SystemClock;
use AsimSaleem\WooCodOtp\Wp\OrderHistory;
use AsimSaleem\WooCodOtp\Wp\TransientStore;

defined( 'ABSPATH' ) || exit;

/**
 * Small service locator. Everything here is the WordPress side: reading
 * options, applying filters. The objects it returns are framework-free.
 */
final class Services {

	/**
	 * Cached instances.
	 *
	 * @var array<string, object>
	 */
	private static $instances = array();

	/**
	 * Forget cached instances (after settings are saved).
	 *
	 * @return void
	 */
	public static function reset() {
		self::$instances = array();
	}

	/**
	 * Phone blacklist from the settings textarea.
	 *
	 * @return Blacklist
	 */
	public static function blacklist() {
		if ( ! isset( self::$instances['blacklist'] ) ) {
			self::$instances['blacklist'] = Blacklist::from_text( (string) Settings::get( 'blacklist' ) );
		}
		return self::$instances['blacklist'];
	}

	/**
	 * OTP delivery provider.
	 *
	 * @return OtpProviderInterface
	 */
	public static function otp_provider() {
		if ( isset( self::$instances['provider'] ) ) {
			return self::$instances['provider'];
		}
		$provider = new NullProvider();
		if ( 'log' === Settings::get( 'otp_provider' ) ) {
			$wc_logs = function_exists( 'wc_get_logger' );
			// Full codes only on request, and never to error_log(): see LogProvider.
			$reveal   = $wc_logs && defined( 'WCOP_OTP_LOG_FULL_CODE' ) && true === constant( 'WCOP_OTP_LOG_FULL_CODE' );
			$provider = new LogProvider(
				static function ( $line ) use ( $wc_logs ) {
					if ( $wc_logs ) {
						wc_get_logger()->info( $line, array( 'source' => 'wcop-otp' ) );
					} else {
						error_log( $line ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
					}
				},
				$reveal
			);
		}

		/**
		 * Replace the OTP provider, for example with your SMS gateway.
		 *
		 * @param OtpProviderInterface $provider Provider chosen in the settings.
		 */
		$filtered = apply_filters( 'wcop_otp_provider', $provider );

		self::$instances['provider'] = $filtered instanceof OtpProviderInterface ? $filtered : $provider;
		return self::$instances['provider'];
	}

	/**
	 * Whether a provider that can actually send is configured.
	 *
	 * @return bool
	 */
	public static function otp_available() {
		return ! self::otp_provider() instanceof NullProvider;
	}

	/**
	 * OTP service.
	 *
	 * @return OtpService
	 */
	public static function otp() {
		if ( ! isset( self::$instances['otp'] ) ) {
			self::$instances['otp'] = new OtpService(
				new TransientStore(),
				self::otp_provider(),
				new SystemClock(),
				wp_salt( 'auth' ) . 'wcop-otp',
				array(
					'code_length'     => (int) Settings::get( 'otp_length' ),
					'ttl'             => (int) Settings::get( 'otp_ttl' ),
					'max_attempts'    => (int) Settings::get( 'otp_max_attempts' ),
					'resend_cooldown' => (int) Settings::get( 'otp_resend_cooldown' ),
					'shop_name'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				)
			);
		}
		return self::$instances['otp'];
	}

	/**
	 * Risk engine with the default rules plus any added through the filter.
	 *
	 * @return RiskEngine
	 */
	public static function risk_engine() {
		if ( isset( self::$instances['risk'] ) ) {
			return self::$instances['risk'];
		}

		/**
		 * Add, remove or replace risk rules.
		 *
		 * @param \AsimSaleem\WooCodOtp\Risk\RuleInterface[] $rules Default rules.
		 */
		$rules = (array) apply_filters( 'wcop_risk_rules', DefaultRules::create( self::blacklist(), Settings::number( 'high_value' ) ) );

		$thresholds = array(
			Decision::REQUIRE_OTP          => (int) Settings::get( 'threshold_otp' ),
			Decision::REQUIRE_CONFIRMATION => (int) Settings::get( 'threshold_confirm' ),
			Decision::BLOCK_COD            => (int) Settings::get( 'threshold_block' ),
		);
		try {
			$engine = new RiskEngine( $rules, $thresholds );
		} catch ( \InvalidArgumentException $e ) {
			$engine = new RiskEngine( DefaultRules::create( self::blacklist(), Settings::number( 'high_value' ) ) );
		}
		self::$instances['risk'] = $engine;
		return $engine;
	}

	/**
	 * COD fee and limits.
	 *
	 * @return CodRules
	 */
	public static function cod_rules() {
		if ( ! isset( self::$instances['cod'] ) ) {
			$config = array();
			foreach ( array_keys( CodRules::DEFAULTS ) as $key ) {
				if ( array_key_exists( $key, Settings::DEFAULTS ) ) {
					$config[ $key ] = Settings::number( $key );
				}
			}
			self::$instances['cod'] = new CodRules( $config );
		}
		return self::$instances['cod'];
	}

	/**
	 * Risk context from checkout fields plus this phone's order history.
	 *
	 * @param array $data          Keys: phone, email, city, address, total, ip.
	 * @param int   $exclude_order Current order id, if it already exists.
	 * @return OrderContext
	 */
	public static function context( array $data, $exclude_order = 0 ) {
		$history = OrderHistory::counts( isset( $data['phone'] ) ? $data['phone'] : '', (int) Settings::get( 'recent_window_hours' ), $exclude_order );

		/**
		 * Adjust the data the risk rules see.
		 *
		 * @param array $context_data Checkout data merged with order history counts.
		 */
		return OrderContext::from_array( (array) apply_filters( 'wcop_risk_context', array_merge( $data, $history ) ) );
	}

	/**
	 * Assess a context.
	 *
	 * @param OrderContext $context Context.
	 * @return Assessment
	 */
	public static function assess( OrderContext $context ) {
		$assessment = self::risk_engine()->assess( $context );

		/**
		 * Inspect or change the final assessment.
		 *
		 * @param Assessment   $assessment Result.
		 * @param OrderContext $context    Data that was assessed.
		 */
		$filtered = apply_filters( 'wcop_assessment', $assessment, $context );
		return $filtered instanceof Assessment ? $filtered : $assessment;
	}
}
