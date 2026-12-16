<?php
/**
 * Plugin Name:          Woo COD OTP Pattern
 * Plugin URI:           https://github.com/asimcreative/woo-cod-otp-pattern-guide
 * Description:          Reference plugin for reducing fake cash-on-delivery orders in WooCommerce: phone OTP verification (provider-agnostic), WhatsApp or call confirmation, phone blacklist, COD fee and limits, and a risk scoring rules engine.
 * Version:              1.0.1
 * Requires at least:    6.6
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * Author:               Muhammad Asim Saleem
 * Author URI:           https://www.asimsaleem.dev
 * License:              GPL-2.0-or-later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          woo-cod-otp-pattern-guide
 * Domain Path:          /languages
 * WC requires at least: 8.0
 * WC tested up to:      11.3
 *
 * @package AsimSaleem\WooCodOtp
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WCOP_VERSION' ) ) {
	return;
}

define( 'WCOP_VERSION', '1.0.1' );
define( 'WCOP_FILE', __FILE__ );
define( 'WCOP_DIR', __DIR__ . '/' );

/*
 * Small PSR-4 autoloader for the plugin's own classes. Composer is only used
 * for development tooling, so the plugin runs without a vendor directory.
 */
spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'AsimSaleem\\WooCodOtp\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$file     = WCOP_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
);

/*
 * Declare compatibility with High-Performance Order Storage (orders are only
 * read and written through WC_Order and wc_get_orders()) and with the cart and
 * checkout blocks (COD availability and fees go through hooks the Store API
 * also runs).
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCOP_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', WCOP_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', array( \AsimSaleem\WooCodOtp\Plugin::class, 'boot' ) );
