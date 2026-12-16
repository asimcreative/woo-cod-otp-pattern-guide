<?php
/**
 * Plugin bootstrap.
 *
 * @package AsimSaleem\WooCodOtp
 */

namespace AsimSaleem\WooCodOtp;

defined( 'ABSPATH' ) || exit;

/**
 * Wires everything together once WooCommerce is available.
 */
final class Plugin {

	/**
	 * Whether boot() already ran.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Boot on plugins_loaded.
	 *
	 * @return void
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'missing_woocommerce_notice' ) );
			return;
		}

		( new Wp\OrderStatus() )->register();

		if ( 'yes' === Settings::get( 'enabled' ) ) {
			( new Wp\Checkout() )->register();
		}

		if ( is_admin() ) {
			( new Wp\OrderMetaBox() )->register();
			add_filter( 'woocommerce_get_settings_pages', array( __CLASS__, 'settings_page' ) );
			add_filter( 'plugin_action_links_' . plugin_basename( WCOP_FILE ), array( __CLASS__, 'action_links' ) );
		}
	}

	/**
	 * Add the settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public static function settings_page( $pages ) {
		$pages[] = new Wp\SettingsTab();
		return $pages;
	}

	/**
	 * "Settings" link on the plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=wc-settings&tab=wcop' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'woo-cod-otp-pattern-guide' ) . '</a>' );
		return $links;
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'woo-cod-otp-pattern-guide', false, dirname( plugin_basename( WCOP_FILE ) ) . '/languages' );
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function missing_woocommerce_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Woo COD OTP Pattern needs WooCommerce to be installed and active.', 'woo-cod-otp-pattern-guide' );
		echo '</p></div>';
	}
}
