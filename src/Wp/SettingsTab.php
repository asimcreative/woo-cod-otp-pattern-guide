<?php
/**
 * WooCommerce > Settings > COD protection.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp\Wp;

use AsimSaleem\WooCodOtp\Blacklist\Blacklist;
use AsimSaleem\WooCodOtp\Confirmation\ConfirmationLink;
use AsimSaleem\WooCodOtp\Services;
use AsimSaleem\WooCodOtp\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab built with the WooCommerce settings API. Each field is saved
 * as its own "wcop_*" option.
 */
final class SettingsTab extends \WC_Settings_Page {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = 'wcop';
		$this->label = __( 'COD protection', 'woo-cod-otp-pattern-guide' );
		parent::__construct();
	}

	/**
	 * Fields.
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		$p = Settings::PREFIX;
		$d = Settings::DEFAULTS;

		$number = static function ( $key, $title, $desc, $step = '1' ) use ( $p, $d ) {
			return array(
				'id'                => $p . $key,
				'title'             => $title,
				'desc'              => $desc,
				'type'              => 'number',
				'default'           => $d[ $key ],
				'desc_tip'          => false,
				'custom_attributes' => array(
					'min'  => '0',
					'step' => $step,
				),
			);
		};

		return array(
			array(
				'id'    => $p . 'general',
				'title' => __( 'Cash on delivery protection', 'woo-cod-otp-pattern-guide' ),
				'type'  => 'title',
				'desc'  => __( 'Every COD order gets a risk score from 0 to 100. Low scores go through, medium scores need a one-time code (OTP) sent to the phone, higher scores also wait for a call or WhatsApp confirmation, and the highest scores cannot use COD.', 'woo-cod-otp-pattern-guide' ),
			),
			array(
				'id'      => $p . 'enabled',
				'title'   => __( 'Enable', 'woo-cod-otp-pattern-guide' ),
				'desc'    => __( 'Check COD orders at checkout', 'woo-cod-otp-pattern-guide' ),
				'type'    => 'checkbox',
				'default' => $d['enabled'],
			),
			$number( 'threshold_otp', __( 'Ask for OTP from score', 'woo-cod-otp-pattern-guide' ), '' ),
			$number( 'threshold_confirm', __( 'Hold for confirmation from score', 'woo-cod-otp-pattern-guide' ), __( 'Order goes to "Awaiting confirmation" until staff confirm it.', 'woo-cod-otp-pattern-guide' ) ),
			$number( 'threshold_block', __( 'Hide COD from score', 'woo-cod-otp-pattern-guide' ), '' ),
			$number( 'high_value', __( 'High-value first order', 'woo-cod-otp-pattern-guide' ), __( 'First orders at or above this total get extra points.', 'woo-cod-otp-pattern-guide' ) ),
			$number( 'recent_window_hours', __( 'Repeat order window (hours)', 'woo-cod-otp-pattern-guide' ), '' ),
			array(
				'id'   => $p . 'general',
				'type' => 'sectionend',
			),

			array(
				'id'    => $p . 'otp',
				'title' => __( 'Phone verification (OTP)', 'woo-cod-otp-pattern-guide' ),
				'type'  => 'title',
				'desc'  => __( 'Plug in your SMS or WhatsApp provider with the wcop_otp_provider filter. Without one, orders that need an OTP are held for manual confirmation instead.', 'woo-cod-otp-pattern-guide' ),
			),
			array(
				'id'      => $p . 'otp_provider',
				'title'   => __( 'Built-in provider', 'woo-cod-otp-pattern-guide' ),
				'type'    => 'select',
				'default' => $d['otp_provider'],
				'options' => array(
					'null' => __( 'None (hold for confirmation instead)', 'woo-cod-otp-pattern-guide' ),
					'log'  => __( 'Log only, for testing (codes in WooCommerce > Status > Logs)', 'woo-cod-otp-pattern-guide' ),
				),
				'desc'    => __( 'Never use "Log only" on a live store.', 'woo-cod-otp-pattern-guide' ),
			),
			$number( 'otp_length', __( 'Code length', 'woo-cod-otp-pattern-guide' ), __( '4 to 10 digits.', 'woo-cod-otp-pattern-guide' ) ),
			$number( 'otp_ttl', __( 'Code lifetime (seconds)', 'woo-cod-otp-pattern-guide' ), '' ),
			$number( 'otp_max_attempts', __( 'Wrong guesses allowed', 'woo-cod-otp-pattern-guide' ), '' ),
			$number( 'otp_resend_cooldown', __( 'Resend cooldown (seconds)', 'woo-cod-otp-pattern-guide' ), '' ),
			array(
				'id'   => $p . 'otp',
				'type' => 'sectionend',
			),

			array(
				'id'    => $p . 'cod',
				'title' => __( 'COD fee and limits', 'woo-cod-otp-pattern-guide' ),
				'type'  => 'title',
				'desc'  => __( 'Amounts are in the store currency. Leave empty for no limit or no fee.', 'woo-cod-otp-pattern-guide' ),
			),
			$number( 'min_total', __( 'Minimum order for COD', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'max_total', __( 'Maximum order for COD', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'max_total_new_customer', __( 'Maximum COD order for a first order', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'fee_flat', __( 'COD fee (flat)', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'fee_percent', __( 'COD fee (% of order)', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'fee_min', __( 'Minimum fee', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'fee_max', __( 'Maximum fee', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			$number( 'fee_free_above', __( 'No fee for orders from', 'woo-cod-otp-pattern-guide' ), '', 'any' ),
			array(
				'id'      => $p . 'fee_label',
				'title'   => __( 'Fee label', 'woo-cod-otp-pattern-guide' ),
				'type'    => 'text',
				'default' => $d['fee_label'],
			),
			array(
				'id'   => $p . 'cod',
				'type' => 'sectionend',
			),

			array(
				'id'    => $p . 'confirm',
				'title' => __( 'Confirmation and blacklist', 'woo-cod-otp-pattern-guide' ),
				'type'  => 'title',
			),
			array(
				'id'          => $p . 'whatsapp_template',
				'title'       => __( 'WhatsApp message', 'woo-cod-otp-pattern-guide' ),
				'type'        => 'textarea',
				'css'         => 'min-height:120px',
				'placeholder' => ConfirmationLink::DEFAULT_TEMPLATE,
				'desc'        => __( 'Placeholders: {name}, {order}, {total}, {items}, {city}, {shop}. Leave empty for the default.', 'woo-cod-otp-pattern-guide' ),
			),
			array(
				'id'          => $p . 'blacklist',
				'title'       => __( 'Blocked phones', 'woo-cod-otp-pattern-guide' ),
				'type'        => 'textarea',
				'css'         => 'min-height:160px;font-family:monospace',
				'placeholder' => "0300 0000000  # refused 2 parcels",
				'desc'        => __( 'One number per line, any format. Text after # is a note. "Fake order" on the order screen adds numbers here.', 'woo-cod-otp-pattern-guide' ),
			),
			array(
				'id'   => $p . 'confirm',
				'type' => 'sectionend',
			),
		);
	}

	/**
	 * Save, then tidy the blacklist and warn about problems.
	 *
	 * @return void
	 */
	public function save() {
		parent::save();

		$text    = (string) get_option( Settings::PREFIX . 'blacklist', '' );
		$invalid = Blacklist::invalid_lines( $text );
		if ( $invalid ) {
			\WC_Admin_Settings::add_error(
				/* translators: %s: invalid lines */
				sprintf( __( 'These blacklist lines are not valid Pakistani numbers and were removed: %s', 'woo-cod-otp-pattern-guide' ), implode( ', ', $invalid ) )
			);
		}
		update_option( Settings::PREFIX . 'blacklist', Blacklist::from_text( $text )->to_text(), false );

		$otp     = (int) Settings::get( 'threshold_otp' );
		$confirm = (int) Settings::get( 'threshold_confirm' );
		$block   = (int) Settings::get( 'threshold_block' );
		if ( ! ( $otp <= $confirm && $confirm <= $block ) ) {
			\WC_Admin_Settings::add_error( __( 'Score thresholds must go up: OTP <= confirmation <= hide COD. The default thresholds are used until this is fixed.', 'woo-cod-otp-pattern-guide' ) );
		}

		Services::reset();
	}
}
